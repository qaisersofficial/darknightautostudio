<?php

namespace App\Models;

use App\Models\Concerns\ClearsPageCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A post on the studio's Instagram page, linked from the home page. Each has a
 * written description, because the video itself belongs to Instagram.
 *
 * @property string $title
 * @property string $shortcode the part of the post's address after /p/
 * @property string $description
 * @property bool $is_published
 * @property int $sort_order
 */
class InstagramPost extends Model
{
    use ClearsPageCache;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    /** @param  Builder<InstagramPost>  $query */
    protected function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }

    public function url(): string
    {
        return 'https://www.instagram.com/p/'.$this->shortcode.'/';
    }

    /** The address of the version of the post made for embedding. */
    public function embedUrl(): string
    {
        return $this->url().'embed/';
    }

    /** The post's code, from a pasted address or the code itself. */
    public static function shortcodeFrom(string $value): string
    {
        $value = trim($value);

        if (preg_match('~instagram\.com/(?:[\w.]+/)?(?:p|reel|tv)/([\w-]+)~i', $value, $match) === 1) {
            return $match[1];
        }

        return $value;
    }
}
