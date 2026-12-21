@php
    $prefix = $page->block('feedback.errors.prefix');
    $f = fn (string $key): string => $page->block('feedback.'.$key);
@endphp
<x-layout :title="($errors->any() ? $prefix.' ' : '').$page->seo_title" :description="$page->description"
    :schema="[App\Support\Seo::breadcrumbs([['name' => 'Home', 'url' => '/'], ['name' => $page->heading, 'url' => App\Support\Link::to('accessibility')]])]">
    <div class="px-4 py-12 sm:py-16">
        <div class="container-content">
            <h1 class="max-w-3xl text-[1.9rem] sm:text-5xl">{{ $page->heading }}</h1>
            @if ($page->lead)
                <p class="mt-5 max-w-2xl text-lg">{{ $page->lead }}</p>
            @endif
            @if ($page->body)
                <div class="prose mt-4">
                    {!! $page->bodyHtml() !!}
                </div>
            @endif

            <section id="feedback" class="mt-12 max-w-2xl" aria-labelledby="feedback-heading">
                <h2 id="feedback-heading" class="text-3xl">{{ $f('heading') }}</h2>
                <p class="mt-3">{{ $f('text') }}</p>

                @if ($sent)
                    <div class="notice mt-6" tabindex="-1" autofocus data-notice>
                        <h3 class="text-2xl">{{ $f('sent_heading') }}</h3>
                        <p class="mt-2">{{ $f('sent_text') }}</p>
                    </div>
                @endif

                <x-form.error-summary :errors="$errors" form="feedback"
                    :heading="$f('errors.summary')" :text="$f('errors.summary_text')" />

                <form class="mt-6" method="post" action="{{ App\Support\Link::to('accessibility') }}" novalidate data-booking-form>
                    <div class="trap">
                        <label for="feedback-website">Leave this empty</label>
                        <input id="feedback-website" name="website" type="text" tabindex="-1" autocomplete="off">
                    </div>

                    <x-form.input form="feedback" name="name" :label="$f('name')" :errors="$errors" :prefix="$prefix" :old="$old" autocomplete="name" />
                    <x-form.input form="feedback" name="contact" :label="$f('contact')" :hint="$f('contact_hint')" :errors="$errors" :prefix="$prefix" :old="$old" autocomplete="email" />
                    <x-form.input form="feedback" name="message" type="textarea" :label="$f('message')" :hint="$f('message_hint')" :errors="$errors" :prefix="$prefix" :old="$old" />

                    <div @class(['field', 'field-invalid' => $errors->has('consent')])>
                        <x-form.error name="consent" :errors="$errors" :prefix="$prefix" />
                        <label class="choice items-start" for="feedback-consent">
                            <input id="feedback-consent" name="consent" type="checkbox" value="1" @checked(filled($old['consent'] ?? null))
                                @if ($errors->has('consent')) aria-invalid="true" aria-describedby="consent-error" @endif>
                            <span>{{ $f('consent') }}</span>
                        </label>
                    </div>

                    <p class="mt-8">
                        <button type="submit" class="button button-primary" data-sending="{{ $f('sending') }}">{{ $f('submit') }}</button>
                    </p>
                </form>
            </section>
        </div>
    </div>

    <x-call-to-action :page="$page" />
</x-layout>
