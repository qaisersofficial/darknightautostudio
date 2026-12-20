<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Password;

/** Staff accounts. Your own name and password are changed under your profile. */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'staff';

    protected static ?string $modelLabel = 'staff account';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->searchable(),
                IconColumn::make('two_factor')->label('Two-factor on')->boolean()
                    ->state(fn (User $record): bool => $record->app_authentication_secret !== null),
            ])
            ->recordActionsColumnLabel('Actions')
            ->recordActions([
                EditAction::make()
                    ->hidden(fn (User $record): bool => self::isSelf($record))
                    ->extraAttributes(fn (User $record): array => ['aria-label' => 'Edit '.$record->name]),
                Action::make('resetTwoFactor')->label('Reset two-factor')->color('warning')
                    ->visible(fn (User $record): bool => ! self::isSelf($record) && $record->app_authentication_secret !== null)
                    ->requiresConfirmation()
                    ->modalDescription('For a lost phone. They set it up again at their next sign-in.')
                    ->action(function (User $record): void {
                        $record->app_authentication_recovery_codes = null;
                        $record->saveAppAuthenticationSecret(null);
                        Notification::make()->success()->title('Two-factor login was reset.')->send();
                    }),
                DeleteAction::make()
                    ->hidden(fn (User $record): bool => self::isSelf($record))
                    ->extraAttributes(fn (User $record): array => ['aria-label' => 'Delete '.$record->name]),
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('email')->email()->required()->maxLength(254)->unique(ignoreRecord: true),
            TextInput::make('password')->password()->revealable()->autocomplete('new-password')
                ->rule(Password::default())
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->helperText('At least '.User::PASSWORD_LENGTH.' characters. When editing, empty keeps the current one.'),
        ]);
    }

    private static function isSelf(User $record): bool
    {
        return $record->getKey() === auth()->id();
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
