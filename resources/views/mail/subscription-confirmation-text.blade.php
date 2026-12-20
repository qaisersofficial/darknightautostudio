{!! $page->block('email.confirm_intro') !!}

{!! $page->block('email.confirm_next') !!}

{!! $page->block('email.confirm_button') !!}:
{!! $subscriber->confirmUrl() !!}

{!! $page->block('email.unsubscribe_text') !!}
{!! $subscriber->unsubscribeUrl() !!}

{!! $page->block('email.signoff') !!}
