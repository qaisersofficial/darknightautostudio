@props(['settings', 'subscribe'])
@php use App\Support\Link; @endphp
<footer class="on-dark bg-brown px-4 pt-12 text-white">
    <div class="container-content grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            {{-- A second copy of the logo, so it is decoration for screen readers; the name follows in text. --}}
            <div data-brand>
                <x-photo path="images/brand/logo" alt="" sizes="180px" class="aspect-[534/322] h-28 w-auto" />
            </div>
            <p class="mt-3 font-display text-2xl font-bold">{{ $settings->business_name }}</p>
            <address class="mt-2 not-italic">
                {{ $settings->street }}<br>
                {{ $settings->city }}, {{ $settings->province }} {{ $settings->postal_code }}
            </address>
        </div>

        <div>
            <h2 class="text-xl">Contact</h2>
            <ul class="mt-2">
                <li><a class="inline-flex min-h-11 items-center underline" href="tel:{{ $settings->phoneDigits() }}">Call {{ $settings->phone }}</a></li>
                @if ($settings->whatsappUrl())
                    <li><a class="inline-flex min-h-11 items-center underline" href="{{ $settings->whatsappUrl() }}">Message us on WhatsApp</a></li>
                @endif
                <li>
                    {{-- Stops Cloudflare hiding the address from visitors without JavaScript. --}}
                    <!--email_off-->
                    <a class="inline-flex min-h-11 items-center break-all underline" href="mailto:{{ $settings->email }}">{{ $settings->email }}</a>
                    <!--/email_off-->
                </li>
            </ul>
        </div>

        <div>
            <h2 class="text-xl">Explore</h2>
            <ul class="mt-2">
                @foreach (['book-now' => 'Book Now', 'about' => 'About', 'diy-blog' => 'DIY Blogs', 'contact' => 'Contact', 'privacy-policy' => 'Privacy Policy', 'accessibility' => 'Accessibility'] as $slug => $label)
                    <li><a class="inline-flex min-h-11 items-center underline" href="{{ Link::to($slug) }}">{{ $label }}</a></li>
                @endforeach
            </ul>
        </div>

        @if ($settings->socialLinks())
            <div>
                <h2 class="text-xl">Follow Us</h2>
                <ul class="mt-2">
                    @foreach ($settings->socialLinks() as $network => $url)
                        <li><a class="inline-flex min-h-11 items-center underline" href="{{ $url }}">{{ $network }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <div class="container-content mt-10 grid gap-10 border-t border-white/30 pt-8 md:grid-cols-2">
        <section aria-labelledby="footer-offers-heading">
            <h2 id="footer-offers-heading" class="text-xl">{{ $subscribe->block('footer.heading') }}</h2>
            <p class="mt-2">{{ $subscribe->block('footer.text') }}</p>
            <x-subscribe-fields id="footer" source="footer" :subscribe="$subscribe" />
        </section>

        <section aria-labelledby="footer-search-heading">
            <h2 id="footer-search-heading" class="text-xl">Search This Website</h2>
            <form class="mt-2" role="search" method="get" action="{{ Link::to('search') }}">
                <label class="field-label" for="footer-search">Search words</label>
                <div class="mt-2 flex flex-wrap gap-3">
                    <input class="field-input mt-0! min-w-0 flex-1" id="footer-search" name="q" type="search" maxlength="100" autocomplete="off">
                    <button type="submit" class="button button-outline">Search</button>
                </div>
            </form>
        </section>
    </div>

    <div class="container-content mt-10 flex flex-wrap items-center gap-x-8 border-t border-white/30 py-6 text-sm">
        <p>&copy; {{ date('Y') }} {{ $settings->business_name }}. All rights reserved.</p>
        <p><a class="inline-flex min-h-11 items-center font-bold underline" href="#top">Back to top</a></p>
    </div>
</footer>
