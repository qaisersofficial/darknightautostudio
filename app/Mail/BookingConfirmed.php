<?php

namespace App\Mail;

use App\Http\Controllers\BookingController;
use App\Support\CalendarFile;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the customer their time is confirmed, with a calendar file. */
class BookingConfirmed extends BookingMail
{
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->page->text('email.confirmed_subject', $this->values()),
            replyTo: [new Address($this->settings->bookingInbox(), $this->settings->business_name)],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.booking-confirmed',
            text: 'mail.booking-confirmed-text',
            with: $this->data(),
        );
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        $calendar = CalendarFile::for($this->booking, $this->settings);

        return [
            Attachment::fromData(fn (): string => $calendar, $this->booking->reference.'.ics')
                ->withMime('text/calendar'),
        ];
    }

    /** @return array<string, string> */
    protected function values(): array
    {
        return parent::values() + [
            'when' => $this->booking->confirmed_for->timezone(BookingController::TIME_ZONE)->format('l, F j, Y, g:i a'),
        ];
    }
}
