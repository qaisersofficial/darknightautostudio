<?php

namespace App\Filament\Support;

/**
 * Turns the stored error of a booking email, which quotes the email service,
 * into words for staff. The stored text is kept for whoever has to fix it.
 */
class EmailProblem
{
    private const array EMAILS = [
        'BookingReceived' => 'The copy to the customer did not go.',
        'BookingAlert' => 'The alert to the studio did not go.',
        'BookingConfirmed' => 'The confirmation did not go.',
        'BookingChangeRequested' => 'The notice of the customer’s request did not go.',
    ];

    /** Words in a service's message, and what they mean. The first match wins. */
    private const array REASONS = [
        'invalid_grant' => 'The Google permission to send email has ended. Someone needs to sign in with Google again.',
        'invalid_client|unauthorized_client' => 'Google did not accept the website’s client ID or secret.',
        'has not been used in project|accessnotconfigured|it is disabled' => 'The Gmail API is not switched on in Google Cloud.',
        'insufficient (authentication scopes|permission)' => 'The Google permission does not allow sending email. Sign in with Google again.',
        'only send testing emails' => 'The email service is in test mode, so it only delivers to its own account’s address.',
        'unrecognised ip|unrecognized ip|authorised ip|authorized ip' => 'The email service blocked this website’s server. Its “authorised IPs” setting needs to be turned off.',
        'sender.*(not valid|not verified)|domain is not verified|not yet verified' => 'The sending address has not been verified with the email service.',
        'api[ _-]?key|unauthorized|\b401\b|key not found' => 'The email service did not accept the website’s key.',
        'quota|rate limit|too many requests|\b429\b|not enough credits' => 'The email service’s sending limit was reached. Try again tomorrow.',
        'timed? ?out|could not reach|couldn’t connect|could not resolve|connection' => 'The email service could not be reached. Try again in a few minutes.',
    ];

    public static function plain(string $stored): string
    {
        $sentences = array_map(function (string $line): string {
            if (str_starts_with($line, 'Not sent:')) {
                return 'Nothing was sent: the website’s email service is not set up.';
            }

            if (preg_match('/^(\w+): (.*)$/', $line, $parts) !== 1 || ! isset(self::EMAILS[$parts[1]])) {
                return 'An email did not go.';
            }

            foreach (self::REASONS as $pattern => $meaning) {
                if (preg_match("/{$pattern}/iu", $parts[2]) === 1) {
                    return self::EMAILS[$parts[1]].' '.$meaning;
                }
            }

            return self::EMAILS[$parts[1]].' The email service refused it.';
        }, array_filter(explode("\n", $stored)));

        return implode("\n", array_unique($sentences));
    }
}
