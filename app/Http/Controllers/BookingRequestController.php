<?php

namespace App\Http\Controllers;

use App\Models\BookingRequest;
use App\Models\Page;
use App\Models\Setting;
use App\Support\BookingMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\Rule;

/**
 * The customer's private page for one request, reached by the link in their
 * email. Opening it changes nothing, because mail scanners open links; asking
 * to change or cancel needs the button on the page.
 */
class BookingRequestController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $booking = $this->find($token);

        return $this->page($booking, [
            'sent' => $request->query('sent') === '1',
            'asked' => $request->query('asked') === '1',
        ]);
    }

    public function update(Request $request, string $token, BookingMailer $mailer): Response|RedirectResponse
    {
        $booking = $this->find($token);
        $page = $this->content();
        $input = $request->only(['action', 'message']);

        if (! $booking->isOpen()) {
            return $this->page($booking, status: 409);
        }

        $key = 'booking-change:'.$booking->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));

            return $this->page($booking, ['old' => $input, 'errors' => new MessageBag([
                'form' => $page->text('errors.form.too_many', ['minutes' => (string) $minutes]),
            ])], 429);
        }

        $validator = Validator::make($input, [
            'action' => ['required', Rule::in(['change', 'cancel'])],
            'message' => ['nullable', 'required_if:action,change', 'string', 'max:2000'],
        ], Arr::dot($page->blocks['request']['errors'] ?? []));

        if ($validator->fails()) {
            return $this->page($booking, ['old' => $input, 'errors' => $validator->errors()], 422);
        }

        RateLimiter::hit($key, 86400);
        $data = $validator->validated();

        $booking->update([
            'customer_request' => $data['action'],
            'customer_request_message' => blank($data['message'] ?? null) ? null : trim($data['message']),
            'customer_requested_at' => now(),
        ]);

        $mailer->sendChangeRequest($booking);

        return new RedirectResponse($booking->privatePath().'?asked=1', 303);
    }

    private function find(string $token): BookingRequest
    {
        $booking = BookingRequest::findByToken($token);
        abort_if($booking === null, 404);

        return $booking;
    }

    /** @param  array<string, mixed>  $data */
    private function page(BookingRequest $booking, array $data = [], int $status = 200): Response
    {
        $response = response()->view('booking.show', $data + [
            'booking' => $booking,
            'page' => $this->content(),
            'settings' => Setting::current(),
            'sent' => false,
            'asked' => false,
            'old' => [],
            'errors' => new MessageBag,
        ], $status);

        // The address is a private key: never cache it, never pass it on to other sites.
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }

    private function content(): Page
    {
        return once(fn (): Page => Page::query()->where('slug', 'book-now')->firstOrFail());
    }
}
