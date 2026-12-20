<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Support\EmailProblem;
use App\Http\Controllers\BookingController;
use App\Models\BookingRequest;
use App\Models\Setting;
use App\Support\AppointmentCheck;
use App\Support\BookingMailer;
use App\Support\CalendarFile;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;

/**
 * One request, with the steps staff can take: New, then Confirmed or Declined,
 * then Completed, No-show or Cancelled.
 */
class ViewBooking extends ViewRecord
{
    protected static string $resource = BookingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->confirmAction(),
            $this->statusAction('decline', 'Decline', 'declined', ['new'], 'danger',
                'No email is sent. Tell the customer yourself.'),
            $this->statusAction('complete', 'Mark completed', 'completed', ['confirmed'], 'gray'),
            $this->statusAction('noShow', 'No-show', 'no_show', ['confirmed'], 'gray'),
            $this->statusAction('cancelBooking', 'Cancel booking', 'cancelled', ['new', 'confirmed'], 'danger',
                'No email is sent. Tell the customer yourself.'),
            $this->statusAction('reopen', 'Reopen', 'new', ['declined', 'completed', 'no_show', 'cancelled'], 'gray',
                'The request goes back to New.'),

            Action::make('handled')->label('Customer request handled')->color('gray')
                ->visible(fn (BookingRequest $record): bool => $record->customer_request !== null)
                ->requiresConfirmation()
                ->action(function (BookingRequest $record): void {
                    $record->update(['customer_request' => null, 'customer_request_message' => null, 'customer_requested_at' => null]);
                    Notification::make()->success()->title('Marked as handled.')->send();
                }),

            Action::make('emailHandled')->label('Stop flagging emails')->color('gray')
                ->visible(fn (BookingRequest $record): bool => $record->hasUnsentEmail())
                ->requiresConfirmation()
                ->modalDescription('Use this once you have told the customer another way. The booking leaves the to-do list for this.')
                ->action(function (BookingRequest $record): void {
                    $record->update(['email_handled_at' => now(), 'email_error' => null]);
                    Notification::make()->success()->title('Done.')->send();
                }),

            Action::make('notes')->label('Edit notes')->color('gray')
                ->fillForm(fn (BookingRequest $record): array => ['staff_notes' => $record->staff_notes])
                ->schema([Textarea::make('staff_notes')->label('Staff notes')->rows(5)->maxLength(5000)])
                ->action(function (BookingRequest $record, array $data): void {
                    $record->update(['staff_notes' => $data['staff_notes']]);
                    Notification::make()->success()->title('Notes saved.')->send();
                }),

            ActionGroup::make([
                Action::make('resend')->label('Send unsent emails')
                    ->visible(fn (BookingRequest $record): bool => $record->hasUnsentEmail())
                    ->requiresConfirmation()
                    ->modalDescription('Sends each email that has not gone out yet.')
                    ->action(function (BookingRequest $record): void {
                        app(BookingMailer::class)->retry($record);
                        $this->report($record, 'Emails sent.');
                    }),

                $this->sendAgainAction('resendCopy', 'received', 'Send the customer’s copy again',
                    fn (BookingRequest $record): string => 'The customer’s copy of the request will be emailed to '.$record->email.'.'),
                $this->sendAgainAction('resendAlert', 'alert', 'Send the studio alert again',
                    fn (): string => 'The alert for this request will be emailed to '.Setting::current()->bookingInbox().'.'),

                Action::make('resendConfirmation')->label('Send confirmation again')
                    ->visible(fn (BookingRequest $record): bool => $record->status === 'confirmed' && $record->email !== null && $record->confirmation_emailed_at !== null)
                    ->requiresConfirmation()
                    ->modalDescription(fn (BookingRequest $record): string => 'The confirmed time will be emailed to '.$record->email.'.')
                    ->action(function (BookingRequest $record): void {
                        app(BookingMailer::class)->sendConfirmation($record);
                        $this->report($record, 'Confirmation sent.');
                    }),
            ])->label('Emails')->icon(Heroicon::OutlinedEnvelope)->color('gray')->button(),

