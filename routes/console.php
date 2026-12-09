<?php

use Illuminate\Support\Facades\Schedule;

// ARCHITECTURE.md: job terjadwal (timezone aplikasi Asia/Jakarta).
Schedule::command('msrk:close-expired-attempts')->everyMinute()->withoutOverlapping();
Schedule::command('msrk:expire-unpaid-orders')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('msrk:expire-entitlements')->dailyAt('00:05');
Schedule::command('msrk:backup-database')->dailyAt('02:00');
