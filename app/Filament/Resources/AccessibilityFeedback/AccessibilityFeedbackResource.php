<?php

namespace App\Filament\Resources\AccessibilityFeedback;

use App\Filament\Resources\AccessibilityFeedback\Pages\ManageAccessibilityFeedback;
use App\Models\AccessibilityFeedback;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/** Messages from the accessibility page, and a record of what was done about each. */
class AccessibilityFeedbackResource extends Resource
{
    protected static ?string $model = AccessibilityFeedback::class;

    protected static ?string $slug = 'accessibility-feedback';

    protected static ?string $modelLabel = 'accessibility message';

    protected static ?string $pluralModelLabel = 'accessibility feedback';

    protected static string|\UnitEnum|null $navigationGroup = 'Blog and marketing';

    protected static ?int $navigationSort = 14;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    public static function getNavigationBadge(): ?string
    {
        $open = AccessibilityFeedback::query()->where('is_handled', false)->count();

        return $open === 0 ? null : (string) $open;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Messages with no action recorded';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Received')->dateTime('M j, Y g:i a', 'America/Winnipeg')->sortable(),
                TextColumn::make('name')->placeholder('—')->searchable(),
                TextColumn::make('contact')->placeholder('—')->searchable(),
                TextColumn::make('message')->limit(80)->wrap()->searchable(),
                IconColumn::make('is_handled')->label('Dealt with')->boolean(),
                TextColumn::make('email_error')->label('Email problem')->limit(40)->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_handled')->label('Dealt with')->native(),
            ])
            ->recordActionsColumnLabel('Actions')
            ->recordActions([
                EditAction::make()->label('Open and record action')
                    ->extraAttributes(fn (AccessibilityFeedback $record): array => ['aria-label' => 'Open the message from '.($record->name ?: 'an unnamed visitor').' of '.$record->created_at->format('M j')]),
                DeleteAction::make()->label('Delete')
                    ->modalDescription('The Manitoba standard asks for a record of feedback, so delete only when the law or the person requires it.')
                    ->extraAttributes(fn (AccessibilityFeedback $record): array => ['aria-label' => 'Delete the message of '.$record->created_at->format('M j')]),
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->disabled()->dehydrated(false),
            TextInput::make('contact')->label('How to reach them')->disabled()->dehydrated(false),
            Textarea::make('message')->rows(6)->disabled()->dehydrated(false),
            Textarea::make('action_taken')->label('What we did about it')->rows(4)->maxLength(2000)
                ->required(fn (Get $get): bool => (bool) $get('is_handled'))
                ->helperText('For example: replied by email with the price list as a PDF.'),
            Toggle::make('is_handled')->label('Dealt with'),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAccessibilityFeedback::route('/')];
    }
}
