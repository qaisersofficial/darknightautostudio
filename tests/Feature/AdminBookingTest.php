<?php

use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Mail\BookingAlert;
use App\Mail\BookingChangeRequested;
use App\Mail\BookingConfirmed;
use App\Mail\BookingReceived;
use App\Models\BookingRequest;
use App\Models\Setting;
use App\Support\CalendarFile;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

function viewBooking(BookingRequest $booking): Testable
{
    return Livewire::actingAs(staff())->test(ViewBooking::class, ['record' => $booking->id]);
}

/** Tomorrow at 2 pm, as typed into the form in Winnipeg. */
function appointment(): string
{
    return now('America/Winnipeg')->addDay()->format('Y-m-d').' 14:00:00';
}

test('the list shows requests', function () {
    $booking = makeBooking();

    Livewire::actingAs(staff())->test(ListBookings::class)
        ->assertCanSeeTableRecords([$booking])->assertSee($booking->reference);
});

test('confirming saves the time and emails the customer a calendar file', function () {
    Mail::fake();
    // The calendar file is stamped with the time it was made.
    $this->freezeSecond();
    $booking = makeBooking();

    viewBooking($booking)
        ->callAction('confirm', ['confirmed_for' => appointment(), 'confirmed_minutes' => 180])
        ->assertHasNoActionErrors();

    $booking->refresh();

    expect($booking->status)->toBe('confirmed')
        ->and($booking->confirmed_for->timezone('America/Winnipeg')->format('H:i'))->toBe('14:00')
        ->and($booking->confirmed_minutes)->toBe(180)
        ->and($booking->confirmation_emailed_at)->not->toBeNull();

    Mail::assertSent(BookingConfirmed::class, function (BookingConfirmed $mail) use ($booking): bool {
        $mail->assertSeeInHtml('2:00 pm')->assertSeeInText($booking->privateUrl())->assertHasSubject("Your booking {$booking->reference} is confirmed");
        $mail->assertHasAttachedData(CalendarFile::for($booking, Setting::current()), $booking->reference.'.ics', ['mime' => 'text/calendar']);

        return $mail->hasTo($booking->email);
    });
});

test('a time in the past is refused', function () {
    viewBooking(makeBooking())
        ->callAction('confirm', ['confirmed_for' => '2020-01-01 10:00:00', 'confirmed_minutes' => 60])
        ->assertHasActionErrors(['confirmed_for']);
});

test('the calendar file is well formed', function () {
    $settings = Setting::current();
    $settings->street = '3 Sandpiper Dr, Unit; 4';
    $booking = makeBooking([
        'status' => 'confirmed', 'confirmed_for' => '2027-01-05 20:00:00', 'confirmed_minutes' => 90,
        'service_name' => str_repeat('Détail ', 14),
    ]);

    $file = CalendarFile::for($booking, $settings);

    expect($file)->toStartWith("BEGIN:VCALENDAR\r\n")->toEndWith("END:VCALENDAR\r\n")
        ->toContain("DTSTART:20270105T200000Z\r\n", "DTEND:20270105T213000Z\r\n", "UID:{$booking->reference}@")
        ->toContain('3 Sandpiper Dr\, Unit\; 4')
        ->and(mb_check_encoding($file, 'UTF-8'))->toBeTrue();

    foreach (explode("\r\n", $file) as $line) {
        expect(strlen($line))->toBeLessThanOrEqual(75);
    }
});

test('a failed confirmation keeps the booking confirmed and can be sent again', function () {
    config(['mail.default' => 'resend', 'services.resend.key' => null]);
    $booking = makeBooking(['customer_emailed_at' => now(), 'studio_emailed_at' => now()]);

    viewBooking($booking)->callAction('confirm', ['confirmed_for' => appointment(), 'confirmed_minutes' => 60]);

    expect($booking->refresh()->status)->toBe('confirmed')
        ->and($booking->email_error)->toContain('RESEND_API_KEY')
        ->and($booking->confirmation_emailed_at)->toBeNull();

    config(['mail.default' => 'array']);
    Mail::fake();

    viewBooking($booking)->callAction('resend');

    Mail::assertSent(BookingConfirmed::class, 1);
    Mail::assertNotSent(BookingReceived::class);
    Mail::assertNotSent(BookingAlert::class);
    expect($booking->refresh()->email_error)->toBeNull()
        ->and($booking->confirmation_emailed_at)->not->toBeNull();
});

