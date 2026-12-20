<?php

namespace App\Support;

use App\Http\Controllers\BookingController;
use App\Models\BookingRequest;
use Illuminate\Support\Carbon;

/** Points out a confirmed time that may be a typing mistake. It never refuses one. */
class AppointmentCheck
{
    /**
     * Visits are expected to start between these Winnipeg hours. The studio has
     * not given its opening hours, so the range is deliberately wide.
     */
    public const int EARLIEST = 7;

    public const int LATEST = 19;

    /** @return list<string> */
    public static function warnings(Carbon $start, int $minutes, ?int $except = null): array
    {
        $warnings = [];
        $local = $start->copy()->timezone(BookingController::TIME_ZONE);

        if ($local->hour < self::EARLIEST || $local->hour >= self::LATEST) {
            $warnings[] = $local->format('g:i a').' is outside usual working hours (7 am to 7 pm). Check the time.';
        }

        $end = $start->copy()->addMinutes($minutes);

        $others = BookingRequest::query()
            ->where('status', 'confirmed')
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except))
            ->whereBetween('confirmed_for', [$start->copy()->subDay(), $end])
            ->orderBy('confirmed_for')
            ->get();

        foreach ($others as $other) {
            $from = $other->confirmed_for;

            if ($from !== null && $from < $end && $other->endsAt() > $start) {
                $warnings[] = 'Overlaps '.$other->reference.' ('.$other->name.', '
                    .$from->copy()->timezone(BookingController::TIME_ZONE)->format('g:i a').').';
            }
        }

        return $warnings;
    }

    /** @return list<string> */
    public static function for(BookingRequest $booking): array
    {
        if ($booking->status !== 'confirmed' || $booking->confirmed_for === null) {
            return [];
        }

        return self::warnings($booking->confirmed_for, $booking->minutes(), $booking->id);
    }
}
