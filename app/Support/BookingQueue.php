<?php

namespace App\Support;

use App\Http\Controllers\BookingController;
use App\Models\BookingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** What staff have to do, and the visits that are coming. */
class BookingQueue
{
    /**
     * Open requests that are waiting on staff, the longest wait first.
     *
     * @return Collection<int, array{booking: BookingRequest, reasons: list<string>, since: Carbon}>
     */
    public static function needsAction(): Collection
    {
        $items = [];

        foreach (BookingRequest::query()->whereIn('status', ['new', 'confirmed'])->get() as $booking) {
            if (($item = self::waiting($booking)) !== null) {
                $items[] = $item;
            }
        }

        return collect($items)->sortBy([['since', 'asc']])->values();
    }

    /**
     * Why this open booking is waiting on staff, and since when.
     *
     * @return array{booking: BookingRequest, reasons: list<string>, since: Carbon}|null
     */
    private static function waiting(BookingRequest $booking): ?array
    {
        $today = Carbon::now(BookingController::TIME_ZONE)->toDateString();
        $reasons = [];
        $times = [];

        if ($booking->status === 'new') {
            $reasons[] = 'New request: confirm or decline it';
            $times[] = $booking->created_at;

            if ($booking->preferred_date->toDateString() < $today) {
                $reasons[] = 'The day they asked for has passed';
            }
        }

        if ($booking->customer_request !== null) {
            $reasons[] = 'Customer asked to '.$booking->customer_request;
            $times[] = $booking->customer_requested_at ?? $booking->updated_at;
        }

        if ($booking->hasUnsentEmail()) {
            $reasons[] = 'An email has not gone out';
            $times[] = $booking->created_at;
        }

        if ($booking->status === 'confirmed' && $booking->confirmed_for !== null && $booking->endsAt()->isPast()) {
            $reasons[] = 'The visit is over: mark it completed or a no-show';
            $times[] = $booking->endsAt();
        }

        if ($reasons === []) {
            return null;
        }

        return ['booking' => $booking, 'reasons' => $reasons, 'since' => collect($times)->min() ?? $booking->created_at];
    }

    /**
     * Confirmed visits that have not ended, soonest first, by Winnipeg day.
     *
     * @return array{Today: list<BookingRequest>, Tomorrow: list<BookingRequest>, Later: list<BookingRequest>}
     */
    public static function upcoming(): array
    {
        $now = Carbon::now(BookingController::TIME_ZONE);
        $today = $now->toDateString();
        $tomorrow = $now->copy()->addDay()->toDateString();
        $days = ['Today' => [], 'Tomorrow' => [], 'Later' => []];

        $bookings = BookingRequest::query()
            ->where('status', 'confirmed')
            ->where('confirmed_for', '>=', now()->subDay())
            ->orderBy('confirmed_for')
            ->get();

        foreach ($bookings as $booking) {
            if ($booking->endsAt()->isPast()) {
                continue;
            }

            $day = $booking->confirmed_for?->copy()->timezone(BookingController::TIME_ZONE)->toDateString();

            // A visit that started yesterday and is still running counts as today's.
            $days[$day <= $today ? 'Today' : ($day === $tomorrow ? 'Tomorrow' : 'Later')][] = $booking;
        }

        return $days;
    }
}
