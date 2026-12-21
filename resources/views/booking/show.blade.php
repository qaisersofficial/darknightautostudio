@php
    $prefix = $page->block('errors.prefix');
    $methods = $page->choices('contact_methods', \App\Models\BookingRequest::CONTACT_METHODS);
    $times = $page->choices('times', \App\Models\BookingRequest::TIMES);
    $method = mb_strtolower($methods[$booking->contact_method] ?? $booking->contact_method);
    $options = $page->choices('request.change_options', ['change', 'cancel']);
@endphp
<x-layout :title="($errors->any() ? $prefix.' ' : '').$page->block('request.seo_title')" :description="$page->block('request.description')" :noindex="true">
    <div class="px-4 py-12 sm:py-16">
        <div class="container-content"><div class="max-w-3xl">
            <h1 class="text-[1.9rem] sm:text-5xl">{{ $page->text('request.heading', ['reference' => $booking->reference]) }}</h1>

            @if ($sent)
                <div class="notice mt-8" tabindex="-1" autofocus data-notice>
                    <h2 class="text-2xl">{{ $page->block('request.sent_heading') }}</h2>
                    <p class="mt-2">{{ $page->text('request.sent_text', ['method' => $method]) }}</p>
                    @if ($booking->customer_emailed_at)
                        <p class="mt-2">{{ $page->text('request.emailed_text', ['email' => $booking->email]) }}</p>
                    @endif
                </div>
            @endif

            @if ($asked)
                <div class="notice mt-8" tabindex="-1" autofocus data-notice>
                    <h2 class="text-2xl">{{ $page->block('request.asked_heading') }}</h2>
                    <p class="mt-2">{{ $page->text('request.asked_text', ['method' => $method]) }}</p>
                </div>
            @endif

            <p class="mt-6">{{ $page->block('request.private') }}</p>

            <h2 class="mt-10 text-3xl">{{ $page->block('request.details') }}</h2>
            <dl class="details mt-4">
                <div>
                    <dt>{{ $page->block('request.status') }}</dt>
                    <dd>
                        {{ $page->block('request.statuses.'.$booking->status) }}
                        @if ($booking->status === 'confirmed' && $booking->confirmed_for)
                            {{ $page->text('request.confirmed_for', ['time' => $booking->confirmed_for->timezone(App\Http\Controllers\BookingController::TIME_ZONE)->format('l, F j, Y, g:i a')]) }}
                        @endif
                    </dd>
                </div>
                @foreach ([
                    'reference' => $booking->reference,
                    'service' => $booking->service_name,
                    'day' => $booking->preferred_date->format('l, F j, Y'),
                    'time' => $times[$booking->preferred_time] ?? $booking->preferred_time,
                    'contact' => $methods[$booking->contact_method] ?? $booking->contact_method,
                    'vehicle' => $booking->vehicle(),
                    'message' => (string) $booking->message,
                ] as $key => $value)
                    @if ($value !== '')
                        <div>
                            <dt>{{ $page->block('request.labels.'.$key) }}</dt>
                            <dd class="whitespace-pre-line">{{ $value }}</dd>
                        </div>
                    @endif
                @endforeach
            </dl>

            <h2 class="mt-10 text-3xl">{{ $page->block('request.next_heading') }}</h2>
            <p class="mt-3">{{ $page->block('request.next_text') }}</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a class="button button-outline" href="tel:{{ $settings->phoneDigits() }}">{{ $page->text('other.call', ['phone' => $settings->phone]) }}</a>
                @if ($settings->whatsappUrl())
                    <a class="button button-whatsapp" href="{{ $settings->whatsappUrl() }}">{{ $page->block('other.whatsapp') }}</a>
                @endif
            </div>

            <section class="mt-12" aria-labelledby="change-heading">
                <h2 id="change-heading" class="text-3xl">{{ $page->block('request.change_heading') }}</h2>

                @if (! $booking->isOpen())
                    <p class="mt-3">{{ $page->block('request.closed_text') }}</p>
                @else
                    @if ($booking->customer_request)
                        <p class="mt-3">{{ $page->text('request.pending_text', ['action' => $page->block('request.pending_actions.'.$booking->customer_request)]) }}</p>
                    @endif
                    <p class="mt-3">{{ $page->block('request.change_text') }}</p>

                    <x-form.error-summary :errors="$errors"
                        :heading="$page->block('errors.summary')"
                        :text="$page->block('errors.summary_text')"
                        :targets="['action' => 'booking-action-'.array_key_first($options)]" />

                    <form class="mt-6" method="post" action="{{ $booking->privatePath() }}" novalidate data-booking-form>
                        <x-form.choices name="action" :legend="$page->block('request.change_legend')" :options="$options" :errors="$errors" :prefix="$prefix" :old="$old" />
                        <x-form.input name="message" type="textarea" :label="$page->block('request.change_message')" :errors="$errors" :prefix="$prefix" :old="$old" />
                        <p class="mt-6">
                            <button type="submit" class="button button-primary" data-sending="{{ $page->block('form.sending') }}">{{ $page->block('request.change_submit') }}</button>
                        </p>
                    </form>
                @endif
            </section>
        </div></div>
    </div>
</x-layout>
