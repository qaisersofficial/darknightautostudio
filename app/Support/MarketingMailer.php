<?php

namespace App\Support;

use App\Mail\AccessibilityAlert;
use App\Mail\SubscriptionConfirmation;
use App\Models\AccessibilityFeedback;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Subscriber;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends the few emails the sign-up and feedback forms cause. What was typed is
 * always saved first; a failure here is recorded on the row, never thrown.
 * Nothing here sends to a list: the studio's mailbox has a small daily limit.
 */
class MarketingMailer
{
    public function sendConfirmation(Subscriber $subscriber): void
    {
        $page = Page::query()->where('slug', 'subscribe')->firstOrFail();
        $error = $this->deliver($subscriber->email, new SubscriptionConfirmation($subscriber, $page, Setting::current()));

        $subscriber->forceFill([
            'confirmation_sent_at' => $error === null ? now() : $subscriber->confirmation_sent_at,
            'email_error' => $error,
        ])->save();
    }

    public function alertStudio(AccessibilityFeedback $feedback): void
    {
        $page = Page::query()->where('slug', 'accessibility')->firstOrFail();
        $settings = Setting::current();
        $error = $this->deliver($settings->bookingInbox(), new AccessibilityAlert($feedback, $page, $settings));

        $feedback->forceFill([
            'studio_emailed_at' => $error === null ? now() : null,
            'email_error' => $error,
        ])->save();
    }

    /** @return string|null what went wrong, or null if it was sent */
    private function deliver(string $to, Mailable $mail): ?string
    {
        if ($problem = MailProblem::current()) {
            Log::warning('Email skipped: '.$problem.'.', ['mail' => class_basename($mail)]);

            return 'Not sent: '.$problem.'.';
        }

        try {
            Mail::to($to)->send($mail);

            return null;
        } catch (Throwable $exception) {
            Log::error('An email failed.', ['mail' => class_basename($mail), 'error' => $exception->getMessage()]);

            return class_basename($mail).': '.$exception->getMessage();
        }
    }
}
