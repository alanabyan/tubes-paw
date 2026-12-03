<?php

/*
|--------------------------------------------------------------------------
| Akun awal admin & owner
|--------------------------------------------------------------------------
|
| Admin dan owner hanya dibuat lewat seeder (PRD Aturan 10). Di production
| password wajib diisi lewat .env; nilai bawaan "password" hanya untuk lokal.
|
*/

return [

    'admin' => [
        'name' => env('SEED_ADMIN_NAME', 'Admin Fakoe'),
        'email' => env('SEED_ADMIN_EMAIL', 'admin@fakoekopi.test'),
        'password' => env('SEED_ADMIN_PASSWORD', 'password'),
    ],

    'owner' => [
        'name' => env('SEED_OWNER_NAME', 'Owner Fakoe'),
        'email' => env('SEED_OWNER_EMAIL', 'owner@fakoekopi.test'),
        'password' => env('SEED_OWNER_PASSWORD', 'password'),
    ],

];
