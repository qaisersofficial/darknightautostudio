<?php

namespace App\Filament\Resources\Subscribers;

use App\Filament\Resources\Subscribers\Pages\ListSubscribers;
use App\Models\Subscriber;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** People who signed up for offers and news. They sign themselves up, so none is added here. */
class SubscriberResource extends Resource
{
    public const array LABELS = ['pending' => 'Waiting to confirm', 'confirmed' => 'Subscribed', 'unsubscribed' => 'Unsubscribed'];

    protected static ?string $model = Subscriber::class;

    protected static ?string $slug = 'subscribers';

    protected static string|\UnitEnum|null $navigationGroup = 'Blog and marketing';

    protected static ?int $navigationSort = 13;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?string $recordTitleAttribute = 'email';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('email')->searchable()->copyable(false),
                TextColumn::make('status')->badge()->formatStateUsing(fn (string $state): string => self::LABELS[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'confirmed' => 'success', 'unsubscribed' => 'gray', default => 'warning',
                    }),
                TextColumn::make('source')->label('Signed up at')->formatStateUsing(fn (string $state): string => match ($state) {
                    'offer' => 'Offer box', 'footer' => 'Page footer', default => 'Sign-up page',
                }),
                TextColumn::make('consented_at')->label('Agreed')->dateTime('M j, Y g:i a', 'America/Winnipeg')->sortable(),
                TextColumn::make('confirmed_at')->label('Confirmed')->dateTime('M j, Y g:i a', 'America/Winnipeg')->placeholder('—')->sortable(),
                TextColumn::make('email_error')->label('Email problem')->limit(40)->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(self::LABELS)->native(),
            ])
            ->recordActionsColumnLabel('Actions')
            ->recordActions([
                Action::make('unsubscribe')->label('Unsubscribe')->color('gray')
                    ->visible(fn (Subscriber $record): bool => $record->status !== 'unsubscribed')
                    ->requiresConfirmation()
                    ->modalDescription('Marks them as unsubscribed, for example because they asked by phone. They are not emailed.')
                    ->action(fn (Subscriber $record) => $record->forceFill(['status' => 'unsubscribed', 'unsubscribed_at' => now()])->save())
                    ->extraAttributes(fn (Subscriber $record): array => ['aria-label' => 'Unsubscribe '.$record->email]),
                DeleteAction::make()->label('Delete')
                    ->modalDescription('Removes the address completely, for example after a privacy request. They could sign up again later.')
                    ->extraAttributes(fn (Subscriber $record): array => ['aria-label' => 'Delete '.$record->email]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListSubscribers::route('/')];
    }
}
