@props(['service', 'settings'])
<section class="on-dark bg-brown px-4 py-16 text-white" aria-labelledby="closing-heading">
    <div class="container-content">
        <h2 id="closing-heading" class="text-3xl sm:text-4xl">{{ $service->block('closing.heading') ?: 'Book '.$service->name }}</h2>
        @if ($service->block('closing.text') !== '')
            <p class="mt-4 max-w-2xl">{{ $service->block('closing.text') }}</p>
        @endif
        <div class="mt-8 flex flex-wrap gap-4">
            <a class="button button-primary" href="{{ $service->bookingUrl() }}">Book online</a>
            @if ($settings->whatsappUrl())
                <a class="button button-whatsapp" href="{{ $settings->whatsappUrl($service->whatsappMessage('book')) }}">Chat and book on WhatsApp</a>
            @endif
            <a class="button button-outline" href="tel:{{ $settings->phoneDigits() }}">Call {{ $settings->phone }}</a>
        </div>
    </div>
</section>
