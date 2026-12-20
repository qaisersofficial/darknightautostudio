@php
    use App\Support\Seo;
@endphp
<x-layout :title="$page->seo_title" :description="$page->description"
    :schema="[Seo::business($settings, $page->description), Seo::breadcrumbs([['name' => 'Home', 'url' => '/'], ['name' => $page->heading, 'url' => App\Support\Link::to('contact')]])]">
    <div class="px-4 py-12 sm:py-16">
        <div class="container-content">
            <h1 class="max-w-3xl text-[1.9rem] sm:text-5xl">{{ $page->heading }}</h1>
            <p class="mt-5 max-w-2xl text-lg">{{ $page->lead }}</p>

            <div class="mt-10 grid gap-10 md:grid-cols-2">
                <section aria-labelledby="contact-heading">
                    <h2 id="contact-heading" class="text-3xl">{{ $page->block('contact.heading') }}</h2>
                    <ul class="mt-4 text-lg">
                        <li><a class="inline-flex min-h-11 items-center text-rust underline" href="tel:{{ $settings->phoneDigits() }}">Call or text {{ $settings->phone }}</a></li>
                        @if ($settings->whatsappUrl())
                            <li><a class="inline-flex min-h-11 items-center text-rust underline" href="{{ $settings->whatsappUrl() }}">Message us on WhatsApp</a></li>
                        @endif
                        <li>
                            <!--email_off-->
                            <a class="inline-flex min-h-11 items-center break-all text-rust underline" href="mailto:{{ $settings->email }}">{{ $settings->email }}</a>
                            <!--/email_off-->
                        </li>
                    </ul>

                    @if ($settings->socialLinks())
                        <h2 class="mt-10 text-2xl">{{ $page->block('social.heading') }}</h2>
                        <ul class="mt-3 text-lg">
                            @foreach ($settings->socialLinks() as $network => $url)
                                <li><a class="inline-flex min-h-11 items-center text-rust underline" href="{{ $url }}">{{ $network }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section aria-labelledby="location-heading">
                    <h2 id="location-heading" class="text-3xl">{{ $page->block('location.heading') }}</h2>
                    <p class="mt-4">{{ $page->block('location.text') }}</p>
                    <address class="mt-4 text-lg not-italic">
                        {{ $settings->street }}<br>
                        {{ $settings->city }}, {{ $settings->province }} {{ $settings->postal_code }}
                    </address>
                    @if ($settings->map_url)
                        <p class="mt-3">
                            <a class="inline-flex min-h-11 items-center text-rust underline" href="{{ $settings->map_url }}">{{ $page->block('location.link') }}</a>
                        </p>
                    @endif

                    @if ($page->block('map.show') !== '')
                        {{-- Google's map loads only when asked for: it needs the address, and Google sets cookies. --}}
                        <div class="mt-3" data-embed data-height="360"
                            data-src="https://www.google.com/maps?q={{ rawurlencode($settings->street.', '.$settings->city.', '.$settings->province.' '.$settings->postal_code) }}&amp;output=embed"
                            data-title="{{ $page->block('map.title') }}">
                            <button type="button" class="button button-outline hidden js:inline-flex text-ink" data-embed-button>{{ $page->block('map.show') }}</button>
                            <p class="mt-3 text-grey-dark">{{ $page->block('map.note') }}</p>
                        </div>
                    @endif

                    @if ($settings->hours)
                        <h2 class="mt-10 text-2xl">{{ $page->block('hours.heading') }}</h2>
                        <p class="mt-3">{{ $settings->hours }}</p>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-layout>
