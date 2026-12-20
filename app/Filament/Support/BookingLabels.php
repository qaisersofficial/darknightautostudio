<?php

namespace App\Filament\Support;

use App\Models\BookingRequest;

/** How a booking's stored values read to staff. */
class BookingLabels
{
    /** @return array<string, string> */
    public static function statuses(): array
    {
        return [
            'new' => 'New',
            'confirmed' => 'Confirmed',
            'declined' => 'Declined',
            'completed' => 'Completed',
            'no_show' => 'No-show',
            'cancelled' => 'Cancelled',
        ];
    }

    public static function status(string $status): string
    {
        return self::statuses()[$status] ?? $status;
    }

    public static function colour(string $status): string
    {
        return match ($status) {
            'new' => 'warning',
            'confirmed' => 'success',
            'declined', 'no_show' => 'danger',
            default => 'gray',
        };
    }

    public static function contact(BookingRequest $booking): string
    {
        return ['email' => 'Email', 'text' => 'Text message', 'whatsapp' => 'WhatsApp', 'call' => 'Phone call'][$booking->contact_method]
            ?? $booking->contact_method;
    }
}
