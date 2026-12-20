@php
    $prefix = $page->block('errors.prefix');
    $field = fn (string $name, string $part = 'label'): string => $page->block("fields.{$name}.{$part}");
    $times = $page->choices('times', \App\Models\BookingRequest::TIMES);
    $methods = $page->choices('contact_methods', \App\Models\BookingRequest::CONTACT_METHODS);
    $chosenService = $old['service'] ?? '';
@endphp
<x-layout :title="($errors->any() ? $prefix.' ' : '').$page->seo_title" :description="$page->description"
    :schema="[App\Support\Seo::breadcrumbs([['name' => 'Home', 'url' => '/'], ['name' => $page->heading, 'url' => App\Support\Link::to('book-now')]])]">
    <div class="px-4 py-12 sm:py-16">
        <div class="container-content">
            <h1 class="max-w-3xl text-[1.9rem] sm:text-5xl">{{ $page->heading }}</h1>
            <p class="mt-5 max-w-2xl text-lg">{{ $page->lead }}</p>

            <div class="mt-10 grid gap-12 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                <section aria-labelledby="form-heading">
                    <h2 id="form-heading" class="text-3xl">{{ $page->block('form.heading') }}</h2>
                    <p class="mt-3">{{ $page->block('form.required_note') }}</p>

                    <x-form.error-summary :errors="$errors"
                        :heading="$page->block('errors.summary')"
                        :text="$page->block('errors.summary_text')"
                        :targets="[
                            'contact_method' => 'booking-contact_method-'.array_key_first($methods),
                            'preferred_time' => 'booking-preferred_time-'.array_key_first($times),
                        ]" />

                    <form class="mt-8 max-w-2xl" method="post" action="{{ App\Support\Link::to('book-now') }}" novalidate data-booking-form>
                        {{-- A trap for robots: hidden from people and screen readers, so only a robot fills it in. --}}
                        <div class="trap">
                            <label for="booking-website">Leave this empty</label>
                            <input id="booking-website" name="website" type="text" tabindex="-1" autocomplete="off">
                        </div>

                        <fieldset class="form-group">
                            <legend class="form-group-legend">{{ $page->block('form.about_you') }}</legend>

                            <x-form.input name="name" :label="$field('name')" :errors="$errors" :prefix="$prefix" :old="$old" autocomplete="name" />
                            <x-form.input name="email" type="email" :label="$field('email')" :hint="$field('email', 'hint')" :errors="$errors" :prefix="$prefix" :old="$old" autocomplete="email" spellcheck="false" />
                            <x-form.choices name="contact_method" :legend="$field('contact_method')" :options="$methods" :errors="$errors" :prefix="$prefix" :old="$old" />
                            <x-form.input name="phone" type="tel" :label="$field('phone')" :hint="$field('phone', 'hint')" :errors="$errors" :prefix="$prefix" :old="$old" autocomplete="tel" />
                        </fieldset>

                        <fieldset class="form-group">
                            <legend class="form-group-legend">{{ $page->block('form.visit') }}</legend>

                            <div @class(['field', 'field-invalid' => $errors->has('service')])>
                                <label class="field-label" for="booking-service">{{ $field('service') }}</label>
                                <x-form.error name="service" :errors="$errors" :prefix="$prefix" />
                                <select id="booking-service" name="service" class="field-input"
                                    @if ($errors->has('service')) aria-invalid="true" aria-describedby="service-error" @endif>
                                    <option value="">{{ $field('service', 'placeholder') }}</option>
                                    @foreach ($groups as $group)
                                        <optgroup label="{{ $group['name'] }}">
                                            @foreach ([$group, ...$group['children']] as $service)
                                                @php($slug = trim($service['url'], '/'))
                                                <option value="{{ $slug }}" @selected($chosenService === $slug)>{{ $service['name'] }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                    <option value="{{ $notSure }}" @selected($chosenService === $notSure)>{{ $field('service', 'not_sure') }}</option>
                                </select>
                            </div>

                            <x-form.input name="preferred_date" type="date" :label="$field('preferred_date')" :hint="$field('preferred_date', 'hint')" :errors="$errors" :prefix="$prefix" :old="$old" :min="$minDate" :max="$maxDate" class="sm:max-w-xs" />
                            <x-form.choices name="preferred_time" :legend="$field('preferred_time')" :options="$times" :errors="$errors" :prefix="$prefix" :old="$old" />
                        </fieldset>

                        <fieldset class="form-group">
                            <legend class="form-group-legend">{{ $page->block('form.vehicle') }}</legend>

                            <div class="grid gap-x-4 sm:grid-cols-3">
                                <x-form.input name="vehicle_year" :label="$field('vehicle_year')" :hint="$field('vehicle_year', 'hint')" :errors="$errors" :prefix="$prefix" :old="$old" inputmode="numeric" maxlength="4" />
                                <x-form.input name="vehicle_make" :label="$field('vehicle_make')" :hint="$field('vehicle_make', 'hint')" :errors="$errors" :prefix="$prefix" :old="$old" />
                                <x-form.input name="vehicle_model" :label="$field('vehicle_model')" :hint="$field('vehicle_model', 'hint')" :errors="$errors" :prefix="$prefix" :old="$old" />
                            </div>
                        </fieldset>

                        <x-form.input name="message" type="textarea" :label="$field('message')" :hint="$field('message', 'hint')" :errors="$errors" :prefix="$prefix" :old="$old" />

                        <div @class(['field', 'field-invalid' => $errors->has('consent')])>
                            <x-form.error name="consent" :errors="$errors" :prefix="$prefix" />
                            <label class="choice items-start" for="booking-consent">
                                <input id="booking-consent" name="consent" type="checkbox" value="1" @checked(filled($old['consent'] ?? null))
                                    @if ($errors->has('consent')) aria-invalid="true" aria-describedby="consent-error" @endif>
                                <span>{{ $field('consent') }}</span>
                            </label>
                            <p class="mt-1">
                                <a class="inline-flex min-h-11 items-center text-rust underline" href="{{ App\Support\Link::to('privacy-policy') }}">{{ $field('consent', 'link') }}</a>
                            </p>
                        </div>

                        <p class="mt-8">
                            <button type="submit" class="button button-primary" data-sending="{{ $page->block('form.sending') }}">{{ $page->block('form.submit') }}</button>
                        </p>
                    </form>
                </section>

                <section aria-labelledby="other-heading" class="self-start rounded-image bg-brown p-6 text-white on-dark">
                    <h2 id="other-heading" class="text-2xl">{{ $page->block('other.heading') }}</h2>
                    <p class="mt-3">{{ $page->block('other.text') }}</p>
                    <div class="mt-6 flex flex-col gap-3">
                        <a class="button button-outline" href="tel:{{ $settings->phoneDigits() }}">{{ $page->text('other.call', ['phone' => $settings->phone]) }}</a>
                        @if ($settings->whatsappUrl())
                            <a class="button button-whatsapp" href="{{ $settings->whatsappUrl() }}">{{ $page->block('other.whatsapp') }}</a>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-layout>
