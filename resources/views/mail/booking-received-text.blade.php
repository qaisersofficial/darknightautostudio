{!! $page->text('email.customer_intro', $values) !!}

@include('mail.details-text')

{!! $page->text('email.customer_next', $values) !!}

{!! $page->text('email.customer_link', $values) !!}
{!! $booking->privateUrl() !!}

{!! $page->text('email.customer_contact', $values) !!}

{!! $page->text('email.signoff', $values) !!}
