<?php

namespace App\Filament\Support;

use App\Support\Media;

/**
 * The stored gallery holds each photo's address and size; the form holds the
 * uploaded file.
 */
class GalleryData
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function toForm(array $data): array
    {
        $data['gallery'] = array_map(
            fn (array $photo): array => $photo + ['file' => Media::path($photo['src'])],
            $data['gallery'] ?? [],
        );

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function toStored(array $data): array
    {
        if (! array_key_exists('gallery', $data)) {
            return $data;
        }

        $data['gallery'] = array_values(array_map(function (array $photo): array {
            $file = $photo['file'] ?? null;

            // A photo that shipped with the site has no uploaded file.
            if (! is_string($file)) {
                return ['src' => $photo['src'] ?? '', 'alt' => $photo['alt']];
            }

            $size = getimagesizefromstring((string) Media::disk()->get($file));

            return ['src' => Media::url($file), 'alt' => $photo['alt']]
                + ($size === false ? [] : ['width' => $size[0], 'height' => $size[1]]);
        }, $data['gallery']));

        return $data;
    }
}
