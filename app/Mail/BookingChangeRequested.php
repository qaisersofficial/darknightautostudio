<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the studio the customer asked to change or cancel a request. */
class BookingChangeRequested extends BookingMail
{
    public function envelope(): Envelope
    {
        $kind = $this->booking->customer_request === 'cancel' ? 'cancel' : 'change';

        return new Envelope(
            subject: $this->page->text("email.{$kind}_subject", $this->values()),
            replyTo: $this->booking->email === null ? [] : [new Address($this->booking->email, $this->booking->name)],
        );
    }

    public function content(): Content
    {
        $kind = $this->booking->customer_request === 'cancel' ? 'cancel' : 'change';

        return new Content(
            view: 'mail.booking-alert',
            text: 'mail.booking-alert-text',
            with: $this->data(['intro' => $this->page->text("email.{$kind}_intro", $this->values())]),
        );
    }
}
