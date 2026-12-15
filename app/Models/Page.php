<?php

namespace App\Models;

use App\Models\Concerns\ClearsPageCache;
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

    /** A short text from the page's blocks, such as "hero.tagline". */
    public function block(string $key): string
    {
        $value = Arr::get($this->blocks ?? [], $key);

        return is_string($value) ? $value : '';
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
