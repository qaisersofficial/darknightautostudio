<?php

namespace App\Models;

use App\Models\Concerns\ClearsPageCache;
use App\Support\Link;
use App\Support\Media;
use App\Support\PageCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use League\CommonMark\Extension\Table\TableExtension;

/**
 * A blog post ("DIY Blogs"), at the top level like a service page.
 *
 * @property int $id
 * @property string $slug
 * @property int|null $category_id
 * @property string $title the name in lists and links
 * @property string $heading the page's one H1
 * @property string $seo_title
 * @property string $description
 * @property string|null $excerpt
 * @property string|null $body Markdown, from H2 down
 * @property string|null $image an uploaded photo's path
 * @property string|null $image_url a photo hosted elsewhere
 * @property string|null $image_alt
 * @property bool $is_published
 * @property Carbon|null $published_at
 * @property-read Category|null $category
 */
class Post extends Model
{
    use ClearsPageCache;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'published_at' => 'datetime'];
    }

    /** @param  Builder<Post>  $query */
    protected function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->orderByDesc('published_at')->orderByDesc('id');
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function url(): string
    {
        return Link::to($this->slug);
    }

    /** The photo's address, or null if the post has none. */
    public function imageSrc(): ?string
    {
        if (filled($this->image)) {
            return Media::url($this->image);
        }

        return filled($this->image_url) ? $this->image_url : null;
    }

    /**
     * Smaller copies of the photo for narrow screens, when it comes from
     * Unsplash, which resizes on request. Null for any other photo.
     */
    public function imageSrcset(): ?string
    {
        $url = $this->image_url;

        if (blank($url) || parse_url($url, PHP_URL_HOST) !== 'images.unsplash.com' || ! preg_match('/([?&])w=\d+/', $url)) {
            return null;
        }

        return collect([400, 700, 1000])
            ->map(fn (int $width): string => preg_replace('/([?&])w=\d+/', '${1}w='.$width, $url).' '.$width.'w')
            ->implode(', ');
    }

    /** The text under the title in lists: the excerpt, or the search description. */
    public function summary(): string
    {
        return filled($this->excerpt) ? $this->excerpt : $this->description;
    }

    /**
     * The body as HTML, with tables. Raw HTML in the text is dropped and unsafe
     * links are blocked. A table is wrapped in a box that scrolls sideways and
     * can be reached by keyboard, so wide tables never widen the page.
     */
    public function bodyHtml(): string
    {
        if (blank($this->body)) {
            return '';
        }

        $html = Str::markdown($this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false], [new TableExtension]);

        return str_replace(
            ['<table>', '</table>'],
            ['<div class="table-scroll" role="region" aria-label="Table, scrolls sideways" tabindex="0"><table>', '</table></div>'],
            $html,
        );
    }

    /**
     * Whether a published post lives at this address, answered from a cached
     * list so that unknown addresses never wake the database.
     */
    public static function existsAt(string $slug): bool
    {
        return in_array($slug, self::publishedSlugs(), true);
    }

    /** @return list<string> */
    public static function publishedSlugs(): array
    {
        return PageCache::store()->rememberForever(
            'posts:slugs',
            fn (): array => self::query()->where('is_published', true)->pluck('slug')->all(),
        );
    }
}
