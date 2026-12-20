<?php

namespace App\Mail;

use App\Models\AccessibilityFeedback;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the studio that someone wrote through the accessibility page. */
class AccessibilityAlert extends Mailable
{
    public function __construct(
        public AccessibilityFeedback $feedback,
        public Page $page,
        public Setting $settings,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->page->block('email.subject'));
    }

    public function content(): Content
    {
        $with = ['feedback' => $this->feedback, 'page' => $this->page, 'settings' => $this->settings];

        return new Content(view: 'mail.accessibility-alert', text: 'mail.accessibility-alert-text', with: $with);
    }
}
