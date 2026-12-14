<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cadangan bila webhook "expire" Midtrans tidak sampai (PRD S3). Di Vercel dipicu lewat Vercel Cron → /cron/expire-orders.
Schedule::command('orders:expire')->everyTenMinutes()->withoutOverlapping();
