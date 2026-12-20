@php
    use App\Filament\Resources\Bookings\BookingResource;
    use App\Filament\Support\BookingLabels;
    use App\Http\Controllers\BookingController;
    use App\Support\AppointmentCheck;

    $local = fn ($time) => $time->copy()->timezone(BookingController::TIME_ZONE);
@endphp

<x-filament-panels::page>
    {{-- Filament's stylesheet holds only its own classes, so these are written here. --}}
    <style>
        .dk-todo h2 { font-size: 1.125rem; font-weight: 700; margin-bottom: .75rem; }
        .dk-todo h3 { font-size: 1rem; font-weight: 700; margin: 1rem 0 .5rem; }
        .dk-todo ul, .dk-todo ol { display: grid; gap: .5rem; }
        .dk-counts { grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr)); }
        .dk-todo a { display: block; min-height: 2.75rem; padding: .75rem 1rem; background: #fff; border: 1px solid #cbd5e1; border-radius: .75rem; color: #0f172a; overflow-wrap: anywhere; }
        .dk-todo a:hover { border-color: #9a3f26; }
        .dk-todo a:focus-visible { outline: 3px solid #9a3f26; outline-offset: 2px; }
        .dk-todo strong { color: #9a3f26; }
        .dk-todo span { display: block; }
        .dk-counts b { display: block; font-size: 1.5rem; }
        .dk-note { color: #475569; }
        .dk-warning { color: #92400e; font-weight: 700; }
    </style>

    <div class="dk-todo">
        <ul class="dk-counts" aria-label="Bookings by status">
            @foreach ($counts as $status => $total)
                <li>
                    <a href="{{ BookingResource::getUrl('index', ['tab' => $status]) }}">
                        <b>{{ $total }}</b> {{ BookingLabels::status($status) }}
                    </a>
                </li>
            @endforeach
        </ul>

        <section aria-labelledby="needs-action" style="margin-top: 2rem">
            <h2 id="needs-action">Needs action ({{ $queue->count() }})</h2>

            @if ($queue->isEmpty())
                <p class="dk-note">Nothing is waiting. Well done.</p>
            @else
                <p class="dk-note">The longest wait is first.</p>
                <ol>
                    @foreach ($queue as $item)
                        <li>
                            <a href="{{ BookingResource::getUrl('view', ['record' => $item['booking']]) }}">
                                <span><strong>{{ $item['booking']->reference }}</strong> {{ $item['booking']->name }}, {{ $item['booking']->service_name }}</span>
                                <span>{{ implode('. ', $item['reasons']) }}.</span>
                                <span class="dk-note">Waiting since {{ $local($item['since'])->format('D, M j, g:i a') }}. Asked for {{ $item['booking']->preferred_date->format('D, M j') }}, {{ $item['booking']->preferred_time }}.</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <section aria-labelledby="upcoming" style="margin-top: 2rem">
            <h2 id="upcoming">Coming up (Winnipeg time)</h2>

            @if (array_filter($days) === [])
                <p class="dk-note">No confirmed visits are coming up.</p>
            @endif

            @foreach ($days as $day => $bookings)
                @continue($bookings === [])

                <h3>{{ $day }}</h3>
                <ol>
                    @foreach ($bookings as $booking)
                        <li>
                            <a href="{{ BookingResource::getUrl('view', ['record' => $booking]) }}">
                                <span><strong>{{ $local($booking->confirmed_for)->format($day === 'Later' ? 'D, M j, g:i a' : 'g:i a') }}</strong> {{ $booking->name }}, {{ $booking->service_name }}</span>
                                <span class="dk-note">{{ $booking->reference }}@if ($booking->vehicle() !== ''), {{ $booking->vehicle() }}@endif</span>
                                @foreach (AppointmentCheck::for($booking) as $warning)
                                    <span class="dk-warning">Warning: {{ $warning }}</span>
                                @endforeach
                            </a>
                        </li>
                    @endforeach
                </ol>
            @endforeach
        </section>
    </div>
</x-filament-panels::page>
