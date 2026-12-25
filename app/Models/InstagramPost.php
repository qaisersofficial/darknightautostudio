<?php

namespace App\Models;

use App\Models\Concerns\ClearsPageCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A piece of the studio's recent work, shown on the home page: a silent video
 * with a poster picture, kept on this site, and a link to the Instagram post it
 * came from. Each has a written description for people who can't watch it.
 *
 * @property string $title
 * @property string $shortcode the part of the post's address after /p/
 * @property string $description
 * @property string|null $image_path the poster picture, in public/ (see App\Support\Photo)
 * @property string|null $video_path a silent MP4 in public/
 * @property string|null $alt_text what the poster picture shows
 * @property string|null $caption a short line shown with the video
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
