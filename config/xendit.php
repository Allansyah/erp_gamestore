<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Xendit Secret API Key
    |--------------------------------------------------------------------------
    */
    'secret_key' => env('XENDIT_SECRET_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Xendit Public API Key
    |--------------------------------------------------------------------------
    */
    'public_key' => env('XENDIT_PUBLIC_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Webhook Verification Token
    |--------------------------------------------------------------------------
    */
    'webhook_verification_token' => env('XENDIT_WEBHOOK_VERIFICATION_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Default Currency
    |--------------------------------------------------------------------------
    */
    'currency' => env('XENDIT_CURRENCY', 'IDR'),

    /*
    |--------------------------------------------------------------------------
    | API URL
    |--------------------------------------------------------------------------
    */
    'api_url' => env('XENDIT_API_URL', 'https://api.xendit.co'),

    /*
    |--------------------------------------------------------------------------
    | Halaman pembayaran sendiri (Payments API v3) — diuji di sandbox 29-11-2026
    |--------------------------------------------------------------------------
    | Kode kanal & perilaku sudah dicoba langsung ke sandbox: QRIS (QR_STRING), 6 bank VA
    | (VIRTUAL_ACCOUNT_NUMBER), DANA (WEB_URL), SHOPEEPAY (DEEPLINK_URL + QR_STRING),
    | OVO (wajib channel_properties.account_mobile_number). 'INVOICE' = halaman Xendit lama (cadangan).
    */
    'payments_api_version' => '2024-11-11',
    'direct_checkout' => (bool) env('XENDIT_DIRECT_CHECKOUT', true),

    'channels' => [
        'QRIS' => ['label' => 'QRIS', 'group' => 'qris', 'hint' => 'Scan dari aplikasi bank atau e-wallet apa pun', 'min' => 1],
        'BCA_VIRTUAL_ACCOUNT' => ['label' => 'BCA Virtual Account', 'bank' => 'BCA', 'group' => 'va', 'min' => 10000],
        'BNI_VIRTUAL_ACCOUNT' => ['label' => 'BNI Virtual Account', 'bank' => 'BNI', 'group' => 'va', 'min' => 10000],
        'BRI_VIRTUAL_ACCOUNT' => ['label' => 'BRI Virtual Account', 'bank' => 'BRI', 'group' => 'va', 'min' => 10000],
        'MANDIRI_VIRTUAL_ACCOUNT' => ['label' => 'Mandiri Virtual Account', 'bank' => 'Mandiri', 'group' => 'va', 'min' => 10000],
        'PERMATA_VIRTUAL_ACCOUNT' => ['label' => 'Permata Virtual Account', 'bank' => 'Permata', 'group' => 'va', 'min' => 10000],
        'BSI_VIRTUAL_ACCOUNT' => ['label' => 'BSI Virtual Account', 'bank' => 'BSI', 'group' => 'va', 'min' => 10000],
        'DANA' => ['label' => 'DANA', 'group' => 'ewallet', 'min' => 100],
        'OVO' => ['label' => 'OVO', 'group' => 'ewallet', 'min' => 100, 'needs_phone' => true],
        'SHOPEEPAY' => ['label' => 'ShopeePay', 'group' => 'ewallet', 'min' => 100],
        'INVOICE' => ['label' => 'Metode lain (halaman Xendit)', 'group' => 'other', 'min' => 1],
    ],
];