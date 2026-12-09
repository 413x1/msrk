<?php

return [
    // Disk for private content files (Cloudflare R2 in production; `local` in development).
    'files_disk' => env('MSRK_FILES_DISK', 'local'),

    // Disk for daily database backups.
    'backup_disk' => env('MSRK_BACKUP_DISK', 'local'),

    // Max active devices per account (BR-04).
    'max_devices' => 3,

    // Enforce the device limit on every request (disabled in most tests, see phpunit.xml).
    'enforce_devices' => env('MSRK_ENFORCE_DEVICES', true),
];
