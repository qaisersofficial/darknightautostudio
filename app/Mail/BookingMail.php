<?php

namespace App\Mail;

use App\Models\BookingRequest;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Mail\Mailable;

/** What every booking email needs: the request, the editable texts and the business details. */
abstract class BookingMail extends Mailable
{
    public function __construct(
        public BookingRequest $booking,
        public Page $page,
        public Setting $settings,
    ) {}

    /** @return array<string, string> the placeholders every text can use */
    protected function values(): array
    {
        $methods = $this->page->choices('contact_methods', BookingRequest::CONTACT_METHODS);

        return [
            'reference' => $this->booking->reference,
            'name' => $this->booking->name,
            'service' => $this->booking->service_name,
            'day' => $this->booking->preferred_date->format('l, F j, Y'),
            'method' => mb_strtolower($methods[$this->booking->contact_method] ?? $this->booking->contact_method),
            'phone' => $this->settings->phone,
        ];
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function data(array $extra = []): array
    {
        return [
            'booking' => $this->booking,
            'page' => $this->page,
            'settings' => $this->settings,
            'values' => $this->values(),
            'times' => $this->page->choices('times', BookingRequest::TIMES),
            'methods' => $this->page->choices('contact_methods', BookingRequest::CONTACT_METHODS),
        ] + $extra;
    }
}
