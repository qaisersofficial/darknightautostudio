@php
    use App\Support\Link;
    use App\Support\Photo;
    use App\Support\Seo;
@endphp
@php
    $hero = Photo::find($page->block('hero.image'));
@endphp
<x-layout :title="$page->seo_title" :description="$page->description" :offer="true"
    :schema="[Seo::business($settings, $page->description, App\Models\Service::menu())]">
    @if ($hero && $hero['avif'])
        {{-- The first picture on the page starts downloading with the page, not after the stylesheet. --}}
        <x-slot:head>
            <link rel="preload" as="image" type="image/avif" fetchpriority="high" imagesrcset="{{ $hero['avif'] }}" imagesizes="(min-width: 1024px) 50vw, 100vw">
        </x-slot:head>
    @endif
    <section class="hero on-dark relative isolate overflow-hidden bg-ink bg-[radial-gradient(ellipse_at_top_right,_#3c1a11_0%,_transparent_60%)] px-4 py-16 text-white sm:py-24" aria-labelledby="page-heading">
        @if ($hero)
            {{-- Decoration behind the text, so it has no description. It drifts for four seconds and stops. --}}
            <div class="hero-media absolute inset-y-0 right-0 -z-20 w-full overflow-hidden lg:w-1/2">
                <x-photo :path="$page->block('hero.image')" alt="" sizes="(min-width: 1024px) 50vw, 100vw" :eager="true" class="hero-image h-full w-full object-cover" />
            </div>
            <div class="hero-scrim absolute inset-0 -z-10"></div>
        @endif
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
                    <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($instagram as $post)
                            <li>
                                <figure class="flex h-full flex-col rounded-image border border-white/15 bg-card p-4 sm:p-6">
                                    @if ($post->video_path && Photo::exists($post->video_path))
                                        {{-- Silent, never starts by itself, and has its own play and pause button. --}}
                                        <video class="aspect-[9/16] w-full rounded-lg bg-black object-contain" controls playsinline preload="none"
                                            @if ($poster = Photo::find($post->image_path)) poster="{{ $poster['light'] ?? $poster['src'] }}" @endif
                                            aria-label="{{ $post->title }}" aria-describedby="work-{{ $post->id }}-text">
                                            <source src="/{{ ltrim($post->video_path, '/') }}" type="video/mp4">
                                            <a href="/{{ ltrim($post->video_path, '/') }}">{{ $post->title }} (video)</a>
                                        </video>
                                    @elseif ($post->image_path)
                                        <x-photo :path="$post->image_path" :alt="$post->alt_text ?? ''" sizes="(min-width: 1024px) 340px, (min-width: 640px) 45vw, 90vw" class="aspect-[9/16] w-full rounded-lg object-cover" />
                                    @endif
                                    <figcaption class="mt-4 flex grow flex-col">
                                        <h3 class="text-xl">{{ $post->title }}</h3>
                                        @if ($post->caption)
                                            <span class="mt-1 block font-bold text-rust-light">{{ $post->caption }}</span>
                                        @endif
                                        <span id="work-{{ $post->id }}-text" class="mt-3 block grow">{{ $post->description }}</span>
                                        <a class="mt-4 inline-flex min-h-11 items-center self-start font-bold text-rust-light underline" href="{{ $post->url() }}">{{ $page->block('work.card_watch') }}<span class="sr-only">, {{ $post->title }}</span></a>
                                    </figcaption>
                                </figure>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-4 max-w-2xl text-sm">{{ $page->block('work.video_note') }}</p>
                @endif

                <p class="mt-8">
                    <a class="button button-outline" href="{{ $settings->instagram_url }}">{{ $page->block('work.link') }}</a>
                </p>
            </div>
        </section>
    @endif

    <x-call-to-action :page="$page" />
</x-layout>
