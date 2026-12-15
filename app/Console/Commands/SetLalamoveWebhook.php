<?php

namespace App\Console\Commands;

use App\Services\Lalamove;
use App\Services\LalamoveException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('lalamove:webhook {url? : URL webhook lengkap; default route lalamove.webhook dari APP_URL}')]
#[Description('Daftarkan URL webhook ke Lalamove (PATCH /v3/webhook)')]
class SetLalamoveWebhook extends Command
{
    public function handle(Lalamove $lalamove): int
    {
        $url = (string) ($this->argument('url') ?: route('lalamove.webhook'));

        if (! str_starts_with($url, 'https://')) {
            $this->error("URL webhook harus https dan bisa diakses dari internet: {$url}");

            return self::FAILURE;
        }

        try {
            $registered = $lalamove->setWebhookUrl($url);
        } catch (LalamoveException $exception) {
            $this->error('Lalamove menolak URL webhook: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Webhook Lalamove terdaftar: {$registered}");

        return self::SUCCESS;
    }
}
