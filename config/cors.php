<?php

// Cross-Origin Resource Sharing. Allowed origins are configurable so the API can
// be locked down to known clients in deployment (comma-separated env value).
// localhost / 127.0.0.1 on any port is always allowed so browser-based dev
// clients (e.g. `flutter run -d chrome`, which picks a random port) work
// out of the box even when origins are otherwise restricted.
$origins = array_values(array_filter(array_map(
    'trim',
    explode(',', (string) env('CORS_ALLOWED_ORIGINS', '*')),
)));

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => $origins === [] ? ['*'] : $origins,
    'allowed_origins_patterns' => [
        '#^https?://localhost(:\d+)?$#',
        '#^https?://127\.0\.0\.1(:\d+)?$#',
    ],
    'allowed_headers' => ['*'],
    'exposed_headers' => ['X-Request-Id'],
    'max_age' => 86400,
    'supports_credentials' => false,
];
