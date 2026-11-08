<?php

return [
    'client_id' => env('DITUSI_CLIENT_ID'),
    'client_key' => env('DITUSI_CLIENT_KEY'),
    'webhook_token' => env('DITUSI_WEBHOOK_TOKEN'),
    'base_url' => env('DITUSI_BASE_URL', 'https://api.ditusi.co.id/api/v1'),
    'sandbox_url' => env('DITUSI_SANDBOX_URL', 'https://api.ditusi.co.id/api/dev/v1'),
    'use_sandbox' => env('DITUSI_USE_SANDBOX', true),
];
