<?php

namespace App\Filament\Resources\Bookings;

use App\Filament\Resources\Bookings\Pages\CreateBooking;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Support\BookingLabels;
use App\Filament\Support\EmailProblem;
use App\Http\Controllers\BookingController;
use App\Models\BookingRequest;
use App\Models\Service;
use App\Support\AppointmentCheck;
use App\Support\CalendarFile;
use BackedEnum;
use Closure;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/** Requests from the booking form, and bookings staff take by phone. */
class BookingResource extends Resource
{
    protected static ?string $model = BookingRequest::class;

    protected static ?string $slug = 'bookings';

    protected static ?string $modelLabel = 'booking';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $recordTitleAttribute = 'reference';

    public static function getNavigationBadge(): ?string
    {
        $new = BookingRequest::query()->where('status', 'new')->count();

        return $new === 0 ? null : (string) $new;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'New requests';
    }

    public static function form(Schema $schema): Schema
    {
        $hasEmail = fn (Get $get): bool => filled($get('email'));

        return $schema->columns(1)->components([
            Section::make('Customer')->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(100),
                Select::make('contact_method')->label('Prefers')->native()->required()->live()->default('call')
                    ->selectablePlaceholder(false)
                    ->options(['call' => 'Phone call', 'text' => 'Text message', 'whatsapp' => 'WhatsApp', 'email' => 'Email']),
                TextInput::make('phone')->tel()->maxLength(30)
                    ->required(fn (Get $get): bool => $get('contact_method') !== 'email'),
                TextInput::make('email')->email()->maxLength(254)->live(onBlur: true)
                    ->required(fn (Get $get): bool => $get('contact_method') === 'email')
                    ->helperText('Leave empty if they have none.'),
            ]),
            Section::make('Visit')->columns(2)->schema([
                Select::make('service_id')->label('Service')->native()->placeholder('Not sure yet')
                    ->options(fn (): array => Service::query()->orderBy('name')->pluck('name', 'id')->all()),
                DatePicker::make('preferred_date')->label('Day they asked for')->required()
                    ->default(fn (): string => now(BookingController::TIME_ZONE)->toDateString()),
                Select::make('preferred_time')->label('Time they asked for')->native()->required()->default('flexible')
                    ->selectablePlaceholder(false)
                    ->options(['morning' => 'Morning', 'afternoon' => 'Afternoon', 'evening' => 'Evening', 'flexible' => 'Flexible']),
                DateTimePicker::make('confirmed_for')->label('Confirmed date and time (Winnipeg)')
                    ->timezone(BookingController::TIME_ZONE)->seconds(false)->live(onBlur: true)
                    ->helperText('Fill in only if the time is already agreed.')
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (Carbon::parse((string) $value, BookingController::TIME_ZONE)->isPast()) {
                            $fail('Choose a time that hasn’t passed yet.');
                        }
                    }),
                Select::make('confirmed_minutes')->label('Expected length')->native()->required()
                    ->selectablePlaceholder(false)->default(CalendarFile::DEFAULT_MINUTES)
                    ->options(self::lengths()),
                TextInput::make('vehicle_year')->label('Vehicle year')->maxLength(4),
                TextInput::make('vehicle_make')->label('Vehicle make')->maxLength(60),
                TextInput::make('vehicle_model')->label('Vehicle model')->maxLength(60),
                Textarea::make('message')->label('What they need')->maxLength(2000)->columnSpanFull(),
                Textarea::make('staff_notes')->label('Staff notes')->maxLength(5000)->columnSpanFull(),
            ]),
            Checkbox::make('send_copy')->label('Email them a copy of the request')
                ->visible(fn (Get $get): bool => $hasEmail($get) && blank($get('confirmed_for'))),
            Checkbox::make('consent')->label('The customer agreed that we keep these details to arrange the visit')
                ->accepted(),
        ]);
    }

    /** @return array<int, string> expected lengths of a visit, by minutes */
    public static function lengths(): array
    {
        return [60 => '1 hour', 120 => '2 hours', 180 => '3 hours', 240 => '4 hours', 360 => '6 hours', 480 => '8 hours'];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Name, phone, email…')
            ->columns([
                TextColumn::make('reference')->searchable(),
                TextColumn::make('name')->searchable(['name', 'email', 'phone', 'vehicle_make', 'vehicle_model'])->sortable(),
                TextColumn::make('service_name')->label('Service'),
                TextColumn::make('preferred_date')->label('Preferred day')->date('D, M j, Y')->sortable(),
                TextColumn::make('confirmed_for')->label('Confirmed time')->placeholder('—')
                    ->dateTime('D, M j, g:i a', BookingController::TIME_ZONE)->sortable(),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state): string => BookingLabels::status($state))
                    ->color(fn (string $state): string => BookingLabels::colour($state)),
                TextColumn::make('attention')->label('Needs attention')->wrap()
                    ->state(fn (BookingRequest $record): string => implode(', ', array_filter([
                        $record->email_error !== null ? 'Email not sent' : null,
                        $record->customer_request !== null ? 'Customer asked to '.$record->customer_request : null,
                    ]))),
                TextColumn::make('created_at')->label('Received')
                    ->dateTime('M j, g:i a', BookingController::TIME_ZONE)->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('service_name')->label('Service')->native()
                    ->options(fn (): array => BookingRequest::query()->distinct()->orderBy('service_name')->pluck('service_name', 'service_name')->all()),
                SelectFilter::make('source')->label('Taken by')->native()->options(['web' => 'Website', 'phone' => 'Phone']),
                Filter::make('preferred_date')
                    ->schema([
                        DatePicker::make('from')->label('Preferred day from'),
                        DatePicker::make('until')->label('Preferred day until'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $day): Builder => $query->whereDate('preferred_date', '>=', $day))
                        ->when($data['until'] ?? null, fn (Builder $query, string $day): Builder => $query->whereDate('preferred_date', '<=', $day))),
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
            Section::make('Same customer')
                ->description('Other bookings with this email address or phone number.')
                ->visible(fn (BookingRequest $record): bool => $record->others()->isNotEmpty())
                ->schema([
                    TextEntry::make('history')->hiddenLabel()->listWithLineBreaks()
                        ->state(fn (BookingRequest $record): array => $record->others()->pluck('id')->all())
                        ->formatStateUsing(function (int $state, BookingRequest $record): string {
                            $other = $record->others()->firstWhere('id', $state);

                            return $other === null ? '' : implode(' · ', [
                                $other->reference, $other->preferred_date->format('M j, Y'),
                                $other->service_name, BookingLabels::status($other->status),
                            ]);
                        })
                        ->url(fn (int $state): string => self::getUrl('view', ['record' => $state]))
                        ->color('primary'),
                ]),
            Section::make('Staff notes')->schema([
                TextEntry::make('staff_notes')->hiddenLabel()->placeholder('No notes yet.'),
            ]),
            Section::make('Emails')->columns(2)->schema([
                $time('customer_emailed_at', 'Copy to the customer'),
                $time('studio_emailed_at', 'Alert to the studio'),
                $time('confirmation_emailed_at', 'Confirmation'),
                $time('created_at', 'Request received'),
                TextEntry::make('source')->label('Taken by')->formatStateUsing(fn (string $state): string => $state === 'phone' ? 'Phone' : 'Website'),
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
            'create' => CreateBooking::route('/create'),
            'view' => ViewBooking::route('/{record}'),
        ];
    }
}
