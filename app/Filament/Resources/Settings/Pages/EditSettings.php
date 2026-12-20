<?php

namespace App\Filament\Resources\Settings\Pages;

use App\Filament\Resources\Settings\SettingResource;
use App\Models\Setting;
use Filament\Resources\Pages\EditRecord;

class EditSettings extends EditRecord
{
    protected static string $resource = SettingResource::class;

    public function mount(int|string|null $record = null): void
    {
        parent::mount($record ?? Setting::query()->firstOrFail()->getKey());
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }
}
