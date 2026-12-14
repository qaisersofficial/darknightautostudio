<x-layout
    title="Car Detailing in Winnipeg | Dark Knight Auto Studio"
    description="Interior, exterior and headlight detailing in Winnipeg. Call or email Dark Knight Auto Studio to ask about your vehicle."
>
    <h1 class="text-3xl font-bold sm:text-5xl">Car detailing in Winnipeg</h1>

    <p class="mt-4 max-w-prose">Our new website is being built. To ask about your vehicle, call or email us.</p>

    <h2 class="mt-10 text-2xl font-bold">Contact us</h2>

    <ul class="mt-3">
        <li>
            <a class="inline-flex min-h-11 items-center text-rust underline" href="tel:{{ $settings->phoneDigits() }}">
                Call {{ $settings->phone }}
            </a>
        </li>
        <li>
            {{-- Stops Cloudflare hiding the address from visitors without JavaScript. --}}
            <!--email_off-->
            <a class="inline-flex min-h-11 items-center break-all text-rust underline" href="mailto:{{ $settings->email }}">
                {{ $settings->email }}
            </a>
            <!--/email_off-->
        </li>
    </ul>

    <address class="mt-3 not-italic">
        {{ $settings->street }}<br>
        {{ $settings->city }}, {{ $settings->province }} {{ $settings->postal_code }}
    </address>
</x-layout>
