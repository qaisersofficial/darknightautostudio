<?php

use App\Filament\Resources\Bookings\Pages\CreateBooking;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Mail\BookingConfirmed;
use App\Mail\BookingReceived;
use App\Models\BookingRequest;
use App\Support\BookingCsv;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

/** @return array<string, mixed> */
function phoneCall(array $answers = []): array
{
    return $answers + [
        'name' => 'Sam Caller', 'contact_method' => 'call', 'phone' => '204 555 0142',
        'preferred_date' => now('America/Winnipeg')->addDay()->toDateString(), 'preferred_time' => 'morning', 'consent' => true,
    ];
}

test('a booking taken by phone needs no email and sends none', function () {
    Mail::fake();

    Livewire::actingAs(staff())->test(CreateBooking::class)
        ->fillForm(phoneCall())
        ->call('create')
        ->assertHasNoFormErrors();

    $booking = BookingRequest::query()->sole();

    expect([$booking->source, $booking->status, $booking->email, $booking->service_name])->toBe(['phone', 'new', null, 'Not sure yet'])
        ->and($booking->hasUnsentEmail())->toBeFalse();
    Mail::assertNothingSent();
});

test('a phone booking with an agreed time is confirmed and emailed', function () {
    Mail::fake();

    Livewire::actingAs(staff())->test(CreateBooking::class)
        ->fillForm(phoneCall([
            'email' => 'sam@example.com',
            'confirmed_for' => now('America/Winnipeg')->addDay()->format('Y-m-d').' 10:00:00', 'confirmed_minutes' => 120,
        ]))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(BookingRequest::query()->sole()->status)->toBe('confirmed');
    Mail::assertSent(BookingConfirmed::class, 1);
    Mail::assertNotSent(BookingReceived::class);
});

test('a phone booking needs the customer’s consent and a way to reach them', function () {
    Livewire::actingAs(staff())->test(CreateBooking::class)
        ->fillForm(phoneCall(['phone' => null, 'consent' => false]))
        ->call('create')
        ->assertHasFormErrors(['phone', 'consent']);
});

test('the list can be searched and narrowed by status', function () {
    $new = makeBooking(['name' => 'Priya', 'phone' => '204 555 0111']);
    $done = makeBooking(['name' => 'Jordan', 'status' => 'completed', 'email' => 'j@example.com']);

    Livewire::actingAs(staff())->test(ListBookings::class)
        ->searchTable('0111')->assertCanSeeTableRecords([$new])->assertCanNotSeeTableRecords([$done])
        ->searchTable('')->set('activeTab', 'completed')
        ->assertCanSeeTableRecords([$done])->assertCanNotSeeTableRecords([$new]);
});

test('the list downloads as CSV', function () {
    makeBooking();

    Livewire::actingAs(staff())->test(ListBookings::class)
        ->callAction('export')
        ->assertFileDownloaded('bookings-'.now('America/Winnipeg')->format('Y-m-d').'.csv');
});

test('nothing in the CSV can run as a spreadsheet formula', function (string $typed) {
    $csv = BookingCsv::write([makeBooking(['name' => $typed])]);

    expect(BookingCsv::cell($typed))->toBe("'".$typed)
        ->and($csv)->toContain("'".str_replace('"', '""', $typed));
})->with(['=HYPERLINK("x")', '+1', '-2+3', '@SUM(A1)', ' =1+1', "\t=1"]);

test('a booking shows the customer’s other bookings', function () {
    $booking = makeBooking(['email' => 'same@example.com', 'phone' => null]);
    $byEmail = makeBooking(['email' => 'SAME@example.com', 'phone' => null]);
    $stranger = makeBooking(['email' => 'other@example.com', 'phone' => '204 555 9999']);

    Livewire::actingAs(staff())->test(ViewBooking::class, ['record' => $booking->id])
        ->assertSee('Same customer')->assertSee($byEmail->reference)->assertDontSee($stranger->reference);
});
