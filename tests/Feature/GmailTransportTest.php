<?php

use App\Filament\Support\EmailProblem;
use Illuminate\Http\Client\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(function () {
    config([
        'mail.default' => 'gmail',
        'mail.from.address' => 'studio@example.com',
        'services.gmail.client_id' => 'client',
        'services.gmail.client_secret' => 'secret',
        'services.gmail.refresh_token' => 'refresh',
    ]);
    Http::preventStrayRequests();
});

function sendTestEmail(): void
{
    Mail::raw('See you soon.', fn (Message $message) => $message->to('jordan@example.com')->subject('Your booking'));
}

test('an email goes to the customer through the Gmail API', function () {
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'short-lived']),
        'gmail.googleapis.com/*' => Http::response(['id' => 'abc']),
    ]);

    sendTestEmail();
    sendTestEmail();

    Http::assertSent(function (Request $request): bool {
        if (! str_ends_with($request->url(), '/messages/send')) {
            return false;
        }

        $mime = base64_decode(strtr($request['raw'], '-_', '+/'));

        return $request->hasHeader('Authorization', 'Bearer short-lived')
            && str_contains($mime, 'To: jordan@example.com')
            && str_contains($mime, 'From: ')
            && str_contains($mime, 'studio@example.com')
            && str_contains($mime, 'See you soon.');
    });
    // One sign-in serves both emails.
    Http::assertSentCount(3);
});

test('an ended Google permission is reported in plain words', function () {
    Http::fake(['oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400)]);

    expect(fn () => sendTestEmail())->toThrow(TransportException::class, 'invalid_grant');
    expect(EmailProblem::plain('BookingReceived: Google sign-in for email failed: invalid_grant (code 400).'))
        ->toContain('sign in with Google again');
});

test('a refusal from Gmail is reported with its reason', function () {
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'short-lived']),
        'gmail.googleapis.com/*' => Http::response(['error' => ['message' => 'Request had insufficient authentication scopes.']], 403),
    ]);

    expect(fn () => sendTestEmail())->toThrow(TransportException::class, 'insufficient authentication scopes');
});
