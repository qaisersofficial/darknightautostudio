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

/**
 * A detailing service. Main services can have sub-services.
 *
 * @property int $id
 * @property string $slug
 * @property int|null $parent_id
 * @property string $name
 * @property string|null $summary
 * @property bool $on_home
 * @property int $sort_order
 * @property-read Collection<int, Service> $children
 */
class Service extends Model
{
    use ClearsPageCache;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['on_home' => 'boolean'];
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
