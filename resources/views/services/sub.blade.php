{{-- Single services: the dark layout of the WordPress sub-service pages. --}}
@php
    $schema = App\Support\Seo::serviceSchemas($service, $settings);
    $image = App\Support\Photo::url($service->photo_path);
@endphp
<x-layout :title="$service->seo_title ?? $service->name.' in Winnipeg | Dark Knight Auto Studio'" :description="$service->description" :schema="$schema" :image="$image" :imageAlt="$service->photo_alt">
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
    <x-service.blog :posts="$posts" :page="$blogPage" />
</x-layout>
