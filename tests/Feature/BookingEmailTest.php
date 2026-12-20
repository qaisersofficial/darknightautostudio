<?php

use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Support\EmailProblem;
use App\Mail\BookingAlert;
use App\Mail\BookingConfirmed;
use App\Mail\BookingReceived;
use App\Models\Page;
use App\Support\BookingMailer;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoApiTransport;

test('in production, a mailer that sends nothing is recorded as not sent', function (string $mailer) {
    config(['mail.default' => $mailer]);
    app()->detectEnvironment(fn (): string => 'production');
    $booking = makeBooking();

    app(BookingMailer::class)->sendNew($booking);

    expect($booking->refresh()->customer_emailed_at)->toBeNull()
        ->and($booking->studio_emailed_at)->toBeNull()
        ->and($booking->email_error)->toStartWith('Not sent:')->toContain($mailer);
})->with(['log', 'array']);

test('without its key, nothing is recorded as sent', function (string $mailer, string $key) {
    config(['mail.default' => $mailer, "services.{$mailer}.key" => null]);
    $booking = makeBooking();

    app(BookingMailer::class)->sendNew($booking);

    expect($booking->refresh()->customer_emailed_at)->toBeNull()
        ->and($booking->email_error)->toContain($key);
})->with([['resend', 'RESEND_API_KEY'], ['brevo', 'BREVO_API_KEY']]);

test('the brevo mailer uses Brevo’s web API', function () {
    config(['services.brevo.key' => 'test-key']);

    expect(Mail::mailer('brevo')->getSymfonyTransport())->toBeInstanceOf(BrevoApiTransport::class);
});

test('staff can send an email again that is recorded as sent', function (string $action, string $mail) {
    Mail::fake();
    $booking = makeBooking(['customer_emailed_at' => now()->subDay(), 'studio_emailed_at' => now()->subDay()]);

    Livewire::actingAs(staff())->test(ViewBooking::class, ['record' => $booking->id])
        ->callAction($action);

    Mail::assertSent($mail, 1);
    Mail::assertSentCount(1);
})->with([['resendCopy', BookingReceived::class], ['resendAlert', BookingAlert::class]]);

test('problems are put in plain words', function (string $stored, string $plain) {
    expect(EmailProblem::plain($stored))->toBe($plain);
})->with([
    [
        'BookingConfirmed: Request to Resend API failed. Reason: You can only send testing emails to your own email address (a@example.com).',
        'The confirmation did not go. The email service is in test mode, so it only delivers to its own account’s address.',
    ],
    [
        'BookingReceived: Unable to send an email: Key not found (code 401).',
        'The copy to the customer did not go. The email service did not accept the website’s key.',
    ],
    ['BookingAlert: something odd', 'The alert to the studio did not go. The email service refused it.'],
    ['Not sent: no email key is set (BREVO_API_KEY).', 'Nothing was sent: the website’s email service is not set up.'],
]);

test('the privacy policy no longer says everything is in the United States', function () {
    expect(Page::query()->where('slug', 'privacy-policy')->value('body'))->toContain('European Union');
});

test('sending unsent emails for a phone booking adds no copy nobody asked for', function () {
    Mail::fake();
    $booking = makeBooking([
        'source' => 'phone', 'status' => 'confirmed', 'confirmed_for' => now()->addDay(),
        'email_error' => 'Not sent: no email key is set (BREVO_API_KEY).',
    ]);

    app(BookingMailer::class)->retry($booking);

    Mail::assertSent(BookingConfirmed::class, 1);
    Mail::assertSentCount(1);
});
