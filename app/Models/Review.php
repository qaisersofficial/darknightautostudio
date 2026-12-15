<?php

namespace App\Models;

use App\Models\Concerns\ClearsPageCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A customer review, copied from Google with the customer's name.
 *
 * @property string $author
 * @property string $body
 * @property bool $is_published
 * @property int $sort_order
 */
class Review extends Model
{
    use ClearsPageCache;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    /** @param  Builder<Review>  $query */
    protected function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }
}
