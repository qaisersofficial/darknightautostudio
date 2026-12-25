@props(['service', 'settings'])
@php
    $hasPhoto = App\Support\Photo::find($service->photo_path) !== null;
@endphp
<section class="on-dark bg-ink bg-[radial-gradient(ellipse_at_top_right,_#3c1a11_0%,_transparent_60%)] px-4 pt-4 pb-14 text-white sm:pb-20" aria-labelledby="page-heading">
    <div class="container-content">
        <x-service.breadcrumb :service="$service" />
        <div @class(['mt-6', 'lg:grid lg:grid-cols-[minmax(0,1fr)_26rem] lg:items-center lg:gap-12' => $hasPhoto])>
            <div>
                <h1 id="page-heading" class="max-w-4xl text-[1.9rem] sm:text-5xl">{{ $service->heading ?? $service->name }}</h1>
                @if ($service->tagline)
                    <p class="mt-4 max-w-3xl font-display text-xl font-bold text-rust-light sm:text-2xl">{{ $service->tagline }}</p>
                @endif
                @if ($service->intro)
                    <p class="mt-5 max-w-2xl text-lg">{{ $service->intro }}</p>
                @endif
                <div class="mt-8 flex flex-wrap gap-4">
                    <a class="button button-primary" href="{{ $service->bookingUrl() }}">Book online</a>
                    @if ($settings->whatsappUrl())
                        <a class="button button-whatsapp" href="{{ $settings->whatsappUrl($service->whatsappMessage('quote')) }}">Get a quote on WhatsApp</a>
                    @endif
                </div>
            </div>
            @if ($hasPhoto)
                <x-photo :path="$service->photo_path" :alt="$service->photo_alt ?? ''" sizes="(min-width: 1024px) 416px, calc(100vw - 2rem)" :eager="true" class="mt-8 h-auto w-full rounded-image object-cover lg:mt-0" />
            @endif
        </div>
    </div>
</section>
