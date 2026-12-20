<?php

namespace App\Filament\Resources\Posts;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Services\ServiceResource;
use App\Models\Post;
use App\Support\Media;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rule;

/** The "DIY Blogs" articles. Each is a page at the top level, like a service. */
class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static ?string $slug = 'posts';

    protected static ?string $modelLabel = 'article';

    protected static ?string $navigationLabel = 'Blog articles';

    protected static string|\UnitEnum|null $navigationGroup = 'Blog and marketing';

    protected static ?int $navigationSort = 10;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?string $recordTitleAttribute = 'title';

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('title')->searchable()->sortable()->wrap(),
                TextColumn::make('category.name')->label('Category')->placeholder('—'),
                TextColumn::make('published_at')->label('Date')->dateTime('M j, Y', 'America/Winnipeg')->sortable(),
                IconColumn::make('is_published')->label('Shown')->boolean(),
            ])
            ->filters([
                SelectFilter::make('category_id')->label('Category')->relationship('category', 'name')->native(),
                TernaryFilter::make('is_published')->label('Shown on the site')->native(),
            ])
            ->recordActionsColumnLabel('Actions')
            ->recordActions([
                EditAction::make()->extraAttributes(fn (Post $record): array => ['aria-label' => 'Edit article '.$record->title]),
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Article')->columns(2)->schema([
                TextInput::make('title')->label('Name in lists and links')->required()->maxLength(255),
                TextInput::make('slug')->label('Address')->prefix('/')->suffix('/')->required()->maxLength(120)
                    ->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')
                    ->notIn([...ServiceResource::RESERVED_SLUGS, 'subscribe', 'unsubscribe', 'diy-blog'])
                    ->unique(ignoreRecord: true)
                    ->rule(Rule::unique('services', 'slug'))
                    // Changing an address breaks links and search results.
                    ->disabledOn('edit')
                    ->helperText('Small letters, digits and hyphens. It can’t be changed later.')
                    ->validationMessages(['not_in' => 'The site already uses this address.', 'unique' => 'The site already uses this address.']),
                Select::make('category_id')->label('Category')->native()->relationship('category', 'name')->placeholder('None'),
                DateTimePicker::make('published_at')->label('Date shown')->seconds(false)->timezone('America/Winnipeg')->default(now()),
                Toggle::make('is_published')->label('Show on the site')
                    ->helperText('Off keeps the article hidden: its address shows “not found”.'),
            ]),
            Section::make('Top of the page')->schema([
                TextInput::make('heading')->label('Main heading (H1)')->required()->maxLength(255),
                Textarea::make('excerpt')->label('Short text in lists')->rows(3)->maxLength(500)
                    ->helperText('Empty uses the description below.'),
            ]),
            Section::make('Search results')->schema([
                TextInput::make('seo_title')->label('Title in search results and the browser tab')->required()->maxLength(255),
                Textarea::make('description')->label('Description')->required()->maxLength(300)->rows(3),
            ]),
            Section::make('Text')->schema([
                Textarea::make('body')->label('Article text')->rows(24)
                    ->helperText('Start a heading with "## ", a smaller one with "### ", and a list item with "- ". Links look like [words](https://example.com). A table is lines of cells between bars, with a second line of "| --- | --- |" under the headings.')
                    // The page's one H1 is the main heading above.
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (preg_match('/^ {0,3}#(\s|$)|^=+\s*$/m', (string) $value) === 1) {
                            $fail('Start headings with "## ". The page already has its main heading.');
                        }
                    }),
            ]),
            Section::make('Photo')->collapsed()
                ->description('Describe the photo for people who can’t see it. An uploaded photo is used before an address.')
                ->schema([
                    FileUpload::make('image')->label('Photo')
                        ->visible(Media::canUpload())
                        ->disk(Media::DISK)->directory('gallery')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(5120)
                        ->automaticallyResizeImagesMode('contain')
                        ->automaticallyResizeImagesToWidth('1600')
                        ->automaticallyResizeImagesToHeight('1600')
                        ->automaticallyUpscaleImagesWhenResizing(false)
                        ->fetchFileInformation(false)
                        ->getUploadedFileUsing(fn (string $file): array => [
                            'name' => basename($file), 'size' => 0, 'type' => null, 'url' => Media::url($file),
                        ]),
                    TextInput::make('image_url')->label('Or a photo’s web address')->url()->startsWith(['https://'])->maxLength(500),
                    TextInput::make('image_alt')->label('Description of the photo')->maxLength(255)
                        ->required(fn (Get $get): bool => filled($get('image')) || filled($get('image_url'))),
                ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }
}
