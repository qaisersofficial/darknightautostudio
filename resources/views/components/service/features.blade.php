@props(['service', 'dark' => false])
@if (! empty($service->features))
    <section id="features" class="mt-14" aria-labelledby="features-heading">
        <h2 id="features-heading" class="text-3xl sm:text-4xl">{{ $service->block('features.heading') ?: 'How It Works' }}</h2>
        @if ($service->block('features.text') !== '')
            <p class="mt-4 max-w-2xl">{{ $service->block('features.text') }}</p>
        @endif
        <ul class="mt-8 grid gap-6 md:grid-cols-3">
            @foreach ($service->features as $feature)
                <li @class([
                    'rounded-image border p-6',
                    'border-white/15 bg-card' => $dark,
                    'border-black/10 bg-white shadow-sm' => ! $dark,
                ])>
                    <h3 class="text-xl sm:text-2xl">{{ $feature['title'] }}</h3>
                    <p class="mt-3">{{ $feature['text'] }}</p>
                </li>
            @endforeach
        </ul>
    </section>
@endif
