<?php

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['GET', 'POST'],
    'allowed_origins' => [
        env('STOREFRONT_URL', 'http://127.0.0.1:5500'),
        'http://localhost:5500',
    ],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type', 'X-Cart-Token'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
