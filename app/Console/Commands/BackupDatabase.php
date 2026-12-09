<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

#[Signature('msrk:backup-database')]
#[Description('Dump MySQL (gzip) ke disk backup (R2 di produksi)')]
class BackupDatabase extends Command
{
    public function handle(): int
    {
        $db = config('database.connections.mysql');
        $file = storage_path('app/backup-'.now()->format('Ymd-His').'.sql.gz');

        $result = Process::env(['MYSQL_PWD' => (string) $db['password']])
            ->timeout(600)
            ->run(sprintf(
                'mysqldump --single-transaction --quick -h %s -P %s -u %s %s | gzip > %s',
                escapeshellarg((string) $db['host']), escapeshellarg((string) $db['port']),
                escapeshellarg((string) $db['username']), escapeshellarg((string) $db['database']),
                escapeshellarg($file),
            ));

        if ($result->failed() || ! is_file($file)) {
            $this->error('Backup gagal: '.$result->errorOutput());
            report(new \RuntimeException('Backup database gagal: '.$result->errorOutput()));

            return self::FAILURE;
        }

        $stream = fopen($file, 'r');
        if ($stream === false) {
            $this->error('Backup gagal: file dump tidak bisa dibaca.');

            return self::FAILURE;
        }
        Storage::disk(config('msrk.backup_disk'))->put('backups/'.basename($file), $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }
        @unlink($file);

        $this->info('Backup tersimpan: '.basename($file));

        return self::SUCCESS;
    }
}
