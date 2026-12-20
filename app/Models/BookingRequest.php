<?php

namespace App\Models;

use App\Support\CalendarFile;
use App\Support\Link;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A booking request sent from the public form. Staff confirm or decline it.
 *
 * @property int $id
 * @property string $reference such as DK-7F3K2
 * @property string $token_hash SHA-256 of the private link's token, to look it up
 * @property string $token the private link's token, stored encrypted
 * @property string $name
 * @property string|null $email only a booking taken by phone can lack one
 * @property string $source web or phone
 * @property Carbon|null $email_handled_at
 * @property string|null $phone
 * @property string $contact_method email, text, whatsapp or call
 * @property int|null $service_id
 * @property string $service_name
 * @property Carbon $preferred_date
 * @property string $preferred_time morning, afternoon, evening or flexible
 * @property string|null $vehicle_year
 * @property string|null $vehicle_make
 * @property string|null $vehicle_model
 * @property string|null $message
 * @property Carbon $consented_at
 * @property string $status one of self::STATUSES
 * @property Carbon|null $confirmed_for
 * @property int|null $confirmed_minutes how long the visit should take
 * @property Carbon|null $confirmation_emailed_at
 * @property string|null $staff_notes
 * @property Carbon|null $customer_emailed_at
 * @property Carbon|null $studio_emailed_at
 * @property string|null $email_error
 * @property string|null $customer_request change or cancel
 * @property string|null $customer_request_message
 * @property Carbon|null $customer_requested_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Service|null $service
 */
class BookingRequest extends Model
{
    public const array STATUSES = ['new', 'confirmed', 'declined', 'completed', 'no_show', 'cancelled'];

    public const array CONTACT_METHODS = ['email', 'text', 'whatsapp', 'call'];

    public const array TIMES = ['morning', 'afternoon', 'evening', 'flexible'];

    /** Letters and digits that can't be mistaken for each other when read aloud or copied. */
    private const string REFERENCE_ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'new', 'source' => 'web'];

    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
            'preferred_date' => 'date',
            'consented_at' => 'datetime',
            'confirmed_for' => 'datetime',
            'confirmation_emailed_at' => 'datetime',
            'customer_emailed_at' => 'datetime',
            'studio_emailed_at' => 'datetime',
            'email_handled_at' => 'datetime',
            'customer_requested_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** A new reference that no other request has. */
    public static function newReference(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 5; $i++) {
                $code .= self::REFERENCE_ALPHABET[random_int(0, strlen(self::REFERENCE_ALPHABET) - 1)];
            }
            $reference = 'DK-'.$code;
        } while (self::query()->where('reference', $reference)->exists());

        return $reference;
    }

    /** A token for the private link. */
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

    /** The private page's path on this site. */
    public function privatePath(): string
    {
        return Link::to('book-now/request/'.$this->token);
    }

    /** The private page's full address, for emails. Built from APP_URL, never from the request. */
    public function privateUrl(): string
    {
        return rtrim((string) config('app.url'), '/').$this->privatePath();
    }

    /** Whether the customer can still ask to change or cancel it online. */
    public function isOpen(): bool
    {
        return in_array($this->status, ['new', 'confirmed'], true);
    }

    /**
     * Whether an email that should have gone out didn't. A booking taken by
     * phone gets no automatic copy or alert.
     */
    public function hasUnsentEmail(): bool
    {
        if ($this->email_handled_at !== null) {
            return false;
        }

        return $this->email_error !== null
            || ($this->source === 'web' && ($this->customer_emailed_at === null || $this->studio_emailed_at === null))
            || ($this->status === 'confirmed' && $this->email !== null && $this->confirmation_emailed_at === null);
    }

    /** How long the visit is expected to take. */
    public function minutes(): int
    {
        return $this->confirmed_minutes ?? CalendarFile::DEFAULT_MINUTES;
    }

    /** When a confirmed visit should be over. */
    public function endsAt(): Carbon
    {
        return ($this->confirmed_for ?? $this->created_at)->copy()->addMinutes($this->minutes());
    }

    /**
     * This customer's other bookings, by email address or phone number, newest
     * first.
     *
     * @return Collection<int, self>
     */
    public function others(): Collection
    {
        $email = mb_strtolower((string) $this->email);
        $digits = $this->phoneDigits();

        if ($email === '' && $digits === '') {
            return new Collection;
        }

        return once(fn (): Collection => self::query()
            ->whereKeyNot($this->id)
            ->where(fn (Builder $query) => $query
                ->when($email !== '', fn (Builder $query) => $query->orWhereRaw('lower(email) = ?', [$email]))
                ->when($digits !== '', fn (Builder $query) => $query->orWhereRaw("regexp_replace(phone, '[^0-9]', '', 'g') = ?", [$digits])))
            ->latest()
            ->limit(20)
            ->get());
    }

    /** Year, make and model, as far as the customer gave them. */
    public function vehicle(): string
    {
        return trim(implode(' ', array_filter([$this->vehicle_year, $this->vehicle_make, $this->vehicle_model])));
    }

    /** The customer's phone number as digits, for tel: and WhatsApp links. */
    public function phoneDigits(): string
    {
        return (string) preg_replace('/\D/', '', (string) $this->phone);
    }

    /**
     * The number in international form. Ten digits are taken to be a North
     * American number, which needs the country code 1.
     */
    public function internationalPhone(): string
    {
        $digits = $this->phoneDigits();

        return strlen($digits) === 10 ? '1'.$digits : $digits;
    }
}
