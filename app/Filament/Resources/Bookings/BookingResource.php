<?php

namespace App\Filament\Resources\Bookings;

use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Support\BookingLabels;
use App\Filament\Support\EmailProblem;
use App\Http\Controllers\BookingController;
use App\Models\BookingRequest;
use App\Support\AppointmentCheck;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Requests from the booking form. Staff answer them; they can't type new ones here. */
class BookingResource extends Resource
{
    protected static ?string $model = BookingRequest::class;

    protected static ?string $slug = 'bookings';

    protected static ?string $modelLabel = 'booking';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $recordTitleAttribute = 'reference';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $new = BookingRequest::query()->where('status', 'new')->count();

        return $new === 0 ? null : (string) $new;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'New requests';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference')->searchable(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('service_name')->label('Service'),
                TextColumn::make('preferred_date')->label('Preferred day')->date('D, M j, Y')->sortable(),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state): string => BookingLabels::status($state))
                    ->color(fn (string $state): string => BookingLabels::colour($state)),
                TextColumn::make('attention')->label('Needs attention')->wrap()
                    ->state(fn (BookingRequest $record): string => implode(', ', array_filter([
                        $record->email_error !== null ? 'Email not sent' : null,
                        $record->customer_request !== null ? 'Customer asked to '.$record->customer_request : null,
                    ]))),
                TextColumn::make('created_at')->label('Received')
                    ->dateTime('M j, g:i a', BookingController::TIME_ZONE)->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(BookingLabels::statuses()),
                Filter::make('attention')->label('Needs attention')
                    ->query(fn (Builder $query): Builder => $query->where(
                        fn (Builder $query) => $query->whereNotNull('email_error')->orWhereNotNull('customer_request'),
                    )),
            ])
            ->recordActionsColumnLabel('Actions')
            ->recordActions([
                ViewAction::make()->extraAttributes(fn (BookingRequest $record): array => ['aria-label' => 'View booking '.$record->reference]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $time = fn (string $name, string $label): TextEntry => TextEntry::make($name)->label($label)
            ->dateTime('D, M j, Y, g:i a', BookingController::TIME_ZONE)->placeholder('—');

        return $schema->columns(1)->components([
            Section::make('Request')->columns(2)->schema([
                TextEntry::make('status')->badge()
                    ->formatStateUsing(fn (string $state): string => BookingLabels::status($state))
                    ->color(fn (string $state): string => BookingLabels::colour($state)),
                $time('confirmed_for', 'Confirmed time (Winnipeg)'),
                TextEntry::make('time_warning')->label('Check the time')->color('warning')->columnSpanFull()
                    ->state(fn (BookingRequest $record): array => AppointmentCheck::for($record))->listWithLineBreaks()
                    ->visible(fn (BookingRequest $record): bool => AppointmentCheck::for($record) !== []),
                TextEntry::make('service_name')->label('Service'),
                TextEntry::make('preferred_date')->label('Preferred day')->date('l, F j, Y'),
                TextEntry::make('preferred_time')->label('Preferred time')->formatStateUsing(fn (string $state): string => ucfirst($state)),
                TextEntry::make('vehicle')->state(fn (BookingRequest $record): string => $record->vehicle())->placeholder('—'),
                TextEntry::make('message')->placeholder('—')->columnSpanFull(),
            ]),
            Section::make('Customer')->columns(2)->schema([
                TextEntry::make('name'),
                TextEntry::make('contact_method')->label('Prefers')
                    ->formatStateUsing(fn (BookingRequest $record): string => BookingLabels::contact($record)),
                TextEntry::make('email')->placeholder('—')
                    ->url(fn (BookingRequest $record): ?string => $record->email === null ? null : 'mailto:'.$record->email),
                TextEntry::make('phone')->placeholder('—')
                    ->url(fn (BookingRequest $record): ?string => $record->phone === null ? null : 'tel:+'.$record->internationalPhone()),
            ]),
            Section::make('Customer asked for a change')
                ->visible(fn (BookingRequest $record): bool => $record->customer_request !== null)
                ->columns(2)->schema([
                    TextEntry::make('customer_request')->label('Wants to')->formatStateUsing(fn (string $state): string => ucfirst($state)),
                    $time('customer_requested_at', 'Asked'),
                    TextEntry::make('customer_request_message')->label('Message')->placeholder('—')->columnSpanFull(),
                ]),
            Section::make('Staff notes')->schema([
                TextEntry::make('staff_notes')->hiddenLabel()->placeholder('No notes yet.'),
            ]),
            Section::make('Emails')->columns(2)->schema([
                $time('customer_emailed_at', 'Copy to the customer'),
                $time('studio_emailed_at', 'Alert to the studio'),
                $time('confirmation_emailed_at', 'Confirmation'),
                $time('created_at', 'Request received'),
                TextEntry::make('email_problem')->label('Problem')->color('danger')->columnSpanFull()
                    ->state(fn (BookingRequest $record): array => explode("\n", EmailProblem::plain((string) $record->email_error)))
                    ->listWithLineBreaks()
                    ->visible(fn (BookingRequest $record): bool => $record->email_error !== null),
                TextEntry::make('email_error')->label('Exact error, for whoever looks after the website')->columnSpanFull()
                    ->visible(fn (BookingRequest $record): bool => $record->email_error !== null),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBookings::route('/'),
            'view' => ViewBooking::route('/{record}'),
        ];
    }
}
