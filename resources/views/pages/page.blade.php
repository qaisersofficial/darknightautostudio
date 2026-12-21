<x-layout :title="$page->seo_title" :description="$page->description"
    :schema="[App\Support\Seo::breadcrumbs([['name' => 'Home', 'url' => '/'], ['name' => $page->heading, 'url' => App\Support\Link::to($page->slug)]])]">
    <div class="px-4 py-12 sm:py-16">
        <div class="container-content">
            <h1 class="max-w-3xl text-[1.9rem] sm:text-5xl">{{ $page->heading }}</h1>
            @if ($page->lead)
                <p class="mt-5 max-w-2xl text-lg">{{ $page->lead }}</p>
            @endif
            @if ($page->body)
                <div class="prose mt-4">
                    {!! $page->bodyHtml() !!}
                </div>
            @endif
        </div>
    </div>

    @if ($services->isNotEmpty())
        <section class="px-4 pb-16" aria-labelledby="services-heading">
            <div class="container-content">
                <h2 id="services-heading" class="text-3xl sm:text-4xl">{{ $page->block('services.heading') }}</h2>
                <p class="mt-4 max-w-2xl">{{ $page->block('services.text') }}</p>
                <x-service-cards :services="$services" />
            </div>
        </section>
    @endif

    <x-call-to-action :page="$page" />
</x-layout>
