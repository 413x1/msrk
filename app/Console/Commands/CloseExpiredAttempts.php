<?php

namespace App\Console\Commands;

use App\Services\AttemptService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('msrk:close-expired-attempts')]
#[Description('Submit dan nilai attempt yang lewat deadline_at')]
class CloseExpiredAttempts extends Command
{
    public function handle(AttemptService $attempts): int
    {
        $this->info('Attempt ditutup: '.$attempts->closeExpired());

        return self::SUCCESS;
    }
}
