@props(['service', 'dark' => false])
{{-- How long and how much: the first two questions people ask. --}}
<section aria-labelledby="glance-heading" @class([
    'rounded-image border p-6 sm:p-8',
    'border-white/15 bg-card' => $dark,
    'border-black/10 bg-white shadow-sm' => ! $dark,
])>
    <h2 id="glance-heading" class="text-2xl sm:text-3xl">At a glance</h2>
    <dl class="mt-5 grid gap-5 sm:grid-cols-2">
        <div>
            <dt class="font-bold">Time needed</dt>
            <dd class="mt-1">{{ $service->duration ?? 'It depends on your vehicle. Ask us for an estimate.' }}</dd>
        </div>
        <div>
            <dt class="font-bold">Price</dt>
            <dd class="mt-1">{{ $service->price ?? 'Free quote. Tell us about your vehicle and we’ll give you a price.' }}</dd>
        </div>
        @if (! empty($service->included))
            <div class="sm:col-span-2">
                <dt class="font-bold">What’s included</dt>
                <dd class="mt-1">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach ($service->included as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </dd>
            </div>
        @endif
    </dl>
</section>
