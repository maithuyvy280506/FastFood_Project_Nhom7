<?php

return [
    'events_enabled' => env('DASHBOARD_EVENTS_ENABLED', env('APP_ENV') !== 'testing'),
    'events_port' => env('DASHBOARD_EVENTS_PORT', 8081),
    'signal_path' => env('DASHBOARD_SIGNAL_FILE', storage_path('app/private/dashboard-order-change')),
];
