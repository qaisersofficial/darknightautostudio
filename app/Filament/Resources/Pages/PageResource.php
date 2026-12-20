<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Page;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/** The fixed pages. Their addresses are part of the site, so none is added or removed. */
class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static ?string $slug = 'pages';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $recordTitleAttribute = 'heading';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->columns([
                TextColumn::make('heading')->searchable(),
                TextColumn::make('slug')->label('Address')->formatStateUsing(fn (string $state): string => $state === 'home' ? '/' : "/{$state}/"),
                TextColumn::make('updated_at')->label('Last changed')->date('M j, Y'),
            ])
            ->paginated(false)
            ->recordActionsColumnLabel('Actions')
            ->recordActions([
                EditAction::make()->extraAttributes(fn (Page $record): array => ['aria-label' => 'Edit page '.$record->heading]),
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Page')->schema([
                TextInput::make('heading')->label('Main heading (H1)')->required()->maxLength(255),
                TextInput::make('seo_title')->label('Title in search results and the browser tab')->required()->maxLength(255),
                Textarea::make('description')->label('Description in search results')->required()->maxLength(300)->rows(3),
                Textarea::make('lead')->label('Opening sentence')->rows(3),
                Textarea::make('body')->label('Body text')->rows(18)
                    ->helperText('Start a heading with "## ", a smaller one with "### ", and a list item with "- ". Links look like [words](https://example.com).')
                    // The page's one H1 is the main heading above.
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (preg_match('/^ {0,3}#(\s|$)|^=+\s*$/m', (string) $value) === 1) {
                            $fail('Start headings with "## ". The page already has its main heading.');
                        }
                    }),
            ]),
            Group::make()->schema(fn (?Page $record): array => $record === null ? [] : self::blockSections($record)),
        ]);
    }

    /**
     * One section of fields for each part of the page's short texts.
     *
     * @return list<Component>
     */
    private static function blockSections(Page $record): array
    {
        $sections = [];

        foreach (self::inPageOrder($record) as $section => $values) {
            $fields = [];

            foreach (Arr::dot((array) $values, "blocks.{$section}.") as $path => $value) {
                $label = Str::of(Str::after($path, "blocks.{$section}."))->replace('_', ' ')->replace('.', ' › ')->ucfirst()->toString();
                $field = mb_strlen((string) $value) > 70 ? Textarea::make($path)->rows(3) : TextInput::make($path);

                // A text the page shows now can be changed, not emptied.
                $fields[] = $field->label($label)->required(filled($value))->maxLength(2000);
            }

            $sections[] = Section::make(Str::of((string) $section)->replace('_', ' ')->ucfirst()->toString().' texts')
                ->description($section === 'email' ? 'Words starting with ":" are filled in when the email is sent.' : null)
                ->collapsed()
                ->schema($fields);
        }

        return $sections;
    }

    /**
     * The database doesn't keep the order of keys, so it comes from the content
     * the site started with.
     *
     * @return array<string, mixed>
     */
    private static function inPageOrder(Page $record): array
    {
        $shipped = collect(File::json(database_path('content/pages.json')))->firstWhere('slug', $record->slug)['blocks'] ?? [];
        $stored = $record->blocks ?? [];

        return array_replace_recursive(array_intersect_key($shipped, $stored), $stored);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
