@props(['title', 'description' => null])
<!DOCTYPE html>
<html lang="en-CA">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @if ($description)
        <meta name="description" content="{{ $description }}">
    @endif
    @unless (config('site.indexable'))
        <meta name="robots" content="noindex, nofollow">
    @endunless
    @vite('resources/css/app.css')
</head>
<body class="flex min-h-screen flex-col bg-paper font-sans text-ink antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:block focus:bg-brown focus:px-4 focus:py-3 focus:text-white">
        Skip to main content
    </a>

    <header class="bg-brown px-4 py-5 text-white">
        <p class="mx-auto max-w-content text-xl font-bold">Dark Knight Auto Studio</p>
    </header>

    <main id="main" tabindex="-1" class="grow px-4 py-10">
        <div class="mx-auto max-w-content">
            {{ $slot }}
        </div>
    </main>

    <footer class="bg-brown px-4 py-6 text-white">
        <p class="mx-auto max-w-content">&copy; {{ date('Y') }} Dark Knight Auto Studio</p>
    </footer>
</body>
</html>
