<?php

namespace App\Filament\Resources\Reviews;

use App\Filament\Resources\Reviews\Pages\ManageReviews;
use App\Models\Review;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Reviews copied from Google, shown on the home page. */
class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static ?string $slug = 'reviews';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('author')->searchable(),
                TextColumn::make('body')->label('Review')->limit(80)->wrap(),
                IconColumn::make('is_published')->label('Shown')->boolean(),
                TextColumn::make('sort_order')->label('Order'),
            ])
            ->recordActionsColumnLabel('Actions')
            ->recordActions([
                EditAction::make()->extraAttributes(fn (Review $record): array => ['aria-label' => 'Edit the review by '.$record->author]),
                DeleteAction::make()->extraAttributes(fn (Review $record): array => ['aria-label' => 'Delete the review by '.$record->author]),
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('author')->label('Customer’s name')->required()->maxLength(255),
            Textarea::make('body')->label('Review')->required()->rows(5)->maxLength(2000),
            TextInput::make('sort_order')->label('Order')->numeric()->integer()->minValue(0)->maxValue(999)->required()->default(0),
            Toggle::make('is_published')->label('Show on the site')->default(true),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageReviews::route('/')];
    }
}
