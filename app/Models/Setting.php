<?php

namespace App\Models;

use App\Models\Concerns\ClearsPageCache;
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
 * @property string|null $whatsapp_number digits only, with the country code
 * @property string|null $whatsapp_message the message a WhatsApp link starts with
 * @property string|null $hours
 * @property string|null $map_url
 * @property string|null $reviews_url
 * @property string|null $facebook_url
 * @property string|null $instagram_url
 * @property string|null $tiktok_url
 * @property string|null $booking_email the inbox for booking alerts; empty means $email
 * @property bool $offer_panel_enabled whether the small offer box appears on the home and blog pages
 */
class Setting extends Model
{
    use ClearsPageCache;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['offer_panel_enabled' => 'boolean'];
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

    /** Where booking alerts go. */
    public function bookingInbox(): string
    {
        return filled($this->booking_email) ? $this->booking_email : $this->email;
    }

    /** The phone number without spaces or punctuation, for tel: links. */
    public function phoneDigits(): string
    {
        return (string) preg_replace('/[^0-9+]/', '', $this->phone);
    }

    /** A WhatsApp chat link, with the message given or the default one filled in. */
    public function whatsappUrl(?string $message = null): ?string
    {
        if (blank($this->whatsapp_number)) {
            return null;
        }

        $url = 'https://wa.me/'.preg_replace('/\D/', '', $this->whatsapp_number);
        $message ??= $this->whatsapp_message;

        return filled($message) ? $url.'?text='.rawurlencode($message) : $url;
    }

    /** @return array<string, string> network name => profile address, for the ones that are set */
    public function socialLinks(): array
    {
        return array_filter([
            'Facebook' => $this->facebook_url,
            'Instagram' => $this->instagram_url,
            'TikTok' => $this->tiktok_url,
        ], fn (?string $url): bool => filled($url));
    }
}
