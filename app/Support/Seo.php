<?php

namespace App\Support;

use App\Models\Post;
use App\Models\Service;
use App\Models\Setting;

/**
 * What search engines and share previews read: absolute addresses and the
 * business data (JSON-LD). Pages are cached for every visitor, so the host
 * always comes from APP_URL, never from the request.
 */
class Seo
{
    /** The share image used where a page has no photo of its own. */
    public const SHARE_IMAGE = '/images/share.png';

    /** The logo, as a path for App\Support\Photo (no ending). */
    public const LOGO = 'images/brand/logo';

    public const SHARE_IMAGE_WIDTH = 1200;

    public const SHARE_IMAGE_HEIGHT = 630;

    /** An address on this site, with the host. Addresses that already have one are kept. */
    public static function absolute(string $path): string
    {
        if (preg_match('#^https?://#i', $path) === 1) {
            return $path;
        }

        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }

    /**
     * Tags for a script block of linked data. "<", ">" and "&" are escaped, so
     * nothing in the data can end the block early.
     *
     * @param  array<string, mixed>  $data
     */
    public static function json(array $data): string
    {
        return (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    /** The studio's identifier inside the linked data, so pages can point to it. */
    public static function businessId(): string
    {
        return self::absolute('/').'#business';
    }

    /**
     * The business, from the business details in the database. Opening hours
     * are only added when the studio gives them in a form a machine can read;
     * today the field holds a sentence, so none are sent.
     *
     * @param  list<array{name: string, url: string, children: list<array{name: string, url: string}>}>  $menu
     * @return array<string, mixed>
     */
    public static function business(Setting $settings, string $description, array $menu = []): array
    {
        $data = [
            '@context' => 'https://schema.org',
            // schema.org has no type for detailing; a car wash is the nearest one.
            '@type' => 'AutoWash',
            '@id' => self::businessId(),
            'name' => $settings->business_name,
            'description' => $description,
            'url' => self::absolute('/'),
            'image' => self::absolute(self::SHARE_IMAGE),
            'logo' => self::logo($settings),
            'telephone' => $settings->phoneDigits(),
            'email' => $settings->email,
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $settings->street,
                'addressLocality' => $settings->city,
                'addressRegion' => $settings->province,
                'postalCode' => $settings->postal_code,
                'addressCountry' => 'CA',
            ],
            'areaServed' => ['@type' => 'City', 'name' => $settings->city],
        ];

        if (filled($settings->map_url)) {
            $data['hasMap'] = $settings->map_url;

            if (preg_match('/(-?\d{1,3}\.\d+),\s*(-?\d{1,3}\.\d+)/', $settings->map_url, $match) === 1) {
                $data['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float) $match[1], 'longitude' => (float) $match[2]];
            }
        }

        if ($settings->socialLinks() !== []) {
            $data['sameAs'] = array_values($settings->socialLinks());
        }

        if ($menu !== []) {
            $services = array_merge(...array_map(fn (array $item): array => [$item, ...$item['children']], $menu));

            $data['hasOfferCatalog'] = [
                '@type' => 'OfferCatalog',
                'name' => 'Detailing services',
                'itemListElement' => array_map(fn (array $item): array => [
                    '@type' => 'Offer',
                    'itemOffered' => ['@type' => 'Service', 'name' => $item['name'], 'url' => self::absolute($item['url'])],
                ], $services),
            ];
        }

        return $data;
    }

    /**
     * A trail of pages, from the home page to the current one.
     *
     * @param  list<array{name: string, url: string}>  $trail
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $trail): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $crumb, int $index): array => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb['name'],
                'item' => self::absolute($crumb['url']),
            ], $trail, array_keys($trail)),
        ];
    }

    /**
     * The logo as linked data: the largest copy, with its size.
     *
     * @return array<string, mixed>
     */
    public static function logo(Setting $settings): array
    {
        $photo = Photo::find(self::LOGO);
        $url = self::absolute($photo['src'] ?? self::LOGO.'-534.png');

        return [
            '@type' => 'ImageObject',
            'url' => $url,
            'contentUrl' => $url,
            'width' => $photo['width'] ?? 534,
            'height' => $photo['height'] ?? 322,
            'caption' => $settings->business_name.' logo',
        ];
    }

    /**
     * The organisation named as publisher or provider, without repeating the whole business.
     *
     * @return array<string, mixed>
     */
    public static function publisher(Setting $settings): array
    {
        return ['@type' => 'Organization', '@id' => self::businessId(), 'name' => $settings->business_name, 'url' => self::absolute('/'), 'logo' => self::logo($settings)];
    }

    /**
     * Linked data for a service page: the service, and where it sits in the menu.
     *
     * @return list<array<string, mixed>>
     */
    public static function serviceSchemas(Service $service, Setting $settings): array
    {
        $trail = [['name' => 'Home', 'url' => '/']];

        if ($service->parent !== null) {
            $trail[] = ['name' => $service->parent->name, 'url' => $service->parent->url()];
        }

        $trail[] = ['name' => $service->name, 'url' => $service->url()];

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => $service->name,
            'serviceType' => $service->name,
            'description' => $service->description,
            'url' => self::absolute($service->url()),
            'provider' => self::publisher($settings),
            'areaServed' => ['@type' => 'City', 'name' => $settings->city],
        ];

        $image = self::imageObject($service->photo_path, $service->photo_alt);

        if ($image !== null) {
            $data['image'] = $image;
        }

        return [$data, self::breadcrumbs($trail)];
    }

    /**
     * One of the studio's pictures as linked data, or null if the file or its
     * description is missing (a picture without a description is not described).
     *
     * @return array<string, mixed>|null
     */
    public static function imageObject(?string $path, ?string $description): ?array
    {
        $photo = Photo::find($path);

        if ($photo === null || blank($description)) {
            return null;
        }

        $url = self::absolute($photo['src']);

        return [
            '@type' => 'ImageObject',
            'url' => $url,
            'contentUrl' => $url,
            'width' => $photo['width'],
            'height' => $photo['height'],
            'description' => $description,
        ];
    }

    /**
     * Linked data for a blog post: the article, and where it sits in the blog.
     *
     * @return list<array<string, mixed>>
     */
    public static function postSchemas(Post $post, Setting $settings, string $blogName): array
    {
        $article = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $post->heading,
            'description' => $post->description,
            'mainEntityOfPage' => self::absolute($post->url()),
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => ($post->updated_at ?? $post->published_at)?->toIso8601String(),
            'author' => self::publisher($settings),
            'publisher' => self::publisher($settings),
            'image' => self::absolute($post->imageSrc() ?? self::SHARE_IMAGE),
        ];

        return [
            array_filter($article, fn (mixed $value): bool => $value !== null),
            self::breadcrumbs([
                ['name' => 'Home', 'url' => '/'],
                ['name' => $blogName, 'url' => Link::to('diy-blog')],
                ['name' => $post->title, 'url' => $post->url()],
            ]),
        ];
    }
}
