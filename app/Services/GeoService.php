<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GeoService
{
    public static function haversineDistanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadiusKm * $c;
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $bindings
     */
    public static function haversineWithinRadiusScope(float $eventLat, float $eventLon): array
    {
        return [
            '(6371 * acos(
                cos(radians(latitude)) * cos(radians(?))
                * cos(radians(?) - radians(longitude))
                + sin(radians(latitude)) * sin(radians(?))
            )) <= alert_radius_km',
            [$eventLat, $eventLon, $eventLat],
        ];
    }

    public function reverseGeocode(float $latitude, float $longitude): ?string
    {
        $response = Http::withHeaders([
            'User-Agent' => 'SeismoAlertPH/1.0 (contact@seismoalert.ph)',
        ])->get('https://nominatim.openstreetmap.org/reverse', [
            'format' => 'json',
            'lat' => $latitude,
            'lon' => $longitude,
            'zoom' => 14,
        ]);

        if (! $response->successful()) {
            return null;
        }

        return $response->json('display_name');
    }
}
