<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\InstagramPost;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Support\Link;
use App\Support\PageCache;
use App\Support\Photo;
use App\Support\Seo;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

/** The files search engines ask for: robots.txt and sitemap.xml. */
class SeoController extends Controller
{
    /** The near-black of the header and of the icons. */
    public const THEME_COLOR = '#0d141a';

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

    /**
     * The web app manifest: the name, colours and icons used when the site is added
     * to a home screen. Colours are the site's near-black (`ink`); the name never
     * asks the database, so this answers even while it is paused.
     */
    public function manifest(): Response
    {
        $icon = fn (string $file, int $size, string $purpose = 'any'): array => [
            'src' => '/'.$file, 'sizes' => $size.'x'.$size, 'type' => 'image/png', 'purpose' => $purpose,
        ];

        $data = [
            'name' => 'Dark Knight Auto Studio',
            'short_name' => 'Dark Knight',
            'description' => 'Car detailing in Winnipeg, Manitoba.',
            'lang' => 'en-CA',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'browser',
            'theme_color' => self::THEME_COLOR,
            'background_color' => self::THEME_COLOR,
            'icons' => [
                $icon('android-chrome-192x192.png', 192),
                $icon('android-chrome-512x512.png', 512),
                $icon('maskable-512x512.png', 512, 'maskable'),
            ],
        ];

        return response(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)."\n", 200, [
            'Content-Type' => 'application/manifest+json; charset=UTF-8',
            'Cache-Control' => 'public, max-age=86400',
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
        // Pictures of the studio's work, with the pages they appear on. Decorative
        // pictures (the home page's background) are left out.
        $workImages = InstagramPost::query()->published()->get()
            ->filter(fn (InstagramPost $post): bool => filled($post->alt_text) && Photo::find($post->image_path) !== null)
            ->map(fn (InstagramPost $post): string => (string) Photo::url($post->image_path))
            ->values()->all();

        $urls = [['loc' => '/', 'lastmod' => $pageDates['home'] ?? null, 'images' => $workImages]];

        foreach (self::PAGES as $slug => $pageSlug) {
            $urls[] = ['loc' => Link::to($slug), 'lastmod' => $pageDates[$pageSlug] ?? null];
        }

        foreach (Service::query()->orderBy('sort_order')->orderBy('name')->get(['slug', 'updated_at', 'photo_path', 'photo_alt']) as $service) {
            $image = filled($service->photo_alt) ? Photo::url($service->photo_path) : null;
            $urls[] = ['loc' => $service->url(), 'lastmod' => $service->updated_at, 'images' => $image === null ? [] : [$image]];
        }

        $posts = Post::query()->published()->get(['slug', 'category_id', 'updated_at']);

        foreach ($posts as $post) {
            $urls[] = ['loc' => $post->url(), 'lastmod' => $post->updated_at];
        }

        $categories = Category::query()->whereIn('id', $posts->pluck('category_id')->filter()->unique())->orderBy('name')->get();

        foreach ($categories as $category) {
            $urls[] = ['loc' => $category->url(), 'lastmod' => $posts->where('category_id', $category->id)->max('updated_at')];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n";

        foreach ($urls as $url) {
            $xml .= '  <url><loc>'.htmlspecialchars(Seo::absolute($url['loc']), ENT_XML1 | ENT_QUOTES).'</loc>';

            if ($url['lastmod'] instanceof Carbon) {
                $xml .= '<lastmod>'.$url['lastmod']->toDateString().'</lastmod>';
            }

            foreach ($url['images'] ?? [] as $image) {
                $xml .= '<image:image><image:loc>'.htmlspecialchars($image, ENT_XML1 | ENT_QUOTES).'</image:loc></image:image>';
            }

            $xml .= "</url>\n";
        }

        return $xml.'</urlset>'."\n";
    }
}
