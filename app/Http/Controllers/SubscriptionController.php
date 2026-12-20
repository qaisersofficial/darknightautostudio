<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The pages behind the links in an email. Opening a link changes nothing,
 * because mail scanners open links; only the button on the page does.
 */
class SubscriptionController extends Controller
{
    public function showConfirm(string $token): Response
    {
        return $this->confirmPage($this->find($token));
    }

    public function confirm(string $token): Response
    {
        $subscriber = $this->find($token);

        if ($subscriber->status === 'pending') {
            $subscriber->forceFill(['status' => 'confirmed', 'confirmed_at' => now(), 'unsubscribed_at' => null])->save();

            return $this->confirmPage($subscriber, done: true);
        }

        return $this->confirmPage($subscriber);
    }

    public function showUnsubscribe(string $token): Response
    {
        return $this->unsubscribePage($this->find($token));
    }

    /** Also the "one click" unsubscribe that mail programs send as a POST. */
    public function unsubscribe(Request $request, string $token): Response
    {
        $subscriber = $this->find($token);

        if ($subscriber->status !== 'unsubscribed') {
            $subscriber->forceFill(['status' => 'unsubscribed', 'unsubscribed_at' => now()])->save();
        }

        return $this->unsubscribePage($subscriber, done: true);
    }

    private function confirmPage(Subscriber $subscriber, bool $done = false): Response
    {
        return response()->view('subscribe.confirm', [
            'page' => $this->page(),
            'subscriber' => $subscriber,
            'done' => $done,
        ]);
    }

    private function unsubscribePage(Subscriber $subscriber, bool $done = false): Response
    {
        return response()->view('subscribe.unsubscribe', [
            'page' => $this->page(),
            'subscriber' => $subscriber,
            'done' => $done || $subscriber->status === 'unsubscribed',
        ]);
    }

    private function find(string $token): Subscriber
    {
        return Subscriber::findByToken($token) ?? abort(404);
    }

    private function page(): Page
    {
        return Page::query()->where('slug', 'subscribe')->firstOrFail();
    }
}
