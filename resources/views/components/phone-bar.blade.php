@props(['settings'])
{{-- Phones only: the three ways to get in touch, always within reach.
     Each focus ring is drawn inside its button, against that button's own colour. --}}
<nav aria-label="Quick contact" class="on-dark fixed inset-x-0 bottom-0 z-30 grid auto-cols-fr grid-flow-col border-t border-white/20 bg-ink text-center font-bold md:hidden">
    <a class="flex min-h-16 focus-visible:-outline-offset-[6px] items-center justify-center px-2 text-white" href="tel:{{ $settings->phoneDigits() }}">Call</a>
    @if ($settings->whatsappUrl())
        <a class="flex min-h-16 focus-visible:-outline-offset-[6px] items-center justify-center bg-whatsapp px-2 text-ink [--focus-ring:var(--color-ink)]" href="{{ $settings->whatsappUrl() }}">WhatsApp</a>
    @endif
    <a class="flex min-h-16 focus-visible:-outline-offset-[6px] items-center justify-center bg-rust px-2 text-white" href="{{ App\Support\Link::to('book-now') }}">Book</a>
</nav>
