@props(['page'])
@if ($page->block('cta.heading') !== '')
    <section class="on-dark bg-brown px-4 py-16 text-white" aria-labelledby="cta-heading">
        <div class="container-content">
            <h2 id="cta-heading" class="text-3xl sm:text-4xl">{{ $page->block('cta.heading') }}</h2>
            <p class="mt-4 max-w-2xl">{{ $page->block('cta.text') }}</p>
            <p class="mt-8">
                <a class="button button-primary" href="{{ App\Support\Link::to('book-now') }}">{{ $page->block('cta.button') }}</a>
            </p>
        </div>
    </section>
@endif
