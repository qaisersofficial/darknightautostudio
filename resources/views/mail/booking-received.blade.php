<x-mail.layout :title="$page->text('email.customer_subject', $values)" :settings="$settings">
    <p>{{ $page->text('email.customer_intro', $values) }}</p>
    @include('mail.details')
    <p>{{ $page->text('email.customer_next', $values) }}</p>
    <p>{{ $page->text('email.customer_link', $values) }}</p>
    <p><a href="{{ $booking->privateUrl() }}" style="display:inline-block;padding:12px 28px;border-radius:9999px;background:#bc5234;color:#ffffff;font-weight:bold;text-decoration:none;">{{ $page->text('email.customer_button', $values) }}</a></p>
    <p>{{ $page->text('email.customer_contact', $values) }}</p>
    <p>{{ $page->text('email.signoff', $values) }}</p>
</x-mail.layout>
