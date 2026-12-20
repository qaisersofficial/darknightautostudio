<?php

namespace App\Filament\Resources\Subscribers\Pages;

use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Models\Subscriber;
use App\Support\SubscriberCsv;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListSubscribers extends ListRecords
{
    protected static string $resource = SubscriberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Download CSV')->color('gray')->icon(Heroicon::OutlinedArrowDownTray)
                ->action(fn (): StreamedResponse => $this->export()),
        ];
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $counts = Subscriber::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $tabs = ['all' => Tab::make('All')->badge((int) $counts->sum())];

        foreach (SubscriberResource::LABELS as $status => $label) {
            $tabs[$status] = Tab::make($label)
                ->badge((int) ($counts[$status] ?? 0))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', $status));
        }

        return $tabs;
    }

    /** The rows the list is showing now, after its tab, search and filters. */
    private function export(): StreamedResponse
    {
        /** @var iterable<Subscriber> $subscribers */
        $subscribers = $this->getFilteredSortedTableQuery()?->get() ?? [];
        $csv = SubscriberCsv::write($subscribers);
        $name = 'subscribers-'.now('America/Winnipeg')->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($csv): void {
            echo $csv;
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
