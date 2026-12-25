@props(['title', 'description' => null, 'noindex' => false, 'offer' => false, 'canonical' => true, 'image' => null, 'imageAlt' => null, 'type' => 'website', 'schema' => [], 'head' => null])
@php
    use App\Http\Middleware\SecurityHeaders;
    use App\Support\Seo;

    // The address without any ?query, so that one page has one canonical address.
    $canonicalUrl = $canonical && ! $noindex ? Seo::absolute(request()->getPathInfo()) : null;
    $shareImage = Seo::absolute($image ?: Seo::SHARE_IMAGE);
    $shareAlt = $image ? $imageAlt : $settings->business_name.': car detailing in '.$settings->city;
@endphp
<!DOCTYPE html>
<html lang="en-CA">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @if ($description)
        <meta name="description" content="{{ $description }}">
    @endif
    @if ($noindex || ! config('site.indexable'))
        <meta name="robots" content="noindex, nofollow">
    @endif
    @if ($canonicalUrl)
        <link rel="canonical" href="{{ $canonicalUrl }}">
        <meta property="og:site_name" content="{{ $settings->business_name }}">
        <meta property="og:locale" content="en_CA">
        <meta property="og:type" content="{{ $type }}">
        <meta property="og:title" content="{{ $title }}">
        @if ($description)
            <meta property="og:description" content="{{ $description }}">
        @endif
        <meta property="og:url" content="{{ $canonicalUrl }}">
        <meta property="og:image" content="{{ $shareImage }}">
        @unless ($image)
            <meta property="og:image:width" content="{{ Seo::SHARE_IMAGE_WIDTH }}">
            <meta property="og:image:height" content="{{ Seo::SHARE_IMAGE_HEIGHT }}">
        @endunless
        @if ($shareAlt)
            <meta property="og:image:alt" content="{{ $shareAlt }}">
            <meta name="twitter:image:alt" content="{{ $shareAlt }}">
        @endif
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $title }}">
        @if ($description)
            <meta name="twitter:description" content="{{ $description }}">
        @endif
        <meta name="twitter:image" content="{{ $shareImage }}">
        @foreach ($schema as $data)
            <script type="application/ld+json">{!! Seo::json($data) !!}</script>
        @endforeach
    @endif
    @include('partials.icons')
    <link rel="alternate" type="application/rss+xml" title="{{ $settings->business_name }} DIY Blogs" href="/feed/">
    {{-- Lets the stylesheet hide things only when the script can show them again. --}}
    <script>{!! SecurityHeaders::JS_FLAG_SCRIPT !!}</script>
    {{-- The two fonts every page needs start loading with the page, not after the stylesheet. --}}
    <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ Vite::asset('node_modules/@fontsource-variable/manrope/files/manrope-latin-wght-normal.woff2') }}">
    <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ Vite::asset('node_modules/@fontsource/trirong/files/trirong-latin-700-normal.woff2') }}">
    {{ $head }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body id="top" class="flex min-h-screen flex-col bg-paper pb-16 font-sans text-ink antialiased md:pb-0">
    <a href="#main" class="on-dark sr-only focus:not-sr-only focus:flex focus:min-h-11 focus:items-center focus:bg-brown focus:px-4 focus:py-3 focus:text-white">
        Skip to main content
    </a>

    <x-site-header :settings="$settings" :menu="$menu" />

    <main id="main" tabindex="-1" class="grow">
        {{ $slot }}
    </main>

    <x-site-footer :settings="$settings" :subscribe="$subscribe" />

    <x-phone-bar :settings="$settings" />
    <x-whatsapp-bubble :settings="$settings" />
    @if ($offer && $settings->offer_panel_enabled)
        <x-offer-panel :subscribe="$subscribe" />
    @endif
</body>
</html>
