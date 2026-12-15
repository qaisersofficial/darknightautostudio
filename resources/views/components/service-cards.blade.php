@props(['services'])
<ul class="mt-8 grid gap-6 md:grid-cols-3">
    @foreach ($services as $service)
        <li class="flex flex-col rounded-image border border-black/10 bg-white p-6 shadow-sm">
            <h3 class="text-2xl">
                <a class="inline-flex min-h-11 items-center text-ink underline decoration-rust decoration-2 underline-offset-4 hover:text-rust" href="{{ $service->url() }}">{{ $service->name }}</a>
            </h3>
            <p class="mt-3">{{ $service->summary }}</p>
        </li>
    @endforeach
</ul>
