{{-- The request's answers, shared by the customer's and the studio's emails. --}}
<table role="presentation" style="border-collapse:collapse;width:100%;margin:16px 0;">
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
            <tr>
                <th scope="row" style="text-align:left;vertical-align:top;padding:6px 12px 6px 0;border-bottom:1px solid #dddddd;width:35%;">{{ $page->block('request.labels.'.$key) }}</th>
                <td style="padding:6px 0;border-bottom:1px solid #dddddd;white-space:pre-line;">{{ $value }}</td>
            </tr>
        @endif
    @endforeach
</table>
