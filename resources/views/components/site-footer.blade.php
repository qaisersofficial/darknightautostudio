@props(['settings'])
@php use App\Support\Link; @endphp
<footer class="on-dark bg-brown px-4 pt-12 text-white">
    <div class="container-content grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <p data-brand class="font-display text-2xl font-bold">{{ $settings->business_name }}</p>
            <address class="mt-3 not-italic">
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

    <div class="container-content mt-10 border-t border-white/30 py-6 text-sm">
        <p>&copy; {{ date('Y') }} {{ $settings->business_name }}. All rights reserved.</p>
    </div>
</footer>
