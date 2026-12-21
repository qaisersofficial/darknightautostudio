{{-- The compact sign-up form of the footer and the offer box. Errors are shown on the sign-up page it sends to. --}}
@props(['id', 'source', 'subscribe', 'small' => false])
<form class="mt-2" method="post" action="{{ App\Support\Link::to('subscribe') }}" novalidate data-booking-form>
    {{-- A trap for robots: hidden from people and screen readers, so only a robot fills it in. --}}
    <div class="trap">
        <label for="{{ $id }}-website">Leave this empty</label>
        <input id="{{ $id }}-website" name="website" type="text" tabindex="-1" autocomplete="off">
    </div>
    <input type="hidden" name="source" value="{{ $source }}">

    <label class="field-label" for="{{ $id }}-email">{{ $subscribe->block('footer.label') }}</label>
    <input class="field-input" id="{{ $id }}-email" name="email" type="email" autocomplete="email" spellcheck="false" maxlength="254" required>

    <label class="choice mt-3 items-start" for="{{ $id }}-consent">
        <input id="{{ $id }}-consent" name="consent" type="checkbox" value="1" required>
        <span>{{ $subscribe->block($small ? 'offer.consent' : 'footer.consent') }}</span>
    </label>

    <p class="mt-3">
        <button type="submit" class="button button-primary" data-sending="{{ $subscribe->block('form.sending') }}">{{ $subscribe->block($small ? 'offer.button' : 'footer.button') }}</button>
    </p>
</form>
