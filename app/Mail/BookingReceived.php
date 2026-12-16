<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The customer's copy of their request, with the private link. */
class BookingReceived extends BookingMail
{
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->page->text('email.customer_subject', $this->values()),
            replyTo: [new Address($this->settings->bookingInbox(), $this->settings->business_name)],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.booking-received',
            text: 'mail.booking-received-text',
            with: $this->data(),
        );
    }
}
