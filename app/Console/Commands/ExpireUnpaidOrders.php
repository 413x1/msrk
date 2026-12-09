<?php

namespace App\Console\Commands;

use App\Services\OrderService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('msrk:expire-unpaid-orders')]
#[Description('Pesanan menunggu_bukti lebih dari 1 jam menjadi kedaluwarsa')]
class ExpireUnpaidOrders extends Command
{
    public function handle(OrderService $orders): int
    {
        $this->info('Pesanan kedaluwarsa: '.$orders->expireUnpaid());

        return self::SUCCESS;
    }
}
