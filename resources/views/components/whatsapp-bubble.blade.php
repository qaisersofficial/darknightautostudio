@props(['settings'])
{{-- Larger screens only: a WhatsApp link that stays in the corner. Phones have the bar instead.
     Its focus ring sits between two white ones, to show over light and dark sections alike. --}}
@if ($settings->whatsappUrl())
    <aside aria-label="WhatsApp">
    <a class="fixed bottom-6 right-6 z-30 hidden min-h-14 items-center gap-2 rounded-full bg-whatsapp px-5 font-bold text-ink shadow-xl [--focus-ring:var(--color-ink)] focus-visible:shadow-[0_0_0_9px_#fff] md:flex" href="{{ $settings->whatsappUrl() }}">
        Chat with us on WhatsApp
    </a>
    </aside>
@endif
