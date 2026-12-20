<?php

namespace App\Http\Controllers;

use App\Models\InstagramPost;
use App\Models\Page;
use App\Models\Review;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            'page' => Page::query()->where('slug', 'home')->firstOrFail(),
            'settings' => Setting::current(),
            'services' => Service::query()->where('on_home', true)->ordered()->get(),
            'reviews' => Review::query()->published()->get(),
            'instagram' => InstagramPost::query()->published()->get(),
        ]);
    }
}
