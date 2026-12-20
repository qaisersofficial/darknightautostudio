{{-- Lists every error with a link to its field, and takes focus when the page loads. --}}
@props(['errors', 'heading', 'text', 'targets' => [], 'form' => 'booking'])
@if ($errors->any())
    <div class="error-summary" tabindex="-1" autofocus data-error-summary aria-labelledby="error-summary-heading">
        <h2 id="error-summary-heading" class="text-2xl">{{ $heading }}</h2>
        @if ($errors->has('form'))
            <p class="mt-2">{{ $errors->first('form') }}</p>
        @else
            <p class="mt-2">{{ $text }}</p>
        @endif
        @if (collect($errors->keys())->diff(['form'])->isNotEmpty())
            <ul class="mt-3">
                @foreach ($errors->keys() as $key)
                    @continue($key === 'form')
                    <li><a class="inline-flex min-h-11 items-center font-bold text-rust underline" href="#{{ $targets[$key] ?? $form.'-'.$key }}">{{ $errors->first($key) }}</a></li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
