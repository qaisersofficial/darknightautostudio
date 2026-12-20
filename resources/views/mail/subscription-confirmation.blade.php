<x-mail.layout :title="$page->block('email.confirm_subject')" :settings="$settings">
    <p>{{ $page->block('email.confirm_intro') }}</p>
    <p>{{ $page->block('email.confirm_next') }}</p>
    <p><a href="{{ $subscriber->confirmUrl() }}" style="display:inline-block;padding:12px 28px;border-radius:9999px;background:#bc5234;color:#ffffff;font-weight:bold;text-decoration:none;">{{ $page->block('email.confirm_button') }}</a></p>
    <p>{{ $page->block('email.unsubscribe_text') }} <a href="{{ $subscriber->unsubscribeUrl() }}" style="color:#bc5234;">{{ $subscriber->unsubscribeUrl() }}</a></p>
    <p>{{ $page->block('email.signoff') }}</p>
</x-mail.layout>
