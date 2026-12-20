<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Subscriber;
use App\Support\FormGuard;
use App\Support\Link;
use App\Support\MarketingMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;

/**
 * Asks for an email address to send offers and news to. A new address is only
 * "pending": it is subscribed once its owner presses the button in the email.
 * Public pages have no session, so a form with errors is shown again straight
 * from this request, with what was typed.
 */
class SubscribeController extends Controller
{
    /** A confirmation email is not sent again within this many minutes. */
    private const int RESEND_AFTER_MINUTES = 10;

    public function create(Request $request): Response
    {
        return $this->form(['source' => 'page'], sent: $request->query('sent') === '1');
    }

    public function store(Request $request, MarketingMailer $mailer): Response|RedirectResponse
    {
        $page = $this->page();
        $guard = $this->guard();
        $input = array_map(
            fn (mixed $value): mixed => is_string($value) ? trim($value) : $value,
            $request->only(['email', 'consent', 'source']),
        );
        $input['source'] = in_array($input['source'] ?? null, Subscriber::SOURCES, true) ? $input['source'] : 'page';

        if ($wait = $guard->wait($request)) {
            return $this->formWithMessage($input, $page->text('errors.form.too_many', ['minutes' => (string) $wait]), 429);
        }

        // People never see the trap field, so only a robot fills it in.
        if (filled($request->input('website'))) {
            $guard->count($request);
            Log::notice('Sign-up form: trap field filled in.', ['ip' => $request->ip()]);

            return $this->formWithMessage($input, $page->block('errors.form.trap'), 422);
        }

        $validator = Validator::make($input, [
            'email' => ['bail', 'required', 'string', 'max:254', 'email:rfc'],
            'consent' => ['accepted'],
        ], Arr::dot($page->blocks['errors'] ?? []));

        if ($validator->fails()) {
            return $this->form($input, $validator->errors(), 422);
        }

        $guard->count($request);
        $subscriber = $this->save(mb_strtolower($validator->validated()['email']), $input['source']);

        if ($subscriber !== null) {
            $mailer->sendConfirmation($subscriber);
        }

        // The same answer whatever happened, so the form can't be used to find
        // out who is subscribed. A plain path: redirect() would strip the slash.
        return new RedirectResponse(Link::to('subscribe').'?sent=1', 303);
    }

    /**
     * Saves the address as pending.
     *
     * @return Subscriber|null the subscriber to send a confirmation to, or null if no email is needed
     */
    private function save(string $email, string $source): ?Subscriber
    {
        return DB::transaction(function () use ($email, $source): ?Subscriber {
            // Sign-ups for one address wait for each other here.
            DB::select('select pg_advisory_xact_lock(?)', [crc32('subscribe:'.$email)]);

            $subscriber = Subscriber::query()->where('email', $email)->first();

            if ($subscriber === null) {
                $token = Subscriber::newToken();

                return Subscriber::create([
                    'email' => $email,
                    'source' => $source,
                    'token' => $token,
                    'token_hash' => Subscriber::hashToken($token),
                    'consented_at' => now(),
                ]);
            }

            if ($subscriber->status === 'confirmed') {
                return null;
            }

            if ($subscriber->status === 'unsubscribed') {
                // They asked again, so this is new consent.
                $subscriber->renewToken();
                $subscriber->forceFill([
                    'status' => 'pending', 'source' => $source, 'consented_at' => now(), 'unsubscribed_at' => null,
                    'confirmed_at' => null, 'confirmation_sent_at' => null,
                ])->save();

                return $subscriber;
            }

            $recent = $subscriber->confirmation_sent_at?->gt(now()->subMinutes(self::RESEND_AFTER_MINUTES));

            return $recent === true ? null : $subscriber;
        });
    }

    private function guard(): FormGuard
    {
        // A day's overall cap well under Gmail's sending limit, which bookings share.
        return new FormGuard('subscribe', perVisitor: 5, perVisitorDay: 15, everyoneDay: 40);
    }

    /** @param  array<string, mixed>  $old */
    private function formWithMessage(array $old, string $message, int $status): Response
    {
        return $this->form($old, new MessageBag(['form' => $message]), $status);
    }

    /** @param  array<string, mixed>  $old */
    private function form(array $old = [], ?MessageBag $errors = null, int $status = 200, bool $sent = false): Response
    {
        return response()->view('subscribe.create', [
            'page' => $this->page(),
            'old' => $old,
            'errors' => $errors ?? new MessageBag,
            'sent' => $sent,
        ], $status);
    }

    private function page(): Page
    {
        return once(fn (): Page => Page::query()->where('slug', 'subscribe')->firstOrFail());
    }
}
