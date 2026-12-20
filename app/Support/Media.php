<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Photos uploaded in the admin. They live in Supabase Storage, because Render's
 * disk is wiped on every restart, and are served from /media/ on this site.
 */
class Media
{
    public const string DISK = 'media';

    public static function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }

    /** Uploads are refused where the file would be lost at the next restart. */
    public static function canUpload(): bool
    {
        return config('filesystems.disks.media.driver') === 's3'
            ? filled(config('filesystems.disks.media.key')) && filled(config('filesystems.disks.media.bucket'))
            : ! app()->isProduction();
    }

    public static function url(string $path): string
    {
        return '/media/'.ltrim($path, '/');
    }

    /** The path on the disk for an address made by url(), or null for any other. */
    public static function path(string $url): ?string
    {
        return str_starts_with($url, '/media/') ? substr($url, strlen('/media/')) : null;
    }
}
