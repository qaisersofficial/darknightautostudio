<?php

namespace App\Support;

use App\Mail\BookingAlert;
use App\Mail\BookingChangeRequested;
use App\Mail\BookingReceived;
use App\Models\BookingRequest;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends the booking emails. A booking is always saved before this runs, and a
 * failure here is recorded on the booking, never thrown, so no request is lost.
 */
class BookingMailer
{
    /** The customer's copy and the studio's alert for a new request. */
    public function sendNew(BookingRequest $booking): void
    {
        $page = $this->page();
        $settings = Setting::current();

        if (! $this->configured($booking)) {
            return;
        }

        $errors = [];

        if ($this->send($booking->email, new BookingReceived($booking, $page, $settings), $booking, $errors)) {
            $booking->customer_emailed_at = now();
        }

        if ($this->send($settings->bookingInbox(), new BookingAlert($booking, $page, $settings), $booking, $errors)) {
            $booking->studio_emailed_at = now();
        }

        $booking->email_error = $errors === [] ? null : implode("\n", $errors);
        $booking->save();
    }

    /** Tells the studio the customer asked to change or cancel. */
    public function sendChangeRequest(BookingRequest $booking): void
    {
        if (! $this->configured($booking)) {
            return;
        }

        $settings = Setting::current();
        $errors = [];

        $this->send($settings->bookingInbox(), new BookingChangeRequested($booking, $this->page(), $settings), $booking, $errors);

        if ($errors !== []) {
            $booking->update(['email_error' => implode("\n", $errors)]);
        }
    }

    /**
     * On Render, emails go through Resend's web API. Without its key, nothing is
     * sent: the booking is kept and marked so staff can see it.
     */
    private function configured(BookingRequest $booking): bool
    {
        if (config('mail.default') !== 'resend' || filled(config('services.resend.key'))) {
            return true;
        }

        Log::warning('Booking emails skipped: RESEND_API_KEY is not set.', ['reference' => $booking->reference]);
        $booking->update(['email_error' => 'Not sent: no email key is set (RESEND_API_KEY).']);

        return false;
    }

    /** @param  list<string>  $errors */
    private function send(string $to, Mailable $mail, BookingRequest $booking, array &$errors): bool
    {
        try {
            Mail::to($to)->send($mail);

            return true;
        } catch (Throwable $exception) {
            Log::error('A booking email failed.', [
                'reference' => $booking->reference,
                'mail' => class_basename($mail),
                'error' => $exception->getMessage(),
            ]);
            $errors[] = class_basename($mail).': '.$exception->getMessage();

            return false;
        }
    }

    private function page(): Page
    {
        return Page::query()->where('slug', 'book-now')->firstOrFail();
    }
}
