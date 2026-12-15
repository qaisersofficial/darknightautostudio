@props(['service', 'settings'])
<section class="on-dark bg-ink bg-[radial-gradient(ellipse_at_top_right,_#3c1a11_0%,_transparent_60%)] px-4 pt-4 pb-14 text-white sm:pb-20" aria-labelledby="page-heading">
    <div class="container-content">
        <x-service.breadcrumb :service="$service" />
        <h1 id="page-heading" class="mt-6 max-w-4xl text-[1.9rem] sm:text-5xl">{{ $service->heading ?? $service->name }}</h1>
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
</section>
