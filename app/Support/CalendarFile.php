<?php

namespace App\Support;

use App\Models\BookingRequest;
use App\Models\Setting;

/** The iCalendar file (RFC 5545) for a confirmed booking. */
class CalendarFile
{
    public const int DEFAULT_MINUTES = 120;

    public static function for(BookingRequest $booking, Setting $settings): string
    {
        $start = $booking->confirmed_for->copy()->utc();
        $end = $start->copy()->addMinutes($booking->confirmed_minutes ?? self::DEFAULT_MINUTES);
        $stamp = 'Ymd\THis\Z';
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.self::escape($settings->business_name).'//Booking//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            // The same identifier each time, so a new time replaces the old one.
            'UID:'.$booking->reference.'@'.$host,
            'SEQUENCE:'.$booking->updated_at->getTimestamp(),
            'DTSTAMP:'.now()->utc()->format($stamp),
            'DTSTART:'.$start->format($stamp),
            'DTEND:'.$end->format($stamp),
            'SUMMARY:'.self::escape($booking->service_name.' - '.$settings->business_name),
            'LOCATION:'.self::escape("{$settings->street}, {$settings->city}, {$settings->province} {$settings->postal_code}"),
            'DESCRIPTION:'.self::escape($booking->reference.' - '.$settings->phone),
            'STATUS:CONFIRMED',
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", array_map(self::fold(...), $lines))."\r\n";
    }

    private static function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\,', '\n', '\n', ''], $text);
    }

    /** Lines longer than 75 bytes continue on the next line, after a space. */
    private static function fold(string $line): string
    {
        $folded = [];

        while (strlen($line) > 74) {
            // mb_strcut never splits a character in two.
            $part = mb_strcut($line, 0, 74, 'UTF-8');
            $folded[] = $part;
            $line = substr($line, strlen($part));
        }

        $folded[] = $line;

        return implode("\r\n ", $folded);
    }
}
