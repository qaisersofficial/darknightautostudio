<x-mail.layout :title="$page->block('email.subject')" :settings="$settings">
    <p>{{ $page->block('email.intro') }}</p>
    <p><strong>{{ $feedback->name ?: '—' }}</strong><br>{{ $feedback->contact ?: '—' }}</p>
    <p style="white-space:pre-wrap;">{{ $feedback->message }}</p>
</x-mail.layout>
