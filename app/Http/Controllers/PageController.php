<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Contracts\View\View;

/** The fixed pages: About, Contact, the privacy policy and the accessibility statement. */
class PageController extends Controller
{
    public function __invoke(string $slug): View
    {
        $page = Page::query()->where('slug', $slug)->firstOrFail();

        return view($slug === 'contact' ? 'pages.contact' : 'pages.page', [
            'page' => $page,
            'settings' => Setting::current(),
            'services' => $page->block('services.heading') === ''
                ? collect()
                : Service::query()->where('on_home', true)->ordered()->get(),
        ]);
    }
}
