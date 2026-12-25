@props(['path', 'alt' => '', 'sizes' => '100vw', 'eager' => false])
{{-- One of the studio's pictures: AVIF or WebP where the browser can, JPEG otherwise.
     Width and height are always set, so the page never jumps when it loads. --}}
@php
    $photo = App\Support\Photo::find($path);
@endphp
@if ($photo)
    <picture>
        @if ($photo['avif'])
            <source type="image/avif" srcset="{{ $photo['avif'] }}" sizes="{{ $sizes }}">
            <source type="image/webp" srcset="{{ $photo['webp'] }}" sizes="{{ $sizes }}">
        @endif
        <img {{ $attributes->merge([
            'src' => $photo['src'],
            'srcset' => $photo['avif'] ? $photo['jpg'] : null,
            'sizes' => $photo['avif'] ? $sizes : null,
            'alt' => $alt,
            'width' => $photo['width'],
            'height' => $photo['height'],
            'decoding' => 'async',
            'loading' => $eager ? null : 'lazy',
            'fetchpriority' => $eager ? 'high' : null,
        ]) }}>
    </picture>
@endif
