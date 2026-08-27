<?php

return [
    'usgs_feed_url' => env('USGS_FEED_URL', 'https://earthquake.usgs.gov/earthquakes/feed/v1.0/summary/2.5_hour.geojson'),
    'alert_magnitude_threshold' => (float) env('ALERT_MAGNITUDE_THRESHOLD', 4.5),
    'sms_rate_limit_per_hour' => 3,
    'distress_rate_limit_per_hour' => 3,
    'max_family_members' => 10,
    'alert_radius_min_km' => 50,
    'alert_radius_max_km' => 500,
    'alert_radius_default_km' => 100,
];
