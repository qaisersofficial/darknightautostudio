@foreach ([
    'reference' => $booking->reference,
    'service' => $booking->service_name,
    'day' => $booking->preferred_date->format('l, F j, Y'),
    'time' => $times[$booking->preferred_time] ?? $booking->preferred_time,
    'contact' => $methods[$booking->contact_method] ?? $booking->contact_method,
    'vehicle' => $booking->vehicle(),
    'message' => (string) $booking->message,
] as $key => $value)
@if ($value !== '')
{!! $page->block('request.labels.'.$key) !!}: {!! $value !!}
@endif
@endforeach
