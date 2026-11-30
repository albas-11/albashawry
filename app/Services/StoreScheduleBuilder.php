<?php

namespace App\Services;

use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the booking calendar of each configured branch filled automatically:
 *  - days that already passed are removed,
 *  - new days are ADDED after the last existing day, up to "days_ahead" days from today,
 *  - closed weekdays (Friday) get no day.
 * Days that already exist are never changed, so manual edits in the dashboard stay.
 */
class StoreScheduleBuilder
{
    /** Extends every configured branch. Returns how many branches were changed. */
    public function extendAll(): int
    {
        $changed = 0;

        foreach (array_keys(config('store_schedules.stores', [])) as $storeId) {
            try {
                $store = Store::find($storeId);

                if ($store && $this->extend($store)) {
                    $changed++;
                }
            } catch (\Throwable $e) {
                // A problem here must never break the booking pages
                report($e);
            }
        }

        return $changed;
    }

    public function extend(Store $store): bool
    {
        $specialists = config("store_schedules.stores.{$store->id}");

        if (! $specialists) {
            return false;
        }

        $today = $this->today();

        // Cheap check first: do nothing (and take no lock) when the calendar is already full
        if (! $this->needsWork($this->scheduleArray($store), $today)) {
            return false;
        }

        return DB::transaction(function () use ($store, $specialists, $today) {
            // Read again under a lock, so a dashboard save at the same moment is not overwritten
            $fresh = Store::whereKey($store->id)->lockForUpdate()->first();

            if (! $fresh) {
                return false;
            }

            $schedule = $this->scheduleArray($fresh);
            $days = $schedule['days'] ?? [];
            $before = $days;

            $todayText = $today->toDateString();
            foreach (array_keys($days) as $date) {
                if ($date < $todayText) {
                    unset($days[$date]);
                }
            }

            $minutes = (int) ($schedule['slot_minutes'] ?? config('store_schedules.slot_minutes', 30));

            foreach ($this->missingDates($days, $today) as $date) {
                $slots = $this->slotsFor($specialists, $minutes);

                if ($slots) {
                    $days[$date] = ['slots' => $slots];
                }
            }

            ksort($days);

            if ($days === $before) {
                return false;
            }

            $schedule['timezone'] = $schedule['timezone'] ?? config('store_schedules.timezone', 'Asia/Riyadh');
            $schedule['slot_minutes'] = $minutes;
            $schedule['days'] = $days;

            $fresh->schedule = $schedule;
            $fresh->save();

            return true;
        });
    }

    /** True when old days must be removed or new days must be added */
    private function needsWork(array $schedule, Carbon $today): bool
    {
        $days = $schedule['days'] ?? [];
        $todayText = $today->toDateString();

        foreach (array_keys($days) as $date) {
            if ($date < $todayText) {
                return true;
            }
        }

        return count($this->missingDates($days, $today)) > 0;
    }

    /** Open days after the last existing day, up to the end of the "days ahead" window */
    private function missingDates(array $days, Carbon $today): array
    {
        $horizon = max(1, (int) config('store_schedules.days_ahead', 14));
        $closed = config('store_schedules.closed_weekdays', [5]);
        $end = $today->copy()->addDays($horizon - 1);

        $todayText = $today->toDateString();
        $future = array_filter(array_keys($days), fn ($date) => $date >= $todayText);

        $start = $future
            ? Carbon::parse(max($future), $today->getTimezone())->addDay()->startOfDay()
            : $today->copy();

        $dates = [];

        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            if (! in_array($d->dayOfWeek, $closed, true)) {
                $dates[] = $d->toDateString();
            }
        }

        return $dates;
    }

    /** Appointment times of one day: time => ['cap' => specialists on duty, 'booked' => 0] */
    private function slotsFor(array $specialists, int $minutes): array
    {
        $places = [];

        foreach ($specialists as $shifts) {
            foreach ($shifts as [$from, $to]) {
                $end = $this->toMinutes($to);

                for ($t = $this->toMinutes($from); $t + $minutes <= $end; $t += $minutes) {
                    $key = sprintf('%02d:%02d', intdiv($t, 60), $t % 60);
                    $places[$key] = ($places[$key] ?? 0) + 1;
                }
            }
        }

        ksort($places);

        return array_map(fn ($cap) => ['cap' => $cap, 'booked' => 0], $places);
    }

    private function toMinutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return $h * 60 + $m;
    }

    private function today(): Carbon
    {
        try {
            return Carbon::today(config('store_schedules.timezone', 'Asia/Riyadh'));
        } catch (\Throwable $e) {
            return Carbon::today('Asia/Riyadh');
        }
    }

    private function scheduleArray(Store $store): array
    {
        $schedule = $store->schedule;

        if (is_string($schedule)) {
            $schedule = json_decode($schedule, true);
        }

        return is_array($schedule) ? $schedule : [];
    }
}