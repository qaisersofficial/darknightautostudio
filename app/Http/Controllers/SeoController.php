<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Support\Link;
use App\Support\PageCache;
use App\Support\Seo;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

/** The files search engines ask for: robots.txt and sitemap.xml. */
class SeoController extends Controller
{
    /** Fixed pages in the sitemap: address slug => the slug of its row in `pages`. */
    private const PAGES = [
        'about' => 'about',
        'contact' => 'contact',
        'diy-blog' => 'diy-blog',
        'book-now' => 'book-now',
        'subscribe' => 'subscribe',
        'accessibility' => 'accessibility',
        'privacy-policy' => 'privacy-policy',
    ];

    /**
     * Until launch day (SITE_INDEXABLE=false) this says "keep out", and only
     * that setting changes it. It never asks the database anything.
     */
    public function robots(): Response
    {
        $lines = config('site.indexable')
            ? [
                'User-agent: *',
                'Disallow: /admin',
                'Disallow: /livewire',
                'Disallow: /book-now/request/',
                'Disallow: /subscribe/confirm/',
                'Disallow: /unsubscribe/',
                '',
                'Sitemap: '.Seo::absolute('/sitemap.xml'),
            ]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    /** Every public page that may be indexed, as one cached file. */
    public function sitemap(): Response
    {
        $xml = PageCache::store()->rememberForever('sitemap.xml', fn (): string => $this->buildSitemap());

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    private function buildSitemap(): string
    {
        $pageDates = Page::query()->pluck('updated_at', 'slug');
        $urls = [['loc' => '/', 'lastmod' => $pageDates['home'] ?? null]];

        foreach (self::PAGES as $slug => $pageSlug) {
            $urls[] = ['loc' => Link::to($slug), 'lastmod' => $pageDates[$pageSlug] ?? null];
        }

        foreach (Service::query()->orderBy('sort_order')->orderBy('name')->get(['slug', 'updated_at']) as $service) {
            $urls[] = ['loc' => $service->url(), 'lastmod' => $service->updated_at];
        }

        $posts = Post::query()->published()->get(['slug', 'category_id', 'updated_at']);

        foreach ($posts as $post) {
            $urls[] = ['loc' => $post->url(), 'lastmod' => $post->updated_at];
        }

        $categories = Category::query()->whereIn('id', $posts->pluck('category_id')->filter()->unique())->orderBy('name')->get();

        foreach ($categories as $category) {
            $urls[] = ['loc' => $category->url(), 'lastmod' => $posts->where('category_id', $category->id)->max('updated_at')];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls as $url) {
            $xml .= '  <url><loc>'.htmlspecialchars(Seo::absolute($url['loc']), ENT_XML1 | ENT_QUOTES).'</loc>';

            if ($url['lastmod'] instanceof Carbon) {
                $xml .= '<lastmod>'.$url['lastmod']->toDateString().'</lastmod>';
            }

            $xml .= "</url>\n";
        }

        return $xml.'</urlset>'."\n";
    }
}
