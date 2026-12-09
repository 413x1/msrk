<?php

namespace App\Console\Commands;

use App\Enums\EntitlementStatus;
use App\Models\Entitlement;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('msrk:expire-entitlements')]
#[Description('Akses yang lewat ends_at menjadi habis')]
class ExpireEntitlements extends Command
{
    public function handle(): int
    {
        $count = Entitlement::query()
            ->where('status', EntitlementStatus::Aktif)
            ->where('ends_at', '<=', now())
            ->update(['status' => EntitlementStatus::Habis, 'updated_at' => now()]);

        $this->info('Akses habis: '.$count);

        return self::SUCCESS;
    }
}
