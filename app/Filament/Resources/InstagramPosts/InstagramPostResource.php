<?php

namespace App\Filament\Resources\InstagramPosts;

use App\Filament\Resources\InstagramPosts\Pages\ManageInstagramPosts;
use App\Models\InstagramPost;
use App\Support\Photo;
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

/**
 * The studio's recent work, shown on the home page: a silent video and a poster
 * picture kept on this site (in public/), and a link to the Instagram post.
 * Typed in by hand: nothing is fetched from Instagram.
 */
class InstagramPostResource extends Resource
{
    protected static ?string $model = InstagramPost::class;

    protected static ?string $slug = 'instagram';

    protected static ?string $modelLabel = 'piece of recent work';

    protected static string|\UnitEnum|null $navigationGroup = 'Blog and marketing';

    protected static ?int $navigationSort = 12;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCamera;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')->searchable(),
                TextColumn::make('description')->limit(80)->wrap(),
                TextColumn::make('video_path')->label('Video file')->placeholder('None'),
                TextColumn::make('shortcode')->label('Instagram post code'),
                IconColumn::make('is_published')->label('Shown')->boolean(),
                TextColumn::make('sort_order')->label('Order'),
            ])
            ->recordActionsColumnLabel('Actions')
            ->recordActions([
                EditAction::make()->extraAttributes(fn (InstagramPost $record): array => ['aria-label' => 'Edit '.$record->title]),
                DeleteAction::make()->extraAttributes(fn (InstagramPost $record): array => ['aria-label' => 'Delete '.$record->title]),
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('title')->label('Short title')->required()->maxLength(255),
            TextInput::make('shortcode')->label('Instagram post address or code')->required()->maxLength(300)
                ->helperText('Paste the post’s address from Instagram, such as https://www.instagram.com/p/DZobgX5AZ81/')
                ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : InstagramPost::shortcodeFrom($state))
                ->dehydrateStateUsing(fn (string $state): string => InstagramPost::shortcodeFrom($state))
                ->rule(fn (?InstagramPost $record): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($record): void {
                    $code = InstagramPost::shortcodeFrom((string) $value);

                    if (preg_match('/^[A-Za-z0-9_-]{5,40}$/', $code) !== 1) {
                        $fail('Paste an Instagram post address, or just its code.');
                    } elseif (InstagramPost::query()->where('shortcode', $code)->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))->exists()) {
                        $fail('This post is already listed.');
                    }
                }),
            TextInput::make('caption')->label('Short caption')->maxLength(200)
                ->helperText('One line shown under the title.'),
            Textarea::make('description')->label('Describe what the video shows')->required()->rows(3)->maxLength(500)
                ->helperText('Shown beside the video, for people who can’t watch it. Say what happens in it.'),
            TextInput::make('video_path')->label('Video file')->maxLength(255)
                ->helperText('The file’s place inside the site’s public folder, such as video/work/foam-wash-pickup.mp4. Use a short MP4 with no sound.')
                ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                    if (filled($value) && ! Photo::exists((string) $value)) {
                        $fail('There is no file at this place in the public folder.');
                    }
                }),
            TextInput::make('image_path')->label('Poster picture file')->maxLength(255)
                ->helperText('Shown before the video plays. For example images/work/poster-foam-wash-pickup (no ending, for pictures made by the picture script) or images/work/photo.jpg.')
                ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                    if (filled($value) && Photo::find((string) $value) === null) {
                        $fail('There is no picture at this place in the public folder.');
                    }
                }),
            Textarea::make('alt_text')->label('Describe the poster picture')->rows(2)->maxLength(300)
                ->requiredWith('image_path')
                ->helperText('What is in the picture, for people who can’t see it. Not a list of search words.'),
            TextInput::make('sort_order')->label('Order')->numeric()->integer()->minValue(0)->maxValue(999)->required()->default(0),
            Toggle::make('is_published')->label('Show on the home page')->default(true),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageInstagramPosts::route('/')];
    }
}
