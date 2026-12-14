<?php

namespace App\Models;

use App\Support\PageCache;
use Illuminate\Database\Eloquent\Model;

/**
 * The studio's business details. The table holds one row.
 *
 * @property string $business_name
 * @property string $phone
 * @property string $email
 * @property string $street
 * @property string $city
 * @property string $province
 * @property string $postal_code
 */
class Setting extends Model
{
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saved(fn () => PageCache::clear());
        static::deleted(fn () => PageCache::clear());
    }

    /** Cached, so that pages such as "not found" don't wake the database. */
    public static function current(): self
    {
        $attributes = PageCache::store()->rememberForever(
            'settings',
            fn (): array => self::query()->firstOrFail()->getAttributes(),
        );

        return (new self)->newFromBuilder($attributes);
    }

    /** The phone number without spaces or punctuation, for tel: links. */
    public function phoneDigits(): string
    {
        return (string) preg_replace('/[^0-9+]/', '', $this->phone);
    }
}
