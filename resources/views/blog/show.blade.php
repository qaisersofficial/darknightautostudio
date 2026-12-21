@php
    use App\Support\Link;
    $date = $post->published_at?->timezone(App\Http\Controllers\BookingController::TIME_ZONE);
@endphp
<x-layout :title="$post->seo_title" :description="$post->description" :offer="true" type="article"
    :image="$post->imageSrc()" :image-alt="$post->image_alt" :schema="App\Support\Seo::postSchemas($post, $settings, $page->block('post.breadcrumb'))">
    <article class="px-4 py-12 sm:py-16">
        <div class="container-content">
            <nav aria-label="Breadcrumb">
                <ol class="flex flex-wrap items-center gap-x-2 text-sm">
                    <li><a class="inline-flex min-h-11 min-w-11 items-center justify-center underline underline-offset-4" href="/">Home</a></li>
                    <li class="flex items-center gap-x-2"><span aria-hidden="true">/</span><a class="inline-flex min-h-11 min-w-11 items-center justify-center underline underline-offset-4" href="{{ Link::to('diy-blog') }}">{{ $page->block('post.breadcrumb') }}</a></li>
                    <li class="flex items-center gap-x-2"><span aria-hidden="true">/</span><span aria-current="page">{{ $post->title }}</span></li>
                </ol>
            </nav>

            <h1 class="mt-4 max-w-3xl text-[1.9rem] sm:text-5xl">{{ $post->heading }}</h1>
            <p class="mt-4 text-grey-dark">
                {{ $page->block('post.published') }}
                <time datetime="{{ $date?->toDateString() }}">{{ $date?->format('F j, Y') }}</time>
                @if ($post->category)
                    &middot; <a class="inline-flex min-h-11 items-center text-rust underline" href="{{ $post->category->url() }}">{{ $post->category->name }}</a>
                @endif
            </p>

            @if ($post->imageSrc())
                <img class="mt-8 aspect-[3/2] w-full max-w-3xl rounded-image object-cover" src="{{ $post->imageSrc() }}"@if ($post->imageSrcset()) srcset="{{ $post->imageSrcset() }}" sizes="(min-width: 800px) 768px, 100vw"@endif alt="{{ $post->image_alt }}" width="1000" height="667" fetchpriority="high" decoding="async" referrerpolicy="no-referrer">
            @endif

            <div class="prose mt-8">
                {!! $post->bodyHtml() !!}
            </div>
        </div>
    </article>

    @if ($related->isNotEmpty())
        <section class="px-4 pb-16" aria-labelledby="more-heading">
            <div class="container-content">
                <h2 id="more-heading" class="text-3xl">{{ $page->block('post.more') }}</h2>
                <ul class="mt-6 grid gap-6 md:grid-cols-2">
                    @foreach ($related as $item)
                        <x-post-card :post="$item" :page="$page" />
                    @endforeach
                </ul>
                <p class="mt-6"><a class="inline-flex min-h-11 items-center text-rust underline" href="{{ Link::to('diy-blog') }}">{{ $page->block('post.back') }}</a></p>
            </div>
        </section>
    @endif

    @if ($page->block('post.services') !== '' && $services->isNotEmpty())
        <section class="px-4 pb-16" aria-labelledby="services-heading">
            <div class="container-content">
                <h2 id="services-heading" class="text-3xl">{{ $page->block('post.services') }}</h2>
                <x-service-cards :services="$services" />
            </div>
        </section>
    @endif

    <x-call-to-action :page="$page" />
</x-layout>
