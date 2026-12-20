<?php

namespace App\Models;

use App\Support\Link;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Someone who asked for the studio's offers and news. They are only counted as
 * subscribed once they confirm through the link in the first email.
 *
 * @property int $id
 * @property string $email always lower case
 * @property string $status pending, confirmed or unsubscribed
 * @property string $source offer, footer or page: where the form was
 * @property string $token_hash
 * @property string $token stored encrypted
 * @property Carbon $consented_at
 * @property Carbon|null $confirmation_sent_at
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $unsubscribed_at
 * @property string|null $email_error
 */
class Subscriber extends Model
{
    public const array STATUSES = ['pending', 'confirmed', 'unsubscribed'];

    public const array SOURCES = ['offer', 'footer', 'page'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
            'consented_at' => 'datetime',
            'confirmation_sent_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    /** @param  Builder<Subscriber>  $query */
    protected function scopeConfirmed(Builder $query): void
    {
        $query->where('status', 'confirmed');
    }

    public static function newToken(): string
    {
        return Str::random(40);
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function findByToken(string $token): ?self
    {
        return self::query()->where('token_hash', self::hashToken($token))->first();
    }

    /** Gives this subscriber a fresh token, so an old link stops working. */
    public function renewToken(): void
    {
        $token = self::newToken();
        $this->token = $token;
        $this->token_hash = self::hashToken($token);
    }

    public function confirmPath(): string
    {
        return Link::to('subscribe/confirm/'.$this->token);
    }

    public function unsubscribePath(): string
    {
        return Link::to('unsubscribe/'.$this->token);
    }

    /** Full addresses for emails. Built from APP_URL, never from the request. */
    public function confirmUrl(): string
    {
        return rtrim((string) config('app.url'), '/').$this->confirmPath();
    }

    public function unsubscribeUrl(): string
    {
        return rtrim((string) config('app.url'), '/').$this->unsubscribePath();
    }
}
