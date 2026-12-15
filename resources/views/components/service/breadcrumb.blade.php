@props(['service'])
<nav aria-label="Breadcrumb">
    <ol class="flex flex-wrap items-center gap-x-2 text-sm">
        <li><a class="inline-flex min-h-11 min-w-11 items-center justify-center underline underline-offset-4" href="/">Home</a></li>
        @if ($service->parent)
            <li class="flex items-center gap-x-2"><span aria-hidden="true">/</span><a class="inline-flex min-h-11 min-w-11 items-center justify-center underline underline-offset-4" href="{{ $service->parent->url() }}">{{ $service->parent->name }}</a></li>
        @endif
        <li class="flex items-center gap-x-2"><span aria-hidden="true">/</span><span aria-current="page">{{ $service->name }}</span></li>
    </ol>
</nav>
