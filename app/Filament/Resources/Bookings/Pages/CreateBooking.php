<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Filament\Resources\Bookings\BookingResource;
use App\Models\BookingRequest;
use App\Models\Service;
use App\Support\AppointmentCheck;
use App\Support\BookingMailer;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/** A booking staff take by phone or at the door. */
class CreateBooking extends CreateRecord
{
    protected static string $resource = BookingResource::class;

    protected static ?string $title = 'Add a booking';

    protected static bool $canCreateAnother = false;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        $sendCopy = (bool) ($data['send_copy'] ?? false);
        unset($data['send_copy'], $data['consent']);

        $service = Service::query()->find($data['service_id'] ?? null);
        $token = BookingRequest::newToken();
        $confirmed = filled($data['confirmed_for'] ?? null);

        $booking = BookingRequest::create([
            ...$data,
            'reference' => BookingRequest::newReference(),
            'token' => $token,
            'token_hash' => BookingRequest::hashToken($token),
            'source' => 'phone',
            'service_name' => $service === null ? 'Not sure yet' : $service->name,
            'status' => $confirmed ? 'confirmed' : 'new',
            'confirmed_minutes' => $confirmed ? $data['confirmed_minutes'] : null,
            'consented_at' => now(),
        ]);

        // Saved first, emailed second.
        $mailer = app(BookingMailer::class);

        if ($booking->email !== null && $confirmed) {
            $mailer->sendConfirmation($booking);
        } elseif ($booking->email !== null && $sendCopy) {
            $mailer->sendAgain($booking, 'received');
        }

        return $booking;
    }

    protected function afterCreate(): void
    {
        /** @var BookingRequest $booking */
        $booking = $this->getRecord();

        if ($booking->email_error !== null) {
            Notification::make()->warning()->title('Saved, but the email did not go.')->persistent()->send();
        }

        if (($warnings = AppointmentCheck::for($booking)) !== []) {
            Notification::make()->warning()->title('Check the time')->body(implode(' ', $warnings))->persistent()->send();
        }
    }

    protected function getRedirectUrl(): string
    {
        return BookingResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
