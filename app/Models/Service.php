<?php

namespace App\Models;

use App\Models\Concerns\ClearsPageCache;
use App\Support\Link;
use App\Support\PageCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;

/**
 * A detailing service. Main services can have sub-services.
 *
 * @property int $id
 * @property string $slug
 * @property int|null $parent_id
 * @property string $template "main" (light, with sub-services) or "sub" (dark)
 * @property string $name
 * @property string|null $heading the page's one H1, naming the service and the city
 * @property string|null $tagline the hero line below the H1
 * @property string|null $seo_title
 * @property string|null $description
 * @property string|null $summary the short text on service cards
 * @property string|null $intro
 * @property string|null $duration time needed, or null if the studio hasn't said
 * @property string|null $price price text, or null for "free quote"
 * @property list<string>|null $included
 * @property list<array{title: string, text: string}>|null $features
 * @property list<array{src: string, alt: string, width?: int, height?: int}>|null $gallery
 * @property list<array{question: string, answer: string}>|null $faqs
 * @property array{quote?: string, book?: string}|null $whatsapp_messages
 * @property array<string, mixed>|null $blocks short texts for the page's sections
 * @property string|null $photo_path the page's photo, in public/ (see App\Support\Photo)
 * @property string|null $photo_alt what the photo shows
 * @property bool $on_home
 * @property int $sort_order
 * @property-read Service|null $parent
 * @property-read Collection<int, Service> $children
 */
class Service extends Model
{
    use ClearsPageCache;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'on_home' => 'boolean',
            'included' => 'array',
            'features' => 'array',
            'gallery' => 'array',
            'faqs' => 'array',
            'whatsapp_messages' => 'array',
            'blocks' => 'array',
        ];
    }

    /** A short text from the page's blocks, such as "closing.heading". */
    public function block(string $key): string
    {
        $value = Arr::get($this->blocks ?? [], $key);

        return is_string($value) ? $value : '';
    }

    /** The WhatsApp message for "quote" or "book", if one is set. */
    public function whatsappMessage(string $purpose): ?string
    {
        $message = $this->whatsapp_messages[$purpose] ?? null;

        return filled($message) ? $message : null;
    }

    /** The booking form, with this service chosen. */
    public function bookingUrl(): string
    {
        return Link::to('book-now').'?service='.rawurlencode($this->slug);
    }

    /**
     * Other services to suggest: the main service this one belongs to, then
     * those beside it in the menu.
     *
     * @return Collection<int, Service>
     */
    public function related(int $limit = 3): Collection
    {
        $siblings = self::query()
            ->where('id', '!=', $this->id)
            ->where('parent_id', $this->parent_id)
            ->ordered()
            ->limit($limit)
            ->get();

        return $this->parent === null
            ? $siblings
            : (new Collection([$this->parent]))->merge($siblings)->take($limit)->values();
    }

    /** @return BelongsTo<Service, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<Service, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    /** @param  Builder<Service>  $query */
    protected function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    public function url(): string
    {
        return Link::to($this->slug);
    }

    /**
     * Whether a service lives at this address, answered from the cached menu so
     * that unknown addresses never wake the database.
     */
    public static function existsAt(string $slug): bool
    {
        $link = Link::to($slug);

        foreach (self::menu() as $item) {
            if ($item['url'] === $link || in_array($link, array_column($item['children'], 'url'), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The services menu: main services with their sub-services, as plain arrays.
     * Cached, so that pages such as "not found" don't wake the database.
     *
     * @return list<array{name: string, url: string, children: list<array{name: string, url: string}>}>
     */
    public static function menu(): array
    {
        return PageCache::store()->rememberForever('menu:services', function (): array {
            $item = fn (Service $service): array => ['name' => $service->name, 'url' => $service->url()];

            return self::query()->whereNull('parent_id')->ordered()->with('children')->get()
                ->map(fn (Service $service): array => $item($service) + [
                    'children' => $service->children->map($item)->values()->all(),
                ])
                ->values()
                ->all();
        });
    }
}
