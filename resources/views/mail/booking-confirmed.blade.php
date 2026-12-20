<x-mail.layout :title="$page->text('email.confirmed_subject', $values)" :settings="$settings">
    <p>{{ $page->text('email.confirmed_intro', $values) }}</p>
    <p>{{ $page->text('email.confirmed_calendar', $values) }}</p>
    @include('mail.details')
    <p>{{ $page->text('email.customer_link', $values) }}</p>
    <p><a href="{{ $booking->privateUrl() }}" style="display:inline-block;padding:12px 28px;border-radius:9999px;background:#bc5234;color:#ffffff;font-weight:bold;text-decoration:none;">{{ $page->text('email.customer_button', $values) }}</a></p>
    <p>{{ $page->text('email.customer_contact', $values) }}</p>
    <p>{{ $page->text('email.signoff', $values) }}</p>
</x-mail.layout>
