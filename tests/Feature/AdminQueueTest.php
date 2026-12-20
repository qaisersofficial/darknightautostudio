<?php

use App\Filament\Pages\ToDo;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Support\AppointmentCheck;
use App\Support\BookingQueue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

$sent = fn (): array => ['customer_emailed_at' => now(), 'studio_emailed_at' => now()];

beforeEach(function () {
    // 9 am in Winnipeg.
    $this->travelTo('2027-03-02 14:00:00');
});

test('what needs action is listed, the longest wait first', function () use ($sent) {
    $change = makeBooking($sent() + [
        'status' => 'confirmed', 'confirmed_for' => '2027-03-20 16:00:00', 'confirmation_emailed_at' => now(),
        'customer_request' => 'cancel', 'customer_requested_at' => now()->subHour(),
    ]);
    $old = makeBooking($sent() + ['created_at' => now()->subDays(3)]);
    $unsent = makeBooking(['status' => 'confirmed', 'confirmed_for' => '2027-03-21 16:00:00', 'created_at' => now()->subDays(2)]);
    // Nothing to do on these.
    makeBooking(['status' => 'cancelled']);
    makeBooking(['status' => 'confirmed', 'source' => 'phone', 'email' => null, 'confirmed_for' => '2027-03-22 16:00:00']);

    $queue = BookingQueue::needsAction();

    expect($queue->pluck('booking.id')->all())->toBe([$old->id, $unsent->id, $change->id])
        ->and($queue[2]['reasons'])->toBe(['Customer asked to cancel']);
});

test('coming visits are grouped by Winnipeg day, in time order', function () {
    $later = makeBooking(['status' => 'confirmed', 'confirmed_for' => '2027-03-09 16:00:00']);
    $tonight = makeBooking(['status' => 'confirmed', 'confirmed_for' => '2027-03-03 03:00:00']);
    $noon = makeBooking(['status' => 'confirmed', 'confirmed_for' => '2027-03-02 17:00:00']);
    $tomorrow = makeBooking(['status' => 'confirmed', 'confirmed_for' => '2027-03-03 16:00:00']);
    $over = makeBooking(['status' => 'confirmed', 'confirmed_for' => '2027-03-01 16:00:00']);

    $days = BookingQueue::upcoming();

    expect(array_map(fn (array $bookings): array => array_column($bookings, 'id'), $days))
        ->toBe(['Today' => [$noon->id, $tonight->id], 'Tomorrow' => [$tomorrow->id], 'Later' => [$later->id]])
        ->and(BookingQueue::needsAction()->pluck('booking.id'))->toContain($over->id);
});

test('a late time and an overlap are pointed out', function () {
    $other = makeBooking(['status' => 'confirmed', 'confirmed_for' => '2027-03-05 16:00:00', 'confirmed_minutes' => 120]);

    // 10:46 pm in Winnipeg.
    expect(AppointmentCheck::warnings(Carbon::parse('2027-03-06 03:46:00'), 60))->sequence(
        fn ($warning) => $warning->toContain('10:46 pm', 'outside usual working hours'),
    );
    expect(AppointmentCheck::warnings(Carbon::parse('2027-03-05 17:00:00'), 60))->sequence(
        fn ($warning) => $warning->toContain($other->reference),
    );
    expect(AppointmentCheck::warnings(Carbon::parse('2027-03-05 18:00:00'), 60))->toBe([]);
});

test('the to-do page shows the queue and links to each booking', function () {
    $booking = makeBooking();

    Livewire::actingAs(staff())->test(ToDo::class)
        ->assertSee('Needs action (1)')->assertSee($booking->reference)->assertSee('/admin/bookings/'.$booking->id);
});

test('staff can stop the email flag once the customer has been told', function () {
    $booking = makeBooking(['status' => 'confirmed', 'confirmed_for' => '2027-03-05 16:00:00', 'email_error' => 'BookingConfirmed: refused']);

    Livewire::actingAs(staff())->test(ViewBooking::class, ['record' => $booking->id])->callAction('emailHandled');

    expect($booking->refresh()->hasUnsentEmail())->toBeFalse()
        ->and(BookingQueue::needsAction())->toHaveCount(0);
});

test('a customer without an email is confirmed without one being sent', function () {
    Mail::fake();
    $booking = makeBooking(['source' => 'phone', 'email' => null, 'contact_method' => 'call']);

    Livewire::actingAs(staff())->test(ViewBooking::class, ['record' => $booking->id])
        ->assertActionHidden('resendCopy')
        ->callAction('confirm', ['confirmed_for' => '2027-03-03 10:00:00', 'confirmed_minutes' => 60])
        ->assertHasNoActionErrors();

    Mail::assertNothingSent();
    expect($booking->refresh()->status)->toBe('confirmed')->and($booking->hasUnsentEmail())->toBeFalse();
});
