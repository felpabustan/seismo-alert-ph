<?php

namespace App\Http\Controllers;

use App\Models\AlertLog;
use App\Models\EarthquakeEvent;
use App\Services\GeoService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $recentEarthquakes = EarthquakeEvent::query()
            ->where('occurred_at', '>=', now()->subDay())
            ->orderByDesc('occurred_at')
            ->get();

        $earthquakesInRadius = [];

        if ($user->hasLocation()) {
            $earthquakesInRadius = $recentEarthquakes
                ->map(function (EarthquakeEvent $event) use ($user) {
                    $distanceKm = GeoService::haversineDistanceKm(
                        $user->latitude,
                        $user->longitude,
                        $event->latitude,
                        $event->longitude,
                    );

                    return [
                        'id' => $event->id,
                        'usgs_id' => $event->usgs_id,
                        'magnitude' => $event->magnitude,
                        'place' => $event->place,
                        'depth_km' => $event->depth_km,
                        'latitude' => $event->latitude,
                        'longitude' => $event->longitude,
                        'occurred_at' => $event->occurred_at->toIso8601String(),
                        'distance_km' => round($distanceKm, 1),
                    ];
                })
                ->filter(fn (array $event) => $event['distance_km'] <= $user->alert_radius_km)
                ->sortByDesc('occurred_at')
                ->take(10)
                ->values()
                ->all();
        }

        return Inertia::render('Dashboard', [
            'needsLocation' => ! $user->hasLocation(),
            'userLocation' => $user->hasLocation() ? [
                'latitude' => $user->latitude,
                'longitude' => $user->longitude,
                'address' => $user->address,
                'alert_radius_km' => $user->alert_radius_km,
            ] : null,
            'recentEarthquakes' => $recentEarthquakes->map(fn (EarthquakeEvent $event) => [
                'id' => $event->id,
                'magnitude' => $event->magnitude,
                'place' => $event->place,
                'depth_km' => $event->depth_km,
                'latitude' => $event->latitude,
                'longitude' => $event->longitude,
                'occurred_at' => $event->occurred_at->toIso8601String(),
            ]),
            'earthquakesInRadius' => $earthquakesInRadius,
            'stats' => [
                'total_alerts_sent' => AlertLog::query()->where('user_id', $user->id)->count(),
                'family_members_count' => $user->familyMembers()->count(),
                'alert_radius_km' => $user->alert_radius_km,
            ],
        ]);
    }
}
