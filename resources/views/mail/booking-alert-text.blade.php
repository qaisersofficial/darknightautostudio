{!! $intro !!}

{!! $booking->name !!}
{!! $booking->email !!}
@if ($booking->phone)
{!! $booking->phone !!}
@endif

@include('mail.details-text')
@if ($booking->customer_request_message)

{!! $booking->customer_request_message !!}
@endif

{!! $page->text('email.studio_reply', $values) !!}: mailto:{!! $booking->email !!}
@if ($booking->phone)
{!! $page->text('email.studio_whatsapp', $values) !!}: https://wa.me/{!! $booking->internationalPhone() !!}
{!! $page->text('email.studio_call', ['phone' => $booking->phone] + $values) !!}: tel:+{!! $booking->internationalPhone() !!}
@endif
