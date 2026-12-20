<?php

namespace App\Filament\Pages;

use App\Models\BookingRequest;
use App\Support\BookingQueue;
use BackedEnum;
use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;

/** The first screen staff see: what to do next, and who is coming. */
class ToDo extends Dashboard
{
    protected static ?string $title = 'To do';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected string $view = 'filament.to-do';

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $counts = BookingRequest::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'queue' => BookingQueue::needsAction(),
            'days' => BookingQueue::upcoming(),
            'counts' => [
                'new' => (int) ($counts['new'] ?? 0),
                'confirmed' => (int) ($counts['confirmed'] ?? 0),
                'completed' => (int) ($counts['completed'] ?? 0),
                'no_show' => (int) ($counts['no_show'] ?? 0),
            ],
        ];
    }
}
