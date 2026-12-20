<?php

namespace App\Models;

use App\Models\Concerns\ClearsPageCache;
use App\Support\Link;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A group of blog posts, at /category/{slug}/.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string|null $description
 */
class Category extends Model
{
    use ClearsPageCache;

    protected $guarded = ['id'];

    public function url(): string
    {
        return Link::to('category/'.$this->slug);
    }

    /** @return HasMany<Post, $this> */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }
}
