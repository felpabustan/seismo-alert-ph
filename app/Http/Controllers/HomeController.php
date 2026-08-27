<?php

namespace App\Http\Controllers;

use App\Models\EarthquakeEvent;
use App\Services\GeoService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        if (! $user) {
            return Inertia::render('Home', [
                'authenticated' => false,
            ]);
        }

        $earthquakes = EarthquakeEvent::query()
            ->orderByDesc('occurred_at')
            ->limit(25)
            ->get()
            ->map(function (EarthquakeEvent $event) use ($user) {
                $data = [
                    'id' => $event->id,
                    'usgs_id' => $event->usgs_id,
                    'magnitude' => $event->magnitude,
                    'place' => $event->place,
                    'depth_km' => $event->depth_km,
                    'latitude' => $event->latitude,
                    'longitude' => $event->longitude,
                    'occurred_at' => $event->occurred_at->toIso8601String(),
                    'distance_km' => null,
                ];

                if ($user->hasLocation()) {
                    $data['distance_km'] = round(GeoService::haversineDistanceKm(
                        $user->latitude,
                        $user->longitude,
                        $event->latitude,
                        $event->longitude,
                    ), 1);
                }

                return $data;
            });

        return Inertia::render('Home', [
            'authenticated' => true,
            'needsLocation' => ! $user->hasLocation(),
            'userLocation' => $user->hasLocation() ? [
                'latitude' => $user->latitude,
                'longitude' => $user->longitude,
                'address' => $user->address,
                'alert_radius_km' => $user->alert_radius_km,
            ] : null,
            'familyMembersCount' => $user->familyMembers()->count(),
            'earthquakes' => $earthquakes,
            'distressRateLimitPerHour' => config('seismo.distress_rate_limit_per_hour', 3),
        ]);
    }
}
