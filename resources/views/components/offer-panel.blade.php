@props(['subscribe'])
{{-- A small box in the corner of larger screens, shown once to each visitor a few seconds after
     the page loads. It never covers the page and has a close button. It needs JavaScript to
     appear: without it, the footer has the same sign-up form. --}}
<section class="on-dark fixed bottom-4 left-4 z-40 w-80 max-w-[calc(100vw-2rem)] max-h-[calc(100vh-2rem)] overflow-y-auto rounded-image bg-brown p-5 text-white shadow-2xl" hidden
    aria-labelledby="offer-heading" data-offer data-delay="{{ config('site.offer_delay_ms') }}">
    <div class="flex items-start justify-between gap-3">
        <h2 id="offer-heading" class="text-xl">{{ $subscribe->block('offer.heading') }}</h2>
        <button type="button" class="-mr-2 -mt-2 inline-flex size-11 shrink-0 items-center justify-center rounded-full text-2xl leading-none" data-offer-close aria-label="{{ $subscribe->block('offer.close') }}"><span aria-hidden="true">&times;</span></button>
    </div>
    <p class="mt-1">{{ $subscribe->block('offer.text') }}</p>
    <x-subscribe-fields id="offer" source="offer" :subscribe="$subscribe" :small="true" />
    <p class="text-sm">{{ $subscribe->block('offer.small') }}</p>
</section>
