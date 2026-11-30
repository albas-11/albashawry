<?php

namespace App\Http\Controllers;

use App\Models\EyeExamAppointment;
use App\Models\EyeExamBooking;
use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Standalone "book a free eye test" page.
 * Saves into its own table (eye_exam_appointments).
 * The product-page popup keeps using EyeExamBookingController and eye_exam_bookings, untouched.
 */
class EyeExamPageController extends Controller
{
    public function index()
    {
        // Keep the booking calendars filled (adds new days when they are running out)
        app(\App\Services\StoreScheduleBuilder::class)->extendAll();

        $taken = $this->takenCounts(now()->subDay()->toDateString());

        $stores = Store::orderBy('id')->get()->map(function ($store) use ($taken) {
            $now   = $this->storeNow($store);
            $today = $now->toDateString();
            $days  = [];

            foreach ($this->scheduleDays($store) as $date => $day) {
                if ($date < $today) {
                    continue;
                }

                // t = time, f = full (shown but disabled, like the product popup)
                $slots = [];
                foreach (($day['slots'] ?? []) as $time => $slot) {
                    if ($this->slotPassed($date, (string) $time, $now)) {
                        continue;
                    }

                    $slots[] = [
                        't' => (string) $time,
                        'f' => $this->remaining($slot, $taken[$store->id][$date][$time] ?? 0) <= 0,
                    ];
                }

                if ($slots) {
                    usort($slots, fn ($a, $b) => strcmp($a['t'], $b['t']));
                    $days[$date] = $slots;
                }
            }

            return [
                'id'        => $store->id,
                'name'      => (string) $store->name,
                'address'   => (string) $store->address,
                'city'      => $store->city,
                'phone'     => $store->phone,
                'latitude'  => (float) $store->latitude,
                'longitude' => (float) $store->longitude,
                'days'      => (object) $days,
            ];
        })->values();

        $locale = in_array(app()->getLocale(), ['ar', 'en'], true) ? app()->getLocale() : 'en';
        $t = require lang_path("{$locale}/eyeexam.php");

        return view('eye-exam.index', compact('stores', 't'));
    }

