@props(['settings', 'menu'])
@php
    use App\Support\Link;
    $current = request()->getPathInfo();
    $inServices = collect($menu)->flatMap(fn ($item) => [$item['url'], ...array_column($item['children'], 'url')])->contains($current);
@endphp
<header class="on-dark bg-ink px-4 text-white">
    <div class="container-content flex flex-wrap items-center justify-between gap-x-6 py-2 lg:flex-nowrap">
        {{-- The logo is the link home. Its picture says the name; the label adds where it goes. --}}
        <a href="/" data-brand aria-label="{{ $settings->business_name }}, home" class="flex min-h-11 min-w-0 flex-1 items-center no-underline lg:flex-none">
            <x-photo path="images/brand/logo" :alt="$settings->business_name" loading="eager" sizes="(min-width: 1024px) 108px, 88px" class="aspect-[534/322] h-[3.25rem] w-auto lg:h-16" />
        </a>

        <button type="button" class="hidden min-h-11 shrink-0 items-center rounded-full border-2 border-white px-5 font-bold js:inline-flex lg:js:hidden" aria-expanded="false" aria-controls="main-menu" data-menu-toggle>
            Menu
        </button>

        <nav aria-label="Main" class="site-nav w-full lg:w-auto" data-site-nav>
            <ul id="main-menu" class="nav-list flex flex-col pb-3 lg:flex-row lg:items-center lg:gap-1 lg:pb-0">
                <li>
                    <a class="nav-link" href="/" @if ($current === '/') aria-current="page" @endif>Home</a>
                </li>
                <li class="relative">
                    <details data-dropdown>
                        <summary class="nav-link @if ($inServices) underline decoration-2 underline-offset-[0.3em] @endif">Services</summary>
                        <ul class="mb-2 ml-3 border-l-2 border-rust-light pl-3 lg:absolute lg:left-1/2 lg:z-20 lg:-translate-x-1/2 lg:mt-2 lg:ml-0 lg:grid lg:w-[34rem] lg:grid-cols-2 lg:gap-x-4 lg:rounded-lg lg:border-0 lg:bg-ink lg:p-4 lg:shadow-2xl">
                            @foreach ($menu as $item)
                                <li>
                                    <a class="nav-link font-bold" href="{{ $item['url'] }}" @if ($current === $item['url']) aria-current="page" @endif>{{ $item['name'] }}</a>
                                    @if ($item['children'])
                                        <ul class="ml-3">
                                            @foreach ($item['children'] as $child)
                                                <li>
                                                    <a class="nav-link" href="{{ $child['url'] }}" @if ($current === $child['url']) aria-current="page" @endif>{{ $child['name'] }}</a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </details>
                </li>
                @foreach (['diy-blog' => 'DIY Blogs', 'about' => 'About', 'contact' => 'Contact'] as $slug => $label)
                    <li>
                        <a class="nav-link" href="{{ Link::to($slug) }}" @if ($current === Link::to($slug)) aria-current="page" @endif>{{ $label }}</a>
                    </li>
                @endforeach
                <li class="mt-2 lg:mt-0 lg:ml-3">
                    <a class="button button-primary" href="{{ Link::to('book-now') }}">Book Now</a>
                </li>
            </ul>
        </nav>
    </div>
</header>
