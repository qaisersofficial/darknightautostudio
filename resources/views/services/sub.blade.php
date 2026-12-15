{{-- Single services: the dark layout of the WordPress sub-service pages. --}}
<x-layout :title="$service->seo_title ?? $service->name.' in Winnipeg | Dark Knight Auto Studio'" :description="$service->description">
    <x-service.hero :service="$service" :settings="$settings" />

    <div class="on-dark bg-night px-4 py-14 text-white">
        <div class="container-content">
            <x-service.at-a-glance :service="$service" dark />
            <x-service.features :service="$service" dark />
            <x-service.gallery :service="$service" />
            <x-service.faqs :service="$service" />
        </div>
    </div>

    <x-service.closing :service="$service" :settings="$settings" />
    <x-service.related :related="$related" />
</x-layout>
