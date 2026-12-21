@props(['posts', 'page'])
@if ($posts->isNotEmpty() && $page->block('service.blog') !== '')
    <section class="px-4 pb-16" aria-labelledby="blog-heading">
        <div class="container-content">
            <h2 id="blog-heading" class="text-3xl sm:text-4xl">{{ $page->block('service.blog') }}</h2>
            <ul class="mt-6 grid gap-6 md:grid-cols-2">
                @foreach ($posts as $post)
                    <x-post-card :post="$post" :page="$page" />
                @endforeach
            </ul>
            <p class="mt-6"><a class="inline-flex min-h-11 items-center text-rust underline" href="{{ App\Support\Link::to('diy-blog') }}">{{ $page->block('list.all') }}</a></p>
        </div>
    </section>
@endif
