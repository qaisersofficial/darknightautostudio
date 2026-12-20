<?php

namespace App\Support;

use App\Mail\BookingAlert;
use App\Mail\BookingChangeRequested;
use App\Mail\BookingConfirmed;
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
        $this->deliver($booking, ['received', 'alert']);
    }

    /** Tells the studio the customer asked to change or cancel. */
    public function sendChangeRequest(BookingRequest $booking): void
    {
        $this->deliver($booking, ['change']);
    }

    /** Tells the customer the confirmed time, with a calendar file. */
    public function sendConfirmation(BookingRequest $booking): void
    {
        $booking->update(['confirmation_emailed_at' => null, 'email_handled_at' => null]);

        $this->deliver($booking, ['confirmation']);
    }

    /** Sends whatever should have gone out and didn't. */
    public function retry(BookingRequest $booking): void
    {
        $emails = array_keys(array_filter([
            'received' => $booking->customer_emailed_at === null && ($booking->source === 'web' || str_contains((string) $booking->email_error, 'BookingReceived')),
            'alert' => $booking->studio_emailed_at === null && $booking->source === 'web',
            'confirmation' => $booking->status === 'confirmed' && $booking->confirmation_emailed_at === null,
            'change' => $booking->customer_request !== null && $booking->email_error !== null,
        ]));

        $this->deliver($booking, $emails);
    }

    /**
     * Sends one email again, even if it is recorded as sent.
     *
     * @param  "received"|"alert"  $email
     */
    public function sendAgain(BookingRequest $booking, string $email): void
    {
        $this->deliver($booking, [$email]);
    }

    /**
     * Each email is tried on its own, and the booking records which went out.
     *
     * @param  list<string>  $emails  "received", "alert", "confirmation" or "change"
     */
    private function deliver(BookingRequest $booking, array $emails): void
    {
        // A caller may have no email address: there is nothing to send them.
        if ($booking->email === null) {
            $emails = array_values(array_diff($emails, ['received', 'confirmation']));
        }

        if ($emails === [] || ! $this->configured($booking)) {
            return;
        }

        $page = $this->page();
        $settings = Setting::current();
        $errors = [];

        foreach ($emails as $email) {
            [$to, $mail, $sentColumn] = match ($email) {
                'received' => [(string) $booking->email, new BookingReceived($booking, $page, $settings), 'customer_emailed_at'],
                'alert' => [$settings->bookingInbox(), new BookingAlert($booking, $page, $settings), 'studio_emailed_at'],
                'confirmation' => [(string) $booking->email, new BookingConfirmed($booking, $page, $settings), 'confirmation_emailed_at'],
                default => [$settings->bookingInbox(), new BookingChangeRequested($booking, $page, $settings), null],
            };

            if ($this->send($to, $mail, $booking, $errors) && $sentColumn !== null) {
                $booking->setAttribute($sentColumn, now());
            }
        }

        $booking->email_error = $errors === [] ? null : implode("\n", $errors);

        if ($errors !== []) {
            $booking->email_handled_at = null;
        }

        $booking->save();
    }

    /**
     * Whether an email can really leave. Without this, the "log" mailer, which
     * only writes to a file, would count as sent. The booking is kept and
     * marked so staff can see that nothing went.
     */
    private function configured(BookingRequest $booking): bool
    {
        $mailer = (string) config('mail.default');

        $problem = match (true) {
            app()->isProduction() && in_array($mailer, ['log', 'array'], true) => "MAIL_MAILER is \"{$mailer}\", which sends nothing",
            $mailer === 'resend' && blank(config('services.resend.key')) => 'no email key is set (RESEND_API_KEY)',
            $mailer === 'brevo' && blank(config('services.brevo.key')) => 'no email key is set (BREVO_API_KEY)',
            $mailer === 'gmail' && (blank(config('services.gmail.client_id')) || blank(config('services.gmail.client_secret')) || blank(config('services.gmail.refresh_token'))) => 'Gmail is not set up (GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GOOGLE_REFRESH_TOKEN)',
            default => null,
        };

        if ($problem === null) {
            return true;
        }

        Log::warning('Booking emails skipped: '.$problem.'.', ['reference' => $booking->reference]);
        $booking->update(['email_error' => 'Not sent: '.$problem.'.', 'email_handled_at' => null]);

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
