<?php

namespace App\Support;

use App\Models\Subscriber;
use Illuminate\Support\Carbon;

/** Subscribers as a spreadsheet file, for a tool that sends campaigns. */
class SubscriberCsv
{
    private const array HEADINGS = ['Email', 'Status', 'Where they signed up', 'Agreed', 'Confirmed', 'Unsubscribed'];

    /** @param  iterable<Subscriber>  $subscribers */
    public static function write(iterable $subscribers): string
    {
        $file = fopen('php://temp', 'r+');
        // Tells Excel the file is UTF-8, so accents come out right.
        fwrite($file, "\u{FEFF}");
        fputcsv($file, self::HEADINGS, escape: '');

        $time = fn (?Carbon $value): string => $value === null ? '' : $value->copy()->timezone('America/Winnipeg')->format('Y-m-d H:i');

        foreach ($subscribers as $subscriber) {
            // Visitors type the address, so a cell that starts like a formula is made plain text.
            fputcsv($file, array_map(BookingCsv::cell(...), [
                $subscriber->email,
                $subscriber->status,
                $subscriber->source,
                $time($subscriber->consented_at),
                $time($subscriber->confirmed_at),
                $time($subscriber->unsubscribed_at),
            ]), escape: '');
        }

        rewind($file);
        $csv = (string) stream_get_contents($file);
        fclose($file);

        return $csv;
    }
}
