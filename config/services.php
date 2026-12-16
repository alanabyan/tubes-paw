<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
    ],

    /*
     * Rahasia untuk endpoint /cron/* yang dipanggil Vercel Cron
     * (Vercel mengirim header "Authorization: Bearer <CRON_SECRET>").
     */
    'cron' => [
        'secret' => env('CRON_SECRET'),
    ],

    'lalamove' => [
        'api_key' => env('LALAMOVE_API_KEY'),
        'api_secret' => env('LALAMOVE_API_SECRET'),
        'base_url' => env('LALAMOVE_BASE_URL', 'https://rest.sandbox.lalamove.com'),
        'market' => env('LALAMOVE_MARKET', 'ID'),
        'language' => env('LALAMOVE_LANGUAGE', 'id_ID'),

        /*
         * PRD Aturan 14: kendaraan dipilih otomatis dari yang terkecil yang muat
         * (muatan maks. per GET /v3/cities, kota Jakarta). Hanya kendaraan tertutup
         * supaya biji kopi terlindung dari hujan; motor tidak dipakai (min. 50 kg).
         *
         * service_type => [muatan maks. kg, label]
         */
        'vehicles' => [
            'MPV' => [200, 'Mobil MPV (maks. 200 kg)'],
            'VAN' => [600, 'Van (maks. 600 kg)'],
            'TRUCK330' => [1000, 'Truk kecil (maks. 1 ton)'],
            'ENGKELBOX' => [2000, 'Truk engkel box (maks. 2 ton)'],
            'CDDBOX' => [5000, 'Truk CDD box (maks. 5 ton)'],
            'FUSO_BOX' => [8000, 'Truk Fuso box (maks. 8 ton)'],
        ],
    ],

    /*
     * Reverse geocoding titik antar di checkout (OpenStreetMap Nominatim, tanpa API key).
     */
    'nominatim' => [
        'base_url' => env('NOMINATIM_BASE_URL', 'https://nominatim.openstreetmap.org'),
    ],

    'warehouse' => [
        'address' => env('WAREHOUSE_ADDRESS'),
        'lat' => env('WAREHOUSE_LAT'),
        'lng' => env('WAREHOUSE_LNG'),
        'contact_name' => env('WAREHOUSE_CONTACT_NAME', 'Gudang Fakoe Kopi'),
        'contact_phone' => env('WAREHOUSE_CONTACT_PHONE'),
    ],

];
