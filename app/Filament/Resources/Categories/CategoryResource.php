<?php

namespace App\Filament\Resources\Categories;

use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Models\Category;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Groups of articles, each with its own page at /category/{address}/. */
class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static ?string $slug = 'categories';

    protected static string|\UnitEnum|null $navigationGroup = 'Blog and marketing';

    protected static ?int $navigationSort = 11;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?string $recordTitleAttribute = 'name';

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('slug')->label('Address')->formatStateUsing(fn (string $state): string => "/category/{$state}/"),
                TextColumn::make('posts_count')->label('Articles')->counts('posts'),
            ])
            ->paginated(false)
            ->recordActionsColumnLabel('Actions')
            ->recordActions([
                EditAction::make()->extraAttributes(fn (Category $record): array => ['aria-label' => 'Edit category '.$record->name]),
                DeleteAction::make()->extraAttributes(fn (Category $record): array => ['aria-label' => 'Delete category '.$record->name])
                    ->modalDescription('Its articles stay, with no category. Its page stops existing.'),
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->required()->maxLength(100),
            TextInput::make('slug')->label('Address')->prefix('/category/')->suffix('/')->required()->maxLength(80)
                ->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')->unique(ignoreRecord: true)
                ->disabledOn('edit')
                ->helperText('Small letters, digits and hyphens. It can’t be changed later.'),
            Textarea::make('description')->label('Description at the top of the page and in search results')
                ->rows(3)->maxLength(300),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCategories::route('/')];
    }
}
