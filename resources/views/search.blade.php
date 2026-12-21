@php
    use App\Support\Link;
    $text = fn (string $key) => $page->text('results.'.$key, ['query' => $query]);
@endphp
<x-layout :title="$page->seo_title" :description="$page->description" :noindex="true">
    <div class="px-4 py-12 sm:py-16">
        <div class="container-content">
            <h1 class="max-w-3xl text-[1.9rem] sm:text-5xl">{{ $page->heading }}</h1>
            <p class="mt-5 max-w-2xl text-lg">{{ $page->lead }}</p>

            <form class="mt-8 max-w-2xl" role="search" method="get" action="{{ Link::to('search') }}">
                <label class="field-label" for="search-q">{{ $page->block('form.label') }}</label>
                <div class="mt-2 flex flex-wrap gap-3">
                    <input class="field-input mt-0! min-w-0 flex-1" id="search-q" name="q" type="search" value="{{ $query }}" maxlength="100" autocomplete="off">
                    <button type="submit" class="button button-primary">{{ $page->block('form.button') }}</button>
                </div>
            </form>

            @if ($state === 'short')
                <p class="mt-8 font-bold" role="status">{{ $text('too_short') }}</p>
            @elseif ($state === 'busy')
                <p class="mt-8 font-bold" role="status">{{ $text('too_many') }}</p>
            @elseif ($state === 'results')
                <h2 class="mt-12 text-3xl">{{ $text('heading') }}</h2>

                @if ($services->isEmpty() && $posts->isEmpty())
                    <p class="mt-4" role="status">{{ $text('none') }}</p>
                    <p class="mt-4 flex flex-wrap gap-3">
                        <a class="button button-primary" href="{{ Link::to('interior-detailing') }}">{{ $text('browse') }}</a>
                        <a class="button button-outline text-ink" href="{{ Link::to('diy-blog') }}">{{ $text('blog') }}</a>
                    </p>
                @else
                    @if ($services->isNotEmpty())
                        <h3 class="mt-8 text-2xl">{{ $text('services') }}</h3>
                        <ul class="mt-3">
                            @foreach ($services as $service)
                                <li class="py-2">
                                    <a class="inline-flex min-h-11 items-center font-bold text-rust underline" href="{{ $service->url() }}">{{ $service->name }}</a>
                                    @if ($service->summary)<br>{{ $service->summary }}@endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($posts->isNotEmpty())
                        <h3 class="mt-8 text-2xl">{{ $text('posts') }}</h3>
                        <ul class="mt-3">
                            @foreach ($posts as $post)
                                <li class="py-2">
                                    <a class="inline-flex min-h-11 items-center font-bold text-rust underline" href="{{ $post->url() }}">{{ $post->title }}</a><br>{{ $post->summary() }}
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endif
            @endif
        </div>
    </div>
</x-layout>
