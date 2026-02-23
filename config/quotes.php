<?php

return [
  'api' => [
    'base_url' => env('QUOTES_API_URL', 'https://dummyjson.com'),
    'endpoint' => '/quotes',
  ],

  'rate_limit' => [
    'request_limit' => env('QUOTES_RATE_LIMIT', 5),
    'time_window' => env('QUOTES_TIME_WINDOW', 30), // seconds
  ],

  'cache' => [
    'driver' => env('QUOTES_CACHE_DRIVER', config('cache.default')),
    'key' => 'quotes:storage',
    'rate_limit_key' => 'quotes:rate_limit',
  ],
];