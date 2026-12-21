@php
    use App\Support\Link;
    $title = $category ? $page->text('category.heading', ['name' => $category->name]) : $page->heading;
    $trail = [['name' => 'Home', 'url' => '/'], ['name' => $page->heading, 'url' => Link::to('diy-blog')]];
    if ($category) {
        $trail[] = ['name' => $category->name, 'url' => $category->url()];
    }
@endphp
<x-layout :title="$category ? $title.' | '.$settings->business_name : $page->seo_title"
    :description="$category ? ($category->description ?: $page->text('category.lead', ['name' => $category->name])) : $page->description" :offer="true"
    :schema="[App\Support\Seo::breadcrumbs($trail)]">
    <div class="px-4 py-12 sm:py-16">
        <div class="container-content">
            <h1 class="max-w-3xl text-[1.9rem] sm:text-5xl">{{ $title }}</h1>
            <p class="mt-5 max-w-2xl text-lg">{{ $category ? ($category->description ?: $page->text('category.lead', ['name' => $category->name])) : $page->lead }}</p>

            @if ($categories->isNotEmpty())
                <nav class="mt-8" aria-label="{{ $page->block('list.categories') }}">
                    <ul class="flex flex-wrap gap-3">
                        <li><a class="button button-outline text-ink" href="{{ Link::to('diy-blog') }}" @if (! $category) aria-current="page" @endif>{{ $page->block('list.all') }}</a></li>
                        @foreach ($categories as $item)
                            <li><a class="button button-outline text-ink" href="{{ $item->url() }}" @if ($category?->is($item)) aria-current="page" @endif>{{ $item->name }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif

            <h2 class="mt-12 text-3xl">{{ $page->block('list.heading') }}</h2>

            @if ($posts->isEmpty())
                <p class="mt-4">{{ $page->block('list.empty') }}</p>
            @else
                <ul class="mt-6 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($posts as $post)
                        <x-post-card :post="$post" :page="$page" />
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <x-call-to-action :page="$page" />
</x-layout>
