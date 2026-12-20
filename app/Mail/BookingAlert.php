<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The studio's alert for a new request, with links to reply. */
class BookingAlert extends BookingMail
{
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->page->text('email.studio_subject', $this->values()),
            replyTo: $this->booking->email === null ? [] : [new Address($this->booking->email, $this->booking->name)],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.booking-alert',
            text: 'mail.booking-alert-text',
            with: $this->data(['intro' => $this->page->text('email.studio_intro', $this->values())]),
        );
    }
}
