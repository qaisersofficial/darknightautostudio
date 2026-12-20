<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')->label('View article')->color('gray')
                ->visible(fn (Post $record): bool => $record->is_published)
                ->url(fn (Post $record): string => $record->url()),
            DeleteAction::make()->modalDescription('Its page stops existing, and links to it will show "not found".'),
        ];
    }
}
