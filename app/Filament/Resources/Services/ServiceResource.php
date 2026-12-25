<?php

namespace App\Filament\Resources\Services;

use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Models\Service;
use App\Support\Media;
use App\Support\Photo;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

/** The service pages. The order numbers set the menu; nothing needs dragging. */
class ServiceResource extends Resource
{
    /** Addresses the site already uses for something else. */
    public const array RESERVED_SLUGS = [
        'about', 'accessibility', 'admin', 'blog', 'book-now', 'build', 'category', 'contact', 'css', 'diy-blog', 'feed',
        'fonts', 'js', 'media', 'privacy-policy', 'search', 'storage', 'subscribe', 'unsubscribe', 'up',
    ];

    protected static ?string $model = Service::class;

    protected static ?string $slug = 'services';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $recordTitleAttribute = 'name';

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('parent.name')->label('Under')->placeholder('—'),
                TextColumn::make('price')->placeholder('Free quote'),
                TextColumn::make('sort_order')->label('Order')->sortable(),
            ])
            ->paginated(false)
            ->recordActionsColumnLabel('Actions')
            ->recordActions([
                EditAction::make()->extraAttributes(fn (Service $record): array => ['aria-label' => 'Edit service '.$record->name]),
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Service')->columns(2)->schema([
                self::text('name', 'Name in menus and cards')->required()->maxLength(100),
                TextInput::make('slug')->label('Address')->prefix('/')->suffix('/')->required()->maxLength(80)
                    ->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')
                    ->notIn(self::RESERVED_SLUGS)
                    ->unique(ignoreRecord: true)
                    ->rule(Rule::unique('posts', 'slug'))
                    // Changing an address breaks links and search results.
                    ->disabledOn('edit')
                    ->helperText('Small letters, digits and hyphens. It can’t be changed later.')
                    ->validationMessages(['not_in' => 'The site already uses this address.', 'unique' => 'The site already uses this address.']),
                Select::make('parent_id')->label('Listed under')->native()
                    ->relationship('parent', 'name', fn (Builder $query, ?Service $record): Builder => $query
                        ->whereNull('parent_id')
                        ->when($record, fn (Builder $query) => $query->whereKeyNot($record->getKey())))
                    ->placeholder('Nothing: a main service')
                    ->disabled(fn (?Service $record): bool => $record !== null && $record->children()->exists()),
                Select::make('template')->label('Page layout')->native()->required()->selectablePlaceholder(false)->default('sub')
                    ->options(['main' => 'Light, lists its sub-services', 'sub' => 'Dark, single service']),
                TextInput::make('sort_order')->label('Order in the menu')->numeric()->integer()->minValue(0)->maxValue(999)->required()->default(0),
                Toggle::make('on_home')->label('Show on the home page'),
            ]),
            Section::make('Top of the page')->schema([
                self::text('heading', 'Main heading (H1), naming the service and Winnipeg')->required(),
                self::text('tagline', 'Line under the heading'),
                self::long('intro', 'Introduction'),
                self::long('summary', 'Short text on service cards'),
                self::text('photo_path', 'Photo file')->maxLength(255)
                    ->helperText('Shown beside the heading. The file’s place inside the site’s public folder, such as images/work/headlight-work (no ending, for pictures made by the picture script) or images/work/photo.jpg. Empty shows no photo.')
                    ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                        if (filled($value) && Photo::find((string) $value) === null) {
                            $fail('There is no picture at this place in the public folder.');
                        }
                    }),
                self::long('photo_alt', 'Describe the photo')->maxLength(300)->requiredWith('photo_path')
                    ->helperText('What is in the photo, for people who can’t see it. Not a list of search words.'),
            ]),
            Section::make('Search results')->schema([
                self::text('seo_title', 'Title in search results and the browser tab'),
                self::long('description', 'Description')->maxLength(300),
            ]),
            Section::make('At a glance')->schema([
                self::text('duration', 'Time needed')->helperText('Empty shows "Ask us for an estimate".'),
                self::text('price', 'Price')->helperText('Empty shows "Free quote".'),
                self::list('included')->label('What’s included')->addActionLabel('Add an item')
                    ->simple(TextInput::make('item')->label('Included item')->required()->maxLength(255)),
            ]),
            Section::make('Features')->collapsed()->schema([
                self::text('blocks.features.heading', 'Heading'),
                self::long('blocks.features.text', 'Text under the heading'),
                self::list('features')->hiddenLabel()->addActionLabel('Add a feature')->schema([
                    self::text('title', 'Feature name')->required(),
                    self::long('text', 'What it does')->required(),
                ]),
            ]),
            Section::make('Questions and answers')->collapsed()->schema([
                self::text('blocks.faq.heading', 'Heading'),
                self::list('faqs')->hiddenLabel()->addActionLabel('Add a question')->schema([
                    self::text('question', 'Question')->required(),
                    self::long('answer', 'Answer')->required(),
                ]),
            ]),
            self::photos(),
            Section::make('Closing section and WhatsApp messages')->collapsed()->schema([
                self::text('blocks.closing.heading', 'Closing heading'),
                self::long('blocks.closing.text', 'Closing text'),
                self::text('blocks.children.heading', 'Heading over the sub-services'),
                self::long('blocks.children.text', 'Text over the sub-services'),
                self::text('whatsapp_messages.quote', 'WhatsApp message: ask for a quote'),
                self::text('whatsapp_messages.book', 'WhatsApp message: book'),
            ]),
        ]);
    }

    private static function photos(): Section
    {
        return Section::make('Photos')->collapsed()
            ->description(Media::canUpload()
                ? 'Real photos of the studio’s work. Describe each one for people who can’t see it.'
                : 'Photo uploads are off until file storage is set up for the site.')
            ->schema([
                self::text('blocks.gallery.heading', 'Heading'),
                self::long('blocks.gallery.text', 'Text under the heading'),
                self::list('gallery')->hiddenLabel()->addActionLabel('Add a photo')
                    ->addable(Media::canUpload())
                    ->schema([
                        FileUpload::make('file')->label('Photo')->required()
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
                        self::text('alt', 'Description of the photo')->required(),
                    ]),
            ]);
    }

    private static function text(string $name, string $label): TextInput
    {
        return TextInput::make($name)->label($label)->maxLength(255);
    }

    private static function long(string $name, string $label): Textarea
    {
        return Textarea::make($name)->label($label)->rows(3)->maxLength(2000);
    }

    /** A list reordered with buttons, so that nothing depends on dragging. */
    private static function list(string $name): Repeater
    {
        return Repeater::make($name)->defaultItems(0)->reorderableWithDragAndDrop(false)->reorderableWithButtons();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }
}
