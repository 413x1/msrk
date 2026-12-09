<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Compress uploaded images. On failure the original (≤ 2 MB) is kept (ERROR_HANDLING.md).
 */
class CompressImage implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public string $path) {}

    public function handle(): void
    {
        $disk = Storage::disk(config('msrk.files_disk'));

        try {
            if (! $disk->exists($this->path)) {
                return;
            }
            $image = Image::decodeBinary((string) $disk->get($this->path));
            if ($image->width() > 1600) {
                $image->scale(width: 1600);
            }
            $ext = strtolower(pathinfo($this->path, PATHINFO_EXTENSION));
            // PNG lossless; JPG/WebP pakai kualitas 80.
            $encoded = $ext === 'png'
                ? $image->encodeUsingFileExtension('png')
                : $image->encodeUsingFileExtension($ext === 'webp' ? 'webp' : 'jpg', quality: 80);
            $data = $encoded->toString();
            if (strlen($data) < $disk->size($this->path)) {
                $disk->put($this->path, $data);
            }
        } catch (\Throwable $e) {
            Log::warning('Kompres gambar gagal', ['path' => $this->path, 'error' => $e->getMessage()]);
        }
    }
}
