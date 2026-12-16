<x-mail.layout :title="$intro" :settings="$settings">
    <p>{{ $intro }}</p>
    <p><strong>{{ $booking->name }}</strong><br>{{ $booking->email }}@if ($booking->phone)<br>{{ $booking->phone }}@endif</p>
    @include('mail.details')
    @if ($booking->customer_request_message)
        <p style="white-space:pre-line;border-left:4px solid #bc5234;padding-left:12px;">{{ $booking->customer_request_message }}</p>
    @endif
    <p>
        <a href="mailto:{{ $booking->email }}?subject={{ rawurlencode($booking->reference) }}" style="color:#bc5234;">{{ $page->text('email.studio_reply', $values) }}</a>
        @if ($booking->phone)
            &nbsp;|&nbsp; <a href="https://wa.me/{{ $booking->internationalPhone() }}" style="color:#bc5234;">{{ $page->text('email.studio_whatsapp', $values) }}</a>
            &nbsp;|&nbsp; <a href="tel:+{{ $booking->internationalPhone() }}" style="color:#bc5234;">{{ $page->text('email.studio_call', ['phone' => $booking->phone] + $values) }}</a>
        @endif
    </p>
</x-mail.layout>
