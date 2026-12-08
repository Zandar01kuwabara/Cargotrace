<?php

return [

    /*
    | Delay classification (hours). Rule from the brief:
    |   0 - low_max      => LOW
    |   > low_max - medium_max => MEDIUM
    |   > medium_max     => HIGH
    | These are defaults; an administrator can override them in the Settings page
    | (stored in the `settings` table). Change them per group scenario (e.g. 12/18/24 h).
    */
    'delay' => [
        'low_max_hours' => (float) env('DELAY_LOW_MAX_HOURS', 6),
        'medium_max_hours' => (float) env('DELAY_MEDIUM_MAX_HOURS', 24),
    ],

    // Show demo credentials on the login page (enable only on the demo deployment).
    'show_demo_accounts' => (bool) env('SHOW_DEMO_ACCOUNTS', false),

    // Advanced feature: also send notifications by e-mail (uses the configured mailer).
    'mail_notifications' => (bool) env('MAIL_NOTIFICATIONS_ENABLED', false),

    // Tolerance for events timestamped slightly in the future (clock skew), in minutes.
    'event_future_tolerance_minutes' => 5,

    'geocoding' => [
        'base_url' => env('GEOCODING_BASE_URL', 'https://nominatim.openstreetmap.org'),
        'timeout' => (int) env('GEOCODING_TIMEOUT', 5),
        'user_agent' => env('GEOCODING_USER_AGENT', 'CargoTrace/1.0 (student project)'),
        'email' => env('GEOCODING_CONTACT_EMAIL'),
        'api_key' => env('GEOCODING_API_KEY'),
    ],

    'weather' => [
        'base_url' => env('WEATHER_BASE_URL', 'https://api.open-meteo.com/v1'),
        'timeout' => (int) env('WEATHER_TIMEOUT', 5),
        // Optional: only needed for Open-Meteo's commercial plan.
        'api_key' => env('WEATHER_API_KEY'),
    ],

    'map' => [
        'tile_url' => env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    ],
];