            // For privacy requests: a customer can ask to have their details removed.
            DeleteAction::make()->modalDescription('The request and the customer’s details are removed for good.'),
        ];
    }

    private function confirmAction(): Action
    {
        return Action::make('confirm')
            ->label(fn (BookingRequest $record): string => $record->status === 'confirmed' ? 'Change time' : 'Confirm')
            ->color('success')
            ->visible(fn (BookingRequest $record): bool => $record->isOpen())
            ->modalDescription(fn (BookingRequest $record): string => $record->email === null
                ? 'There is no email address for this customer. Tell them the time yourself.'
                : 'The customer is emailed this time with a calendar file.')
            ->modalSubmitActionLabel(fn (BookingRequest $record): string => $record->email === null ? 'Confirm' : 'Confirm and email')
            ->fillForm(fn (BookingRequest $record): array => [
                'confirmed_for' => $record->confirmed_for,
                'confirmed_minutes' => $record->confirmed_minutes ?? CalendarFile::DEFAULT_MINUTES,
            ])
            ->schema([
                DateTimePicker::make('confirmed_for')->label('Date and time (Winnipeg)')
                    ->timezone(BookingController::TIME_ZONE)->seconds(false)->required()
                    ->live(onBlur: true)
                    ->helperText(fn (Get $get, BookingRequest $record): ?string => $this->timeWarnings($get('confirmed_for'), $get('confirmed_minutes'), $record))
                    // The box holds Winnipeg time, so "after now" has to be judged there.
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (Carbon::parse((string) $value, BookingController::TIME_ZONE)->isPast()) {
                            $fail('Choose a time that hasn’t passed yet.');
                        }
                    }),
                Select::make('confirmed_minutes')->label('Expected length')->required()->selectablePlaceholder(false)
                    ->native()->live()
                    ->options([60 => '1 hour', 120 => '2 hours', 180 => '3 hours', 240 => '4 hours', 360 => '6 hours', 480 => '8 hours']),
            ])
            ->action(function (BookingRequest $record, array $data): void {
                // Saved first, emailed second.
                $record->update([
                    'status' => 'confirmed',
                    'confirmed_for' => Carbon::parse($data['confirmed_for']),
                    'confirmed_minutes' => (int) $data['confirmed_minutes'],
                ]);
                app(BookingMailer::class)->sendConfirmation($record);
                $this->report($record, $record->email === null ? 'Booking confirmed. Tell the customer the time.' : 'Booking confirmed and the customer emailed.');

                if (($warnings = AppointmentCheck::for($record)) !== []) {
                    Notification::make()->warning()->title('Check the time')->body(implode(' ', $warnings))->persistent()->send();
                }
            });
    }

    /** Shown under the date box while it is filled in. */
    private function timeWarnings(mixed $time, mixed $minutes, BookingRequest $record): ?string
    {
        if (blank($time)) {
            return null;
        }

        $warnings = AppointmentCheck::warnings(Carbon::parse((string) $time, BookingController::TIME_ZONE)->utc(), (int) $minutes, $record->id);

        return $warnings === [] ? null : 'Warning: '.implode(' ', $warnings);
    }

    /**
     * For an email already recorded as sent that didn't arrive.
     *
     * @param  "received"|"alert"  $email
     */
    private function sendAgainAction(string $name, string $email, string $label, Closure $description): Action
    {
        $column = $email === 'received' ? 'customer_emailed_at' : 'studio_emailed_at';

        return Action::make($name)->label($label)
            ->visible(fn (BookingRequest $record): bool => ($email === 'alert' || $record->email !== null)
                && ($record->getAttribute($column) !== null || $record->source === 'phone'))
            ->requiresConfirmation()
            ->modalDescription($description)
            ->action(function (BookingRequest $record) use ($email): void {
                app(BookingMailer::class)->sendAgain($record, $email);
                $this->report($record, 'Email sent.');
            });
    }

    /** @param  list<string>  $from  the statuses this step starts from */
    private function statusAction(string $name, string $label, string $to, array $from, string $colour, ?string $warning = null): Action
    {
        return Action::make($name)->label($label)->color($colour)
            ->visible(fn (BookingRequest $record): bool => in_array($record->status, $from, true))
            ->requiresConfirmation()
            ->modalDescription($warning ?? 'Are you sure?')
            ->action(function (BookingRequest $record) use ($to): void {
                $record->update(['status' => $to]);
                Notification::make()->success()->title('Status saved.')->send();
            });
    }

    /** Says whether the email went; the booking is saved either way. */
    private function report(BookingRequest $record, string $success): void
    {
        if ($record->email_error === null) {
            Notification::make()->success()->title($success)->send();

            return;
        }

        Notification::make()->warning()->title('Saved, but an email did not go.')
            ->body(EmailProblem::plain($record->email_error))->persistent()->send();
    }
}
