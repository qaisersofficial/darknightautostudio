<?php

namespace App\Filament\Resources\Settings;

use App\Filament\Resources\Settings\Pages\EditSettings;
use App\Models\Setting;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** The business details: one row, so one screen. */
class SettingResource extends Resource
{
    protected static ?string $model = Setting::class;

    protected static ?string $slug = 'settings';

    protected static ?string $modelLabel = 'business details';

    protected static ?string $pluralModelLabel = 'business details';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Business')->columns(2)->schema([
                self::text('business_name', 'Business name')->required(),
                self::text('hours', 'Opening hours'),
                self::text('phone', 'Phone')->type('tel')->required()->maxLength(30)
                    ->regex('/^\+?[\d\s().-]{10,}$/'),
                self::text('email', 'Public email')->email()->required(),
                self::text('street', 'Street')->required(),
                self::text('city', 'City')->required(),
                self::text('province', 'Province (two letters)')->required()->length(2),
                self::text('postal_code', 'Postal code')->required()->maxLength(7),
            ]),
            Section::make('Bookings and WhatsApp')->schema([
                self::text('booking_email', 'Inbox for booking alerts')->email()->maxLength(254)
                    ->helperText('Empty means the public email.'),
                self::text('whatsapp_number', 'WhatsApp number, digits only with the country code')->regex('/^\d{8,15}$/'),
                self::text('whatsapp_message', 'Message a WhatsApp chat starts with'),
            ]),
            Section::make('Offer box')->schema([
                Toggle::make('offer_panel_enabled')->label('Show the small offer box on the home page and blog')
                    ->helperText('A small box in the corner on larger screens, shown once to each visitor. Its words are under Pages, then Get Offers and News.'),
            ]),
            Section::make('Links')->schema([
                self::link('map_url', 'Map'),
                self::link('reviews_url', 'Google reviews'),
                self::link('facebook_url', 'Facebook'),
                self::link('instagram_url', 'Instagram'),
                self::link('tiktok_url', 'TikTok'),
            ]),
        ]);
    }

    private static function text(string $name, string $label): TextInput
    {
        return TextInput::make($name)->label($label)->maxLength(255);
    }

    private static function link(string $name, string $label): TextInput
    {
        return TextInput::make($name)->label($label)->url()->startsWith(['https://'])->maxLength(500);
    }

    public static function getPages(): array
    {
        return ['index' => EditSettings::route('/')];
    }
}
