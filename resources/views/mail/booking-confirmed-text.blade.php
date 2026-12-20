{!! $page->text('email.confirmed_intro', $values) !!}

{!! $page->text('email.confirmed_calendar', $values) !!}

@include('mail.details-text')

{!! $page->text('email.customer_link', $values) !!}
{!! $booking->privateUrl() !!}

{!! $page->text('email.customer_contact', $values) !!}

{!! $page->text('email.signoff', $values) !!}
