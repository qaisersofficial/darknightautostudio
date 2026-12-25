{{-- The site's icons and colour. Shared by the public pages and the staff area, which
     passes $skipMain because Filament adds the main icon itself. Files are in public/;
     scripts/make-brand.mjs makes them. --}}
@unless ($skipMain ?? false)
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png">
@endunless
<link rel="icon" type="image/png" sizes="16x16" href="/favicon-16.png">
<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<meta name="theme-color" content="{{ App\Http\Controllers\SeoController::THEME_COLOR }}">
