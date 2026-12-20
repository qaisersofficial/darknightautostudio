<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Searches the services and articles. The words go to PostgreSQL as a plain
 * pattern, with % and _ made literal. Results are never cached.
 */
class SearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $page = Page::query()->where('slug', 'search')->firstOrFail();
        $query = $request->query('q');
        $query = is_string($query) ? trim(mb_substr($query, 0, 100)) : '';
        $state = 'empty';
        $services = $posts = collect();

        if ($query !== '') {
            $key = 'search:'.sha1((string) $request->ip());

            if (mb_strlen($query) < 2) {
                $state = 'short';
            } elseif (RateLimiter::tooManyAttempts($key, 30)) {
                $state = 'busy';
            } else {
                RateLimiter::hit($key, 60);
                $state = 'results';
                $pattern = '%'.addcslashes($query, '%_\\').'%';

                $services = Service::query()
                    ->where(fn ($q) => $q->where('name', 'ilike', $pattern)->orWhere('summary', 'ilike', $pattern)
                        ->orWhere('intro', 'ilike', $pattern)->orWhere('heading', 'ilike', $pattern))
                    ->ordered()->limit(12)->get();
                $posts = Post::query()->published()
                    ->where(fn ($q) => $q->where('title', 'ilike', $pattern)->orWhere('excerpt', 'ilike', $pattern)
                        ->orWhere('body', 'ilike', $pattern))
                    ->limit(20)->get();
            }
        }

        return view('search', compact('page', 'query', 'state', 'services', 'posts'));
    }
}
