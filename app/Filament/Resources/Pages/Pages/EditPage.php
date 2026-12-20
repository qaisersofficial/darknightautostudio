<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    /**
     * Keeps any short text that the form has no field for.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Page $page */
        $page = $this->getRecord();
        // A page without short texts keeps none, rather than an empty list.
        $data['blocks'] = array_replace_recursive($page->blocks ?? [], $data['blocks'] ?? []) ?: null;

        return $data;
    }
}
