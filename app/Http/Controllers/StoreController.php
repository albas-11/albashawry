<?php

namespace App\Http\Controllers;

use App\Models\Store;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    public function index(Request $request)
    {
        $storesForMap = Store::orderBy('id')->get()->map(function ($store) {
            return [
                'id' => $store->id,
                'name' => $store->name,
                'address' => $store->address,
                'city' => $store->city,
                'country' => $store->country,
                'phone' => $store->phone,
                'latitude' => (float) $store->latitude,
                'longitude' => (float) $store->longitude,
            ];
        });

        // Construire la requête principale
        $query = Store::orderBy('id');

        // Filtrer par ville si fourni
        if ($request->has('city') && $request->city) {
            $query->where('city', $request->city);
        }

        // Filtrer par recherche si fourni
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }

        // Récupérer les boutiques
        $stores = $query->get();

        // Récupérer les villes disponibles pour le filtre
        $cities = Store::distinct()
            ->pluck('city')
            ->sort();

        // Calculer la distance si latitude et longitude fournies
        if ($request->has('lat') && $request->has('lng')) {
            $stores = $stores->map(function ($store) use ($request) {
                $store->distance = $store->getDistanceFrom($request->lat, $request->lng);
                return $store;
            })->sortBy('distance');
        }

        return view('stores.index', compact('stores', 'cities', 'storesForMap'));
    }

    public function show($id)
    {
        $store = Store::findOrFail($id);

        return response()->json([
            'success' => true,
            'store' => [
                'id' => $store->id,
                'name' => $store->name,
                'address' => $store->address,
                'city' => $store->city,
                'country' => $store->country,
                'phone' => $store->phone,
                'latitude' => (float) $store->latitude,
                'longitude' => (float) $store->longitude,
            ]
        ]);
    }

    // API endpoint pour récupérer les boutiques en JSON
    public function getStoresJson(Request $request)
    {
        // Keep the booking calendars filled (adds new days when they are running out)
        app(\App\Services\StoreScheduleBuilder::class)->extendAll();

        $locale = app()->getLocale();

        // Real bookings per slot: product popup (eye_exam_bookings)
        // + standalone /eye-exam page (eye_exam_appointments).
        // Used to fill "booked" so a slot taken from one form shows as Full in the other.
        $taken = [];

        foreach (['eye_exam_bookings', 'eye_exam_appointments'] as $table) {
            $rows = \Illuminate\Support\Facades\DB::table($table)
                ->select('store_id', 'booking_date', 'booking_time', \Illuminate\Support\Facades\DB::raw('COUNT(*) as total'))
                ->where('status', '!=', 'cancelled')
                ->whereNotNull('store_id')
                ->groupBy('store_id', 'booking_date', 'booking_time')
                ->get();

            foreach ($rows as $row) {
                $day = substr($row->booking_date, 0, 10);
                $taken[$row->store_id][$day][$row->booking_time] =
                    ($taken[$row->store_id][$day][$row->booking_time] ?? 0) + (int) $row->total;
            }
        }

        $stores = Store::orderBy('id')->get()->map(function ($store) use ($locale, $taken) {
            $schedule = $store->schedule;

            if (is_string($schedule)) {
                $schedule = json_decode($schedule, true);
            }

            if (is_array($schedule) && isset($schedule['days']) && is_array($schedule['days'])) {
                $now   = $this->scheduleNow($schedule);
                $today = $now->toDateString();

                foreach ($schedule['days'] as $date => $day) {
                    // 1) a day that already passed is closed
                    if ($date < $today) {
                        unset($schedule['days'][$date]);
                        continue;
                    }

                    foreach (($day['slots'] ?? []) as $time => $slot) {
                        if (! is_array($slot)) {
                            continue;
                        }

                        // 2) a time that already passed today is closed
                        if ($date === $today && $this->timeHasPassed($date, (string) $time, $now)) {
                            unset($schedule['days'][$date]['slots'][$time]);
                            continue;
                        }

                        // 3) real bookings count as booked (both forms)
                        $real = $taken[$store->id][$date][$time] ?? 0;
                        $schedule['days'][$date]['slots'][$time]['booked'] = max((int) ($slot['booked'] ?? 0), $real);
                    }

                    // a day left without any time is closed too
                    if (empty($schedule['days'][$date]['slots'])) {
                        unset($schedule['days'][$date]);
                    }
                }
            }

            return [
                'id'      => $store->id,
                'name'    => $store->getTranslation('name', $locale) ?: $store->getTranslation('name', 'en'),
                'address' => $store->getTranslation('address', $locale) ?: $store->getTranslation('address', 'en'),
                'city'    => $store->city,
                'country' => $store->country,
                'phone'   => $store->phone,
                'lat'     => $store->latitude !== null ? (float) $store->latitude : null,
                'lng'     => $store->longitude !== null ? (float) $store->longitude : null,
                'schedule'=> $schedule,
                'is_open_now' => $store->isOpenNow(),
                'today_hours' => $store->getTodayHours(),
            ];
        });

        return response()->json($stores);
    }

    /** "now" in the store's own timezone (Asia/Riyadh if missing or invalid) */
    private function scheduleNow(array $schedule): \Carbon\Carbon
    {
        try {
            return \Carbon\Carbon::now($schedule['timezone'] ?? 'Asia/Riyadh');
        } catch (\Throwable $e) {
            return \Carbon\Carbon::now('Asia/Riyadh');
        }
    }

    /** true when this date + time is already in the past */
    private function timeHasPassed(string $date, string $time, \Carbon\Carbon $now): bool
    {
        try {
            return \Carbon\Carbon::parse("{$date} {$time}", $now->getTimezone())->lte($now);
        } catch (\Throwable $e) {
            return false;
        }
    }

}