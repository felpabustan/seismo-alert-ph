<?php

namespace App\Jobs;

use App\Models\EarthquakeEvent;
use App\Models\User;
use App\Services\GeoService;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PollUsgsSeismicFeedJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function handle(): void
    {
        $feedUrl = config('seismo.usgs_feed_url');
        $threshold = config('seismo.alert_magnitude_threshold');

        $response = Http::timeout(30)->get($feedUrl);

        if (! $response->successful()) {
            Log::error('Failed to fetch USGS seismic feed', ['status' => $response->status()]);

            return;
        }

        $features = $response->json('features', []);

        foreach ($features as $feature) {
            $usgsId = $feature['id'] ?? null;

            if (! $usgsId || EarthquakeEvent::query()->where('usgs_id', $usgsId)->exists()) {
                continue;
            }

            $properties = $feature['properties'] ?? [];
            $geometry = $feature['geometry']['coordinates'] ?? [];

            if (count($geometry) < 2) {
                continue;
            }

            $event = EarthquakeEvent::query()->create([
                'usgs_id' => $usgsId,
                'magnitude' => (float) ($properties['mag'] ?? 0),
                'place' => $properties['place'] ?? 'Unknown location',
                'depth_km' => (float) ($geometry[2] ?? 0),
                'longitude' => (float) $geometry[0],
                'latitude' => (float) $geometry[1],
                'occurred_at' => isset($properties['time'])
                    ? Carbon::createFromTimestampMs((int) $properties['time'])
                    : now(),
                'raw_data' => $feature,
            ]);

            if ($event->magnitude < $threshold) {
                continue;
            }

            $this->dispatchAlertsForEvent($event);
        }
    }

    protected function dispatchAlertsForEvent(EarthquakeEvent $event): void
    {
        [$distanceSql, $bindings] = GeoService::haversineWithinRadiusScope(
            $event->latitude,
            $event->longitude,
        );

        $users = User::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereNotNull('phone_number')
            ->whereRaw($distanceSql, $bindings)
            ->get();

        foreach ($users as $user) {
            $distanceKm = GeoService::haversineDistanceKm(
                $user->latitude,
                $user->longitude,
                $event->latitude,
                $event->longitude,
            );

            SendEarthquakeAlertJob::dispatch($user, $event, $distanceKm);
        }
    }
}