    public function store(Request $request)
    {
        // Accept 05xxxxxxxx, 5xxxxxxxx, 966..., 00966... and Arabic digits
        $phone = strtr((string) $request->input('phone'), [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
        $phone = preg_replace('/\D+/', '', $phone);
        $phone = preg_replace('/^(00)?(966|0)/', '', $phone);
        $request->merge(['phone' => $phone]);

        $required = __('eyeexam.error_required');

        $data = $request->validate([
            'exam_type'    => ['required', 'in:general,contact_lens'],
            'store_id'     => ['required', 'integer', 'exists:stores,id'],
            'booking_date' => ['required', 'date_format:Y-m-d'],
            'booking_time' => ['required', 'string', 'max:20'],
            'first_name'   => ['required', 'string', 'min:2', 'max:60'],
            'last_name'    => ['required', 'string', 'min:2', 'max:60'],
            'email'        => ['required', 'email', 'max:120'],
            'phone'        => ['required', 'regex:/^5\d{8}$/'],
            'comments'     => ['nullable', 'string', 'max:256'],
            'terms'        => ['accepted'],
        ], [
            'first_name.required' => $required,
            'first_name.min'      => $required,
            'last_name.required'  => $required,
            'last_name.min'       => $required,
            'email.required'      => $required,
            'email.email'         => __('eyeexam.error_email'),
            'phone.required'      => $required,
            'phone.regex'         => __('eyeexam.error_phone'),
            'terms.accepted'      => __('eyeexam.error_terms'),
        ]);

        $store = Store::findOrFail($data['store_id']);
        $date  = $data['booking_date'];
        $time  = $data['booking_time'];
        $now   = $this->storeNow($store);

        // Past day or a time that has already passed today
        if ($date < $now->toDateString() || $this->slotPassed($date, $time, $now)) {
            return $this->slotTaken();
        }

        // The slot must exist in this store's schedule
        $slot = $this->scheduleDays($store)[$date]['slots'][$time] ?? null;
        if (! $slot) {
            return $this->slotTaken();
        }

        // Count + insert inside one transaction so two people can't take the last place.
        // Places taken = bookings from the product popup + appointments from this page.
        $booking = DB::transaction(function () use ($store, $date, $time, $slot, $data) {
            $taken = 0;

            foreach ([EyeExamBooking::class, EyeExamAppointment::class] as $model) {
                $taken += $model::where('store_id', $store->id)
                    ->where('booking_date', $date)
                    ->where('booking_time', $time)
                    ->where('status', '!=', 'cancelled')
                    ->lockForUpdate()
                    ->count();
            }

            if ($this->remaining($slot, $taken) <= 0) {
                return null;
            }

            return EyeExamAppointment::create([
                'user_id'        => auth()->id(),
                'store_id'       => $store->id,
                'store_name'     => (string) $store->name,
                'exam_type'      => $data['exam_type'],
                'customer_name'  => trim($data['first_name'] . ' ' . $data['last_name']),
                'customer_phone' => '+966' . $data['phone'],
                'customer_email' => $data['email'],
                'booking_date'   => $date,
                'booking_time'   => $time,
                'status'         => 'pending',
                'notes'          => $data['comments'] ?? null,
            ]);
        });

        if (! $booking) {
            return $this->slotTaken();
        }

        return response()->json(['ok' => true, 'booking_id' => $booking->id]);
    }

    private function slotTaken()
    {
        return response()->json([
            'message'    => __('eyeexam.slot_taken'),
            'slot_taken' => true,
        ], 422);
    }

    /** whole schedule JSON of a store as an array */
    private function scheduleData(Store $store): array
    {
        $schedule = $store->schedule;

        if (is_string($schedule)) {
            $schedule = json_decode($schedule, true);
        }

        return is_array($schedule) ? $schedule : [];
    }

    /** days => date => slots => time => {cap, booked} */
    private function scheduleDays(Store $store): array
    {
        return $this->scheduleData($store)['days'] ?? [];
    }

    /** "now" in the store's own timezone (the schedule says Asia/Riyadh) */
    private function storeNow(Store $store): Carbon
    {
        $tz = $this->scheduleData($store)['timezone'] ?? 'Asia/Riyadh';

        try {
            return Carbon::now($tz);
        } catch (\Throwable $e) {
            return Carbon::now('Asia/Riyadh');
        }
    }

    /** true when this date + time is already in the past for the store */
    private function slotPassed(string $date, string $time, Carbon $now): bool
    {
        try {
            return Carbon::parse("{$date} {$time}", $now->getTimezone())->lte($now);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** places left = cap minus the larger of the admin's "booked" and the real bookings */
    private function remaining($slot, int $taken): int
    {
        $cap  = (int) ($slot['cap'] ?? 0);
        $used = max((int) ($slot['booked'] ?? 0), $taken);

        return $cap - $used;
    }

    /** [store_id][Y-m-d][time] => non-cancelled bookings + appointments */
    private function takenCounts(string $fromDate): array
    {
        $taken = [];

        foreach (['eye_exam_bookings', 'eye_exam_appointments'] as $table) {
            $rows = DB::table($table)
                ->select('store_id', 'booking_date', 'booking_time', DB::raw('COUNT(*) as total'))
                ->where('status', '!=', 'cancelled')
                ->whereNotNull('store_id')
                ->where('booking_date', '>=', $fromDate)
                ->groupBy('store_id', 'booking_date', 'booking_time')
                ->get();

            foreach ($rows as $row) {
                $day = substr($row->booking_date, 0, 10);
                $taken[$row->store_id][$day][$row->booking_time] =
                    ($taken[$row->store_id][$day][$row->booking_time] ?? 0) + (int) $row->total;
            }
        }

        return $taken;
    }
}