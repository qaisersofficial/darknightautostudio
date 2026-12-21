@php
    $prefix = $page->block('errors.prefix');
    $link = App\Support\Link::to('privacy-policy');
@endphp
<x-layout :title="($errors->any() ? $prefix.' ' : '').$page->seo_title" :description="$page->description">
    <div class="px-4 py-12 sm:py-16">
        <div class="container-content"><div class="max-w-3xl">
            <h1 class="text-[1.9rem] sm:text-5xl">{{ $page->heading }}</h1>

            @if ($sent)
                <div class="notice mt-8" tabindex="-1" autofocus data-notice>
                    <h2 class="text-2xl">{{ $page->block('sent.heading') }}</h2>
                    <p class="mt-2">{{ $page->block('sent.text') }}</p>
                </div>
            @else
                <p class="mt-5 text-lg">{{ $page->lead }}</p>

                <section aria-labelledby="form-heading" class="mt-8">
                    <h2 id="form-heading" class="text-3xl">{{ $page->block('form.heading') }}</h2>
                    <p class="mt-3">{{ $page->block('form.required_note') }}</p>

                    <x-form.error-summary :errors="$errors" form="subscribe"
                        :heading="$page->block('errors.summary')" :text="$page->block('errors.summary_text')" />

                    <form class="mt-6 max-w-2xl" method="post" action="{{ App\Support\Link::to('subscribe') }}" novalidate data-booking-form>
                        <div class="trap">
                            <label for="subscribe-website">Leave this empty</label>
                            <input id="subscribe-website" name="website" type="text" tabindex="-1" autocomplete="off">
                        </div>
                        <input type="hidden" name="source" value="{{ $old['source'] ?? 'page' }}">

                        <x-form.input form="subscribe" name="email" type="email" :label="$page->block('form.email')" :hint="$page->block('form.email_hint')" :errors="$errors" :prefix="$prefix" :old="$old" autocomplete="email" spellcheck="false" />

                        <div @class(['field', 'field-invalid' => $errors->has('consent')])>
                            <x-form.error name="consent" :errors="$errors" :prefix="$prefix" />
                            <label class="choice items-start" for="subscribe-consent">
                                <input id="subscribe-consent" name="consent" type="checkbox" value="1" @checked(filled($old['consent'] ?? null))
                                    @if ($errors->has('consent')) aria-invalid="true" aria-describedby="consent-error" @endif>
                                <span>{{ $page->block('form.consent') }}</span>
                            </label>
                            <p class="mt-1"><a class="inline-flex min-h-11 items-center text-rust underline" href="{{ $link }}">{{ $page->block('form.consent_link') }}</a></p>
                        </div>

                        <p class="mt-8">
                            <button type="submit" class="button button-primary" data-sending="{{ $page->block('form.sending') }}">{{ $page->block('form.submit') }}</button>
                        </p>
                    </form>
                </section>
            @endif
        </div></div>
    </div>
</x-layout>
