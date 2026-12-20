@props(['post', 'page'])
<li>
    <article class="flex h-full flex-col rounded-image border border-ink/20 bg-white p-6">
        @if ($post->category)
            <p class="eyebrow">{{ $post->category->name }}</p>
        @endif
        <h3 class="mt-2 text-2xl"><a class="text-ink underline decoration-rust decoration-2 underline-offset-4 hover:text-rust" href="{{ $post->url() }}">{{ $post->title }}</a></h3>
        <p class="mt-3 grow">{{ $post->summary() }}</p>
        <p class="mt-4 text-grey-dark">
            <span class="sr-only">{{ $page->block('list.published') }}:</span>
            <time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->timezone(App\Http\Controllers\BookingController::TIME_ZONE)->format('F j, Y') }}</time>
        </p>
    </article>
</li>
