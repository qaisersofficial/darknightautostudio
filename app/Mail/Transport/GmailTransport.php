<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

/**
 * Sends through the Gmail API, as the Google account that gave permission. It
 * uses HTTPS, because the host blocks the email ports. The permission covers
 * sending only: the site cannot read the mailbox.
 */
class GmailTransport extends AbstractTransport
{
    private const string TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const string SEND_URL = 'https://gmail.googleapis.com/gmail/v1/users/me/messages/send';

    public function __construct(
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly string $refreshToken,
    ) {
        parent::__construct();
    }

    public function __toString(): string
    {
        return 'gmail+api://default';
    }

    protected function doSend(SentMessage $message): void
    {
        $raw = rtrim(strtr(base64_encode($message->toString()), '+/', '-_'), '=');

        $response = Http::withToken($this->accessToken())
            ->timeout(10)
            ->post(self::SEND_URL, ['raw' => $raw]);

        if ($response->failed()) {
            Cache::forget($this->cacheKey());

            throw new TransportException(sprintf(
                'Gmail did not send the email: %s (code %d).',
                (string) ($response->json('error.message') ?? 'no reason given'),
                $response->status(),
            ));
        }
    }

    /** Google's short-lived token, kept a little less long than it lasts. */
    private function accessToken(): string
    {
        return Cache::remember($this->cacheKey(), now()->addMinutes(50), function (): string {
            $response = Http::asForm()->timeout(10)->post(self::TOKEN_URL, [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'refresh_token' => $this->refreshToken,
                'grant_type' => 'refresh_token',
            ]);

            $token = $response->json('access_token');

            if ($response->failed() || ! is_string($token)) {
                throw new TransportException(sprintf(
                    'Google sign-in for email failed: %s (code %d).',
                    (string) ($response->json('error') ?? 'no reason given'),
                    $response->status(),
                ));
            }

            return $token;
        });
    }

    private function cacheKey(): string
    {
        return 'gmail-access-token:'.hash('sha256', $this->clientId.'|'.$this->refreshToken);
    }
}
