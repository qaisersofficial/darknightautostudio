<?php

namespace App\Models;

use App\Models\Concerns\ClearsPageCache;
use App\Support\PageCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * The text of a fixed page such as Home, About or the privacy policy.
 *
 * @property string $slug
 * @property string $heading the page's one H1
 * @property string $seo_title
 * @property string $description
 * @property string|null $lead
 * @property string|null $body Markdown, from H2 down
 * @property array<string, mixed>|null $blocks short texts for the page's fixed sections
 */
class Page extends Model
{
    use ClearsPageCache;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['blocks' => 'array'];
    }

    /**
     * A page read through the cache, for text shown on every page (such as the
     * footer's sign-up form), so that "not found" pages don't wake the database.
     */
    public static function cached(string $slug): self
    {
        $attributes = PageCache::store()->rememberForever(
            'page:'.$slug,
            fn (): array => self::query()->where('slug', $slug)->firstOrFail()->getAttributes(),
        );

        return (new self)->newFromBuilder($attributes);
    }

    /** A short text from the page's blocks, such as "hero.tagline". */
    public function block(string $key): string
    {
        $value = Arr::get($this->blocks ?? [], $key);

        return is_string($value) ? $value : '';
    }

    /**
     * A short text with its placeholders filled in, such as ":reference".
     *
     * @param  array<string, string>  $values  placeholder name (without the colon) => value
     */
    public function text(string $key, array $values = []): string
    {
        $replace = [];

        foreach ($values as $name => $value) {
            $replace[':'.$name] = $value;
        }

        return strtr($this->block($key), $replace);
    }

    /**
     * The labels of a list of choices, in the order given. PostgreSQL's JSONB
     * doesn't keep the order of keys, so the order comes from the code.
     *
     * @param  list<string>  $order  the choices' values
     * @return array<string, string> value => label
     */
    public function choices(string $key, array $order): array
    {
        $labels = [];

        foreach ($order as $value) {
            $label = $this->block($key.'.'.$value);
            $labels[$value] = $label === '' ? $value : $label;
        }

        return $labels;
    }

    /** The body as HTML. Raw HTML in the text is dropped and unsafe links are blocked. */
    public function bodyHtml(): string
    {
        if ($this->body === null || $this->body === '') {
            return '';
        }

        return Str::markdown($this->body, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }
}
