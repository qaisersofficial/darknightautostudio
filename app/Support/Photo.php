<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * The studio's own pictures, kept in public/images. `scripts/optimise-media.mjs`
 * makes each one in three formats and a few widths and lists them in
 * public/images/manifest.json. A page names a picture by its path without an
 * ending ("images/work/hero-garage"); a file that isn't in the list, such as a
 * single JPEG added by hand ("images/work/new.jpg"), is shown as it is.
 */
class Photo
{
    /** @var array<string, array{width: int, height: int, widths: list<int>, fallback?: string}>|null */
    private static ?array $manifest = null;

    /**
     * Everything needed to show a picture, or null if there is no such file.
     *
     * @return array{src: string, light?: string, jpg: string, webp: string|null, avif: string|null, width: int, height: int}|null
     */
    public static function find(?string $path): ?array
    {
        $path = trim((string) $path, '/');

        if ($path === '' || str_contains($path, '..') || str_contains($path, '://')) {
            return null;
        }

        $entry = self::manifest()[$path] ?? null;

        if ($entry !== null) {
            $fallback = $entry['fallback'] ?? 'jpg';
            $set = fn (string $ending): string => implode(', ', array_map(fn (int $width): string => "/{$path}-{$width}.{$ending} {$width}w", $entry['widths']));

            return [
                'src' => "/{$path}-{$entry['width']}.{$fallback}",
                'light' => '/'.$path.'-'.min($entry['widths']).'.avif',
                'jpg' => $set($fallback),
                'webp' => $set('webp'),
                'avif' => $set('avif'),
                'width' => $entry['width'],
                'height' => $entry['height'],
            ];
        }

        $file = public_path($path);
        $size = is_file($file) ? @getimagesize($file) : false;

        if ($size === false) {
            return null;
        }

        return ['src' => '/'.$path, 'light' => '/'.$path, 'jpg' => '/'.$path, 'webp' => null, 'avif' => null, 'width' => $size[0], 'height' => $size[1]];
    }

    /** The address of the biggest copy, for share cards, linked data and the sitemap. */
    public static function url(?string $path): ?string
    {
        $photo = self::find($path);

        return $photo === null ? null : Seo::absolute($photo['src']);
    }

    /** Whether a file (such as a video) exists under public/. */
    public static function exists(?string $path): bool
    {
        $path = trim((string) $path, '/');

        return $path !== '' && ! str_contains($path, '..') && is_file(public_path($path));
    }

    /** @return array<string, array{width: int, height: int, widths: list<int>, fallback?: string}> */
    private static function manifest(): array
    {
        if (self::$manifest === null) {
            $file = public_path('images/manifest.json');
            self::$manifest = is_file($file) ? File::json($file) : [];
        }

        return self::$manifest;
    }
}
