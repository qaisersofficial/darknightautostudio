<?php

namespace App\Http\Controllers;

use App\Models\AccessibilityFeedback;
use App\Models\Page;
use App\Models\Setting;
use App\Support\FormGuard;
use App\Support\Link;
use App\Support\MarketingMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;

/**
 * The accessibility statement, with a form to report a problem or ask for
 * another format. Every message is kept, with what the studio did about it.
 */
class AccessibilityController extends Controller
{
    public function show(Request $request): Response
    {
        return $this->page(sent: $request->query('sent') === '1');
    }

    public function store(Request $request, MarketingMailer $mailer): Response|RedirectResponse
    {
        $page = Page::query()->where('slug', 'accessibility')->firstOrFail();
        $guard = new FormGuard('feedback', perVisitor: 5, perVisitorDay: 15, everyoneDay: 30);
        $input = array_map(
            fn (mixed $value): mixed => is_string($value) ? trim($value) : $value,
            $request->only(['name', 'contact', 'message', 'consent']),
        );

        if ($wait = $guard->wait($request)) {
            return $this->page($input, new MessageBag(['form' => $page->text('feedback.errors.form.too_many', ['minutes' => (string) $wait])]), 429);
        }

        if (filled($request->input('website'))) {
            $guard->count($request);
            Log::notice('Accessibility form: trap field filled in.', ['ip' => $request->ip()]);

            return $this->page($input, new MessageBag(['form' => $page->block('feedback.errors.form.trap')]), 422);
        }

        $validator = Validator::make($input, [
            'name' => ['nullable', 'string', 'max:100'],
            'contact' => ['nullable', 'string', 'max:200'],
            'message' => ['bail', 'required', 'string', 'max:2000'],
            'consent' => ['accepted'],
        ], Arr::dot($page->blocks['feedback']['errors'] ?? []));

        if ($validator->fails()) {
            return $this->page($input, $validator->errors(), 422);
        }

        $guard->count($request);
        $data = $validator->validated();

        $feedback = AccessibilityFeedback::create([
            'name' => blank($data['name'] ?? null) ? null : $data['name'],
            'contact' => blank($data['contact'] ?? null) ? null : $data['contact'],
            'message' => $data['message'],
        ]);

        $mailer->alertStudio($feedback);

        return new RedirectResponse(Link::to('accessibility').'?sent=1#feedback', 303);
    }

    /** @param  array<string, mixed>  $old */
    private function page(array $old = [], ?MessageBag $errors = null, int $status = 200, bool $sent = false): Response
    {
        $page = Page::query()->where('slug', 'accessibility')->firstOrFail();

        return response()->view('pages.accessibility', [
            'page' => $page,
            'settings' => Setting::current(),
            'services' => collect(),
            'old' => $old,
            'errors' => $errors ?? new MessageBag,
            'sent' => $sent,
        ], $status);
    }
}
