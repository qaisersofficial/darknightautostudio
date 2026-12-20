<?php

namespace App\Http\Controllers;

use App\Support\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** An uploaded photo. Its name never changes its contents, so it is cached for a year. */
class MediaController extends Controller
{
    public function __invoke(string $path): StreamedResponse
    {
        abort_unless(Media::disk()->exists($path), 404);

        return Media::disk()->response($path, null, [
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
