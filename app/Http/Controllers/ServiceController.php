<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Setting;
use Illuminate\Contracts\View\View;

/**
 * The 12 service pages, at the top level as on WordPress. Blog posts will share
 * that level, so this is where they will be looked up after services.
 */
class ServiceController extends Controller
{
    public function __invoke(string $slug): View
    {
        // Checked against the cached menu first, so a mistyped address
        // doesn't wake the database.
        abort_unless(Service::existsAt($slug), 404);

        $service = Service::query()->where('slug', $slug)->with(['parent', 'children'])->firstOrFail();

        return view($service->template === 'main' ? 'services.main' : 'services.sub', [
            'service' => $service,
            'related' => $service->related(),
            'settings' => Setting::current(),
        ]);
    }
}
