<?php

namespace App\Support;

use App\Filament\Support\BookingLabels;
use App\Http\Controllers\BookingController;
use App\Models\BookingRequest;
use Illuminate\Support\Carbon;

/** Bookings as a spreadsheet file, for the studio's own records. */
class BookingCsv
{
    private const array HEADINGS = [
        'Reference', 'Status', 'Received', 'Confirmed time', 'Preferred day', 'Preferred time', 'Service',
        'Name', 'Email', 'Phone', 'Prefers', 'Vehicle', 'Message', 'Staff notes', 'Taken by',
    ];

    /** @param  iterable<BookingRequest>  $bookings */
    public static function write(iterable $bookings): string
    {
        $file = fopen('php://temp', 'r+');
        // Tells Excel the file is UTF-8, so accents come out right.
        fwrite($file, "\u{FEFF}");
        fputcsv($file, self::HEADINGS, escape: '');

        $time = fn (?Carbon $value): string => $value === null ? '' : $value->copy()->timezone(BookingController::TIME_ZONE)->format('Y-m-d H:i');

        foreach ($bookings as $booking) {
            fputcsv($file, array_map(self::cell(...), [
                $booking->reference,
                BookingLabels::status($booking->status),
                $time($booking->created_at),
                $time($booking->confirmed_for),
                $booking->preferred_date->format('Y-m-d'),
                $booking->preferred_time,
                $booking->service_name,
                $booking->name,
                (string) $booking->email,
                (string) $booking->phone,
                BookingLabels::contact($booking),
                $booking->vehicle(),
                (string) $booking->message,
                (string) $booking->staff_notes,
                $booking->source === 'phone' ? 'Phone' : 'Website',
            ]), escape: '');
        }

        rewind($file);
        $csv = (string) stream_get_contents($file);
        fclose($file);

        return $csv;
    }

    /**
     * Customers type most of these. A spreadsheet runs a cell that starts like a
     * formula, so such a cell gets an apostrophe, which makes it plain text.
     */
    public static function cell(string $value): string
    {
        return preg_match('/^\s*[=+\-@＝＋－＠]|^[\t\r\n]/u', $value) === 1 ? "'".$value : $value;
    }
}
