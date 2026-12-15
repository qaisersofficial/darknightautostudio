@props(['related'])
@if ($related->isNotEmpty())
    <section class="px-4 py-16" aria-labelledby="related-heading">
        <div class="container-content">
            <h2 id="related-heading" class="text-3xl sm:text-4xl">Related Services</h2>
            <x-service-cards :services="$related" />
        </div>
    </section>
@endif
