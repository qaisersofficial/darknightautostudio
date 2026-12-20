<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Contracts\View\View;

/**
 * The 12 service pages, at the top level as on WordPress. Blog posts share
 * that level, and are looked up after services.
 */
class ServiceController extends Controller
{
    public function __invoke(string $slug): View
    {
        // Checked against the cached menu and the cached list of posts first,
        // so a mistyped address doesn't wake the database.
        if (! Service::existsAt($slug)) {
            abort_unless(Post::existsAt($slug), 404);

            return app(BlogController::class)->show($slug);
        }

        $service = Service::query()->where('slug', $slug)->with(['parent', 'children'])->firstOrFail();

        return view($service->template === 'main' ? 'services.main' : 'services.sub', [
            'service' => $service,
            'related' => $service->related(),
            'posts' => Post::query()->published()->limit(2)->get(),
            'blogPage' => Page::cached('diy-blog'),
            'settings' => Setting::current(),
        ]);
    }
}
