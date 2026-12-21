@php
    use App\Support\Link;
    use App\Support\Seo;
@endphp
<x-layout :title="$page->seo_title" :description="$page->description" :offer="true"
    :schema="[Seo::business($settings, $page->description, App\Models\Service::menu())]">
    <section class="on-dark bg-ink bg-[radial-gradient(ellipse_at_top_right,_#3c1a11_0%,_transparent_60%)] px-4 py-16 text-white sm:py-24" aria-labelledby="page-heading">
        <div class="container-content">
            <h1 id="page-heading">
                <span class="eyebrow block font-sans">{{ $page->heading }}</span><span class="sr-only">: </span>
                <span class="mt-3 block text-[1.9rem] sm:text-5xl lg:text-6xl">{{ $page->block('hero.tagline') }}</span>
            </h1>
            <p class="mt-5 max-w-2xl text-lg">{{ $page->lead }}</p>
            <div class="mt-8 flex flex-wrap gap-4">
                <a class="button button-primary" href="{{ Link::to('book-now') }}">{{ $page->block('hero.primary') }}</a>
                <a class="button button-outline" href="#services">{{ $page->block('hero.secondary') }}</a>
            </div>
        </div>
    </section>

    @if ($reviews->isNotEmpty())
        <section class="on-dark bg-night px-4 py-16 text-white" aria-labelledby="reviews-heading">
            <div class="container-content">
                <p class="eyebrow">{{ $page->block('reviews.eyebrow') }}</p>
                <h2 id="reviews-heading" class="mt-2 text-3xl sm:text-4xl">{{ $page->block('reviews.heading') }}</h2>
                <p class="mt-4 max-w-2xl">{{ $page->block('reviews.text') }}</p>

                <ul class="mt-8 grid gap-6 md:grid-cols-3">
                    @foreach ($reviews as $review)
                        <li>
                            <figure class="flex h-full flex-col rounded-image border border-white/15 bg-card p-6">
                                <blockquote class="grow text-lg">
                                    <p>“{{ $review->body }}”</p>
                                </blockquote>
                                <figcaption class="mt-4 font-bold text-rust-light">{{ $review->author }}</figcaption>
                            </figure>
                        </li>
                    @endforeach
                </ul>

                @if ($settings->reviews_url)
                    <p class="mt-8">
                        <a class="button button-outline" href="{{ $settings->reviews_url }}">{{ $page->block('reviews.link') }}</a>
                    </p>
                @endif
            </div>
        </section>
    @endif

    <section id="services" class="px-4 py-16" aria-labelledby="services-heading">
        <div class="container-content">
            <h2 id="services-heading" class="text-3xl sm:text-4xl">{{ $page->block('services.heading') }}</h2>
            <p class="mt-4 max-w-2xl">{{ $page->block('services.text') }}</p>
            <x-service-cards :services="$services" />
        </div>
    </section>

    @if ($settings->instagram_url)
        <section class="on-dark bg-night px-4 py-16 text-white" aria-labelledby="work-heading">
            <div class="container-content">
                <p class="eyebrow">{{ $page->block('work.eyebrow') }}</p>
                <h2 id="work-heading" class="mt-2 text-3xl sm:text-4xl">{{ $page->block('work.heading') }}</h2>
                <p class="mt-4 max-w-2xl">{{ $page->block('work.text') }}</p>

                @if ($instagram->isNotEmpty())
                    <ul class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($instagram as $post)
                            <li>
                                <article class="flex h-full flex-col rounded-image border border-white/15 bg-card p-6" data-embed
                                    data-src="{{ $post->embedUrl() }}" data-title="{{ $page->block('work.card_frame') }} {{ $post->title }}" data-height="560">
                                    <h3 class="text-xl">{{ $post->title }}</h3>
                                    <p class="mt-3 grow">{{ $post->description }}</p>
                                    <p class="mt-4 flex flex-col items-start gap-3">
                                        <a class="inline-flex min-h-11 items-center font-bold text-rust-light underline" href="{{ $post->url() }}">{{ $page->block('work.card_watch') }}<span class="sr-only">, {{ $post->title }}</span></a>
                                        <button type="button" class="button button-outline hidden js:inline-flex" data-embed-button>{{ $page->block('work.card_show') }}<span class="sr-only">, {{ $post->title }}</span></button>
                                    </p>
                                </article>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-4 max-w-2xl text-sm">{{ $page->block('work.card_note') }}</p>
                @endif

                <p class="mt-8">
                    <a class="button button-outline" href="{{ $settings->instagram_url }}">{{ $page->block('work.link') }}</a>
                </p>
            </div>
        </section>
    @endif

    <x-call-to-action :page="$page" />
</x-layout>
