<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Support\BookingLabels;
use App\Http\Controllers\BookingController;
use App\Models\BookingRequest;
use App\Support\BookingCsv;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Add a booking'),
            Action::make('export')->label('Download CSV')->color('gray')->icon(Heroicon::OutlinedArrowDownTray)
                ->action(fn (): StreamedResponse => $this->export()),
        ];
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $counts = BookingRequest::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $tabs = ['all' => Tab::make('All')->badge((int) $counts->sum())];

        foreach (BookingLabels::statuses() as $status => $label) {
            $tabs[$status] = Tab::make($label)
                ->badge((int) ($counts[$status] ?? 0))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', $status));
        }

        return $tabs;
    }

    /** The rows the list is showing now, after its tab, search and filters. */
    private function export(): StreamedResponse
    {
        /** @var iterable<BookingRequest> $bookings */
        $bookings = $this->getFilteredSortedTableQuery()?->get() ?? [];
        $csv = BookingCsv::write($bookings);
        $name = 'bookings-'.now(BookingController::TIME_ZONE)->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($csv): void {
            echo $csv;
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
