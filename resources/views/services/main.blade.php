{{-- Interior, Exterior and Headlight Polish: light page, with sub-services. --}}
@php
    $schema = App\Support\Seo::serviceSchemas($service, $settings);
    $image = App\Support\Photo::url($service->photo_path);
@endphp
<x-layout :title="$service->seo_title ?? $service->name.' in Winnipeg | Dark Knight Auto Studio'" :description="$service->description" :schema="$schema" :image="$image" :imageAlt="$service->photo_alt">
    <x-service.hero :service="$service" :settings="$settings" />

    <div class="px-4 py-14">
        <div class="container-content">
            <x-service.at-a-glance :service="$service" />
            <x-service.features :service="$service" />

            @if ($service->children->isNotEmpty())
                <section class="mt-14" aria-labelledby="children-heading">
                    <h2 id="children-heading" class="text-3xl sm:text-4xl">{{ $service->block('children.heading') ?: $service->name.' Services' }}</h2>
                    @if ($service->block('children.text') !== '')
                        <p class="mt-4 max-w-2xl">{{ $service->block('children.text') }}</p>
                    @endif
                    <x-service-cards :services="$service->children" />
                </section>
            @endif

            <x-service.gallery :service="$service" />
            <x-service.faqs :service="$service" />
        </div>
    </div>

    <x-service.closing :service="$service" :settings="$settings" />
    <x-service.related :related="$related" />
    <x-service.blog :posts="$posts" :page="$blogPage" />
</x-layout>
