<?php

namespace App\Support;

/** Whether the email service is set up, so that "log" or a missing key is never counted as sent. */
class MailProblem
{
    /** @return string|null what is wrong, or null if an email can really leave */
    public static function current(): ?string
    {
        $mailer = (string) config('mail.default');

        return match (true) {
            app()->isProduction() && in_array($mailer, ['log', 'array'], true) => "MAIL_MAILER is \"{$mailer}\", which sends nothing",
            $mailer === 'resend' && blank(config('services.resend.key')) => 'no email key is set (RESEND_API_KEY)',
            $mailer === 'brevo' && blank(config('services.brevo.key')) => 'no email key is set (BREVO_API_KEY)',
            $mailer === 'gmail' && (blank(config('services.gmail.client_id')) || blank(config('services.gmail.client_secret')) || blank(config('services.gmail.refresh_token'))) => 'Gmail is not set up (GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GOOGLE_REFRESH_TOKEN)',
            default => null,
        };
    }
}
