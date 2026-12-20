@props(['title', 'description' => null, 'noindex' => false, 'offer' => false])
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
    <link rel="alternate" type="application/rss+xml" title="{{ $settings->business_name }} DIY Blogs" href="/feed/">
    {{-- Lets the stylesheet hide things only when the script can show them again. --}}
    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-paper pb-16 font-sans text-ink antialiased md:pb-0">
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
