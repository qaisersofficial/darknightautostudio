<?php

namespace App\Mail;

use App\Models\Page;
use App\Models\Setting;
use App\Models\Subscriber;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/** The email that asks a new subscriber to confirm. Nothing changes until they press its button. */
class SubscriptionConfirmation extends Mailable
{
    public function __construct(
        public Subscriber $subscriber,
        public Page $page,
        public Setting $settings,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->page->block('email.confirm_subject'));
    }

    public function headers(): Headers
    {
        // Mail programs offer an "unsubscribe" button from these. The one-click
        // form is sent as a POST, so a scanner opening the link changes nothing.
        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->subscriber->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.subscription-confirmation',
            text: 'mail.subscription-confirmation-text',
            with: ['subscriber' => $this->subscriber, 'page' => $this->page, 'settings' => $this->settings],
        );
    }
}