test('only the emails that never went out are sent again', function () {
    Mail::fake();
    $booking = makeBooking(['studio_emailed_at' => now(), 'email_error' => 'BookingReceived: refused']);

    viewBooking($booking)->assertActionVisible('resend')->callAction('resend');

    Mail::assertSent(BookingReceived::class, 1);
    Mail::assertNotSent(BookingAlert::class);
    Mail::assertNotSent(BookingChangeRequested::class);
});

test('there is nothing to send again when every email went', function () {
    viewBooking(makeBooking(['customer_emailed_at' => now(), 'studio_emailed_at' => now()]))->assertActionHidden('resend');
});

test('staff can only take the steps that make sense', function (string $status, array $shown, array $hidden) {
    $page = viewBooking(makeBooking(['status' => $status]));

    foreach ($shown as $action) {
        $page->assertActionVisible($action);
    }

    foreach ($hidden as $action) {
        $page->assertActionHidden($action);
    }
})->with([
    'new' => ['new', ['confirm', 'decline', 'cancelBooking'], ['complete', 'noShow', 'reopen']],
    'confirmed' => ['confirmed', ['confirm', 'complete', 'noShow', 'cancelBooking'], ['decline', 'reopen']],
    'declined' => ['declined', ['reopen'], ['confirm', 'complete', 'cancelBooking']],
]);

test('changing the status sends no email', function (string $action, string $from, string $to) {
    Mail::fake();
    $booking = makeBooking(['status' => $from]);

    viewBooking($booking)->callAction($action);

    expect($booking->refresh()->status)->toBe($to);
    Mail::assertNothingSent();
})->with([
    ['decline', 'new', 'declined'],
    ['complete', 'confirmed', 'completed'],
    ['noShow', 'confirmed', 'no_show'],
    ['cancelBooking', 'confirmed', 'cancelled'],
    ['reopen', 'cancelled', 'new'],
]);

test('staff can add notes, mark a customer request handled and delete a request', function () {
    $booking = makeBooking(['customer_request' => 'change', 'customer_request_message' => 'Friday please', 'customer_requested_at' => now()]);

    viewBooking($booking)->assertSee('Friday please')
        ->callAction('notes', ['staff_notes' => 'Called back'])
        ->callAction('handled');

    expect($booking->refresh()->staff_notes)->toBe('Called back')
        ->and($booking->customer_request)->toBeNull();

    viewBooking($booking)->callAction('delete');

    expect(BookingRequest::query()->count())->toBe(0);
});

// The form is in Winnipeg time, hours behind the server's UTC clock.
test('a time later today can be confirmed', function () {
    Mail::fake();
    $this->travelTo('2027-03-02 15:00:00');
    $booking = makeBooking();

    viewBooking($booking)
        ->callAction('confirm', ['confirmed_for' => '2027-03-02 10:00:00', 'confirmed_minutes' => 60])
        ->assertHasNoActionErrors();

    // Stored in UTC, whatever Winnipeg's offset is.
    expect($booking->refresh()->confirmed_for->timezone('America/Winnipeg')->toDateTimeString())->toBe('2027-03-02 10:00:00');
});

test('a time that has passed today in Winnipeg is refused', function () {
    $this->travelTo('2027-03-02 15:00:00');

    viewBooking(makeBooking())
        ->callAction('confirm', ['confirmed_for' => '2027-03-02 07:00:00', 'confirmed_minutes' => 60])
        ->assertHasActionErrors(['confirmed_for']);
});
