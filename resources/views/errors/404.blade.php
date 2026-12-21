<x-layout title="Page not found | Dark Knight Auto Studio" :canonical="false">
    <div class="px-4 py-12 sm:py-16">
        <div class="container-content">
            <h1 class="text-[1.9rem] sm:text-5xl">Page not found</h1>

            <p class="mt-5 max-w-prose text-lg">There is no page at this address. It may have moved, or the address may be mistyped.</p>

            <p class="mt-6">
                <a class="button button-primary" href="/">Go to the home page</a>
            </p>

            <form class="mt-10 max-w-2xl" role="search" method="get" action="/search/">
                <label class="field-label" for="notfound-q">Search this website</label>
                <div class="mt-2 flex flex-wrap gap-3">
                    <input class="field-input mt-0! min-w-0 flex-1" id="notfound-q" name="q" type="search" maxlength="100" autocomplete="off">
                    <button type="submit" class="button button-primary">Search</button>
                </div>
            </form>
        </div>
    </div>
</x-layout>
