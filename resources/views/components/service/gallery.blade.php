@props(['service'])
{{-- Shown once the studio sends real photos. Every photo needs a description. --}}
@if (! empty($service->gallery))
    <section class="mt-14" aria-labelledby="gallery-heading">
        <h2 id="gallery-heading" class="text-3xl sm:text-4xl">{{ $service->block('gallery.heading') ?: 'Gallery' }}</h2>
        @if ($service->block('gallery.text') !== '')
            <p class="mt-4 max-w-2xl">{{ $service->block('gallery.text') }}</p>
        @endif
        <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($service->gallery as $photo)
                <li>
                    <img class="h-auto w-full rounded-image object-cover" src="{{ $photo['src'] }}" alt="{{ $photo['alt'] }}"
                        width="{{ $photo['width'] ?? 600 }}" height="{{ $photo['height'] ?? 600 }}" loading="lazy" decoding="async">
                </li>
            @endforeach
        </ul>
    </section>
@endif
