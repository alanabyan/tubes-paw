<?php

namespace App\Console\Commands;

use App\Actions\ExpireOverdueOrders;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('orders:expire')]
#[Description('Tandai expired pesanan yang lewat batas waktu bayar tanpa notifikasi Midtrans')]
class ExpireOrders extends Command
{
    public function handle(ExpireOverdueOrders $expireOverdueOrders): int
    {
        $count = $expireOverdueOrders->handle();

        $this->info("{$count} pesanan ditandai kedaluwarsa.");

        return self::SUCCESS;
    }
}
