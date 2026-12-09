<?php

namespace App\Services;

use App\Jobs\CompressImage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Private file storage (Cloudflare R2 in production) + short-lived signed URLs.
 */
class FileService
{
    public const MAX_KB = 2048; // BR-13

    public const IMAGE_MIMES = 'jpg,jpeg,png,webp';

    public function disk(): Filesystem
    {
        return Storage::disk(config('msrk.files_disk'));
    }

    /**
     * Store an upload under a UUID name. Images are compressed on the queue.
     */
    public function store(UploadedFile $file, string $directory): string
    {
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        $path = trim($directory, '/').'/'.Str::uuid().'.'.$extension;
        $this->disk()->put($path, $file->getContent());

        if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            CompressImage::dispatch($path);
        }

        return $path;
    }

    /**
     * Signed URL valid for 5 minutes. Call only after AccessService::canAccess passed.
     */
    public function url(?string $path, int $minutes = 5): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        try {
            return $this->disk()->temporaryUrl($path, now()->addMinutes($minutes));
        } catch (\Throwable) {
            return null;
        }
    }

    public function delete(?string $path): void
    {
        if ($path) {
            $this->disk()->delete($path);
        }
    }
}
