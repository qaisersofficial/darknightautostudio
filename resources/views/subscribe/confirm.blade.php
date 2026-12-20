@php($p = fn (string $key) => $page->text('confirm.'.$key, ['email' => $subscriber->email]))
<x-layout :title="$page->block('confirm.seo_title')" :description="$page->block('confirm.description')" :noindex="true">
    <div class="px-4 py-12 sm:py-16">
        <div class="container-content"><div class="max-w-3xl">
            @if ($done)
                <h1 class="text-[1.9rem] sm:text-5xl">{{ $p('done_heading') }}</h1>
                <p class="mt-5 text-lg">{{ $p('done_text') }}</p>
            @elseif ($subscriber->status === 'confirmed')
                <h1 class="text-[1.9rem] sm:text-5xl">{{ $p('done_heading') }}</h1>
                <p class="mt-5 text-lg">{{ $p('already_text') }}</p>
            @elseif ($subscriber->status === 'unsubscribed')
                <h1 class="text-[1.9rem] sm:text-5xl">{{ $page->block('invalid.heading') }}</h1>
                <p class="mt-5 text-lg">{{ $p('gone_text') }}</p>
                <p class="mt-6"><a class="button button-primary" href="{{ App\Support\Link::to('subscribe') }}">{{ $p('again') }}</a></p>
            @else
                <h1 class="text-[1.9rem] sm:text-5xl">{{ $p('heading') }}</h1>
                <p class="mt-5 text-lg">{{ $p('text') }}</p>
                {{-- Opening this page changes nothing: mail scanners open links. Only the button does. --}}
                <form class="mt-8" method="post" action="{{ $subscriber->confirmPath() }}" data-booking-form>
                    <button type="submit" class="button button-primary" data-sending="{{ $page->block('form.sending') }}">{{ $p('button') }}</button>
                </form>
            @endif
        </div></div>
    </div>
</x-layout>
