<?php

namespace App\Http\Controllers;

use App\Models\BookingRequest;
use App\Models\Page;
use App\Models\Service;
use App\Models\Setting;
use App\Support\BookingMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\Rule;

/**
 * The booking form at /book-now/. Public pages have no session, so a form with
 * errors is shown again straight from this request, with what was typed.
 */
class BookingController extends Controller
{
    /** The studio's time zone: "today" for the date rules is Winnipeg's today. */
    public const string TIME_ZONE = 'America/Winnipeg';

    /** How far ahead a day can be asked for. */
    public const int DAYS_AHEAD = 90;

    /** The fields the form sends, so nothing else is kept. */
    private const array FIELDS = [
        'name', 'email', 'contact_method', 'phone', 'service', 'preferred_date', 'preferred_time',
        'vehicle_year', 'vehicle_make', 'vehicle_model', 'message', 'consent',
    ];

    /** The value of "Not sure yet" in the service list. */
    public const string NOT_SURE = 'not-sure';

    public function create(Request $request): Response
    {
        $chosen = $request->query('service');

        return $this->form(old: ['service' => is_string($chosen) ? $chosen : '']);
    }

    public function store(Request $request, BookingMailer $mailer): Response|RedirectResponse
    {
        $page = $this->page();
        $input = array_map(
            fn (mixed $value): mixed => is_string($value) ? trim($value) : $value,
            $request->only(self::FIELDS),
        );

        if ($wait = $this->tooManyRequests($request)) {
            return $this->formWithMessage($input, $page->text('errors.form.too_many', ['minutes' => (string) $wait]), 429);
        }

        // People never see the trap field, so only a robot fills it in.
        if (filled($request->input('website'))) {
            $this->countRequest($request);
            Log::notice('Booking form: trap field filled in.', ['ip' => $request->ip()]);

            return $this->formWithMessage($input, $page->text('errors.form.trap'), 422);
        }

        $validator = Validator::make($input, $this->rules(), Arr::dot($page->blocks['errors'] ?? []));

        if ($validator->fails()) {
            return $this->form($input, $validator->errors(), 422);
        }

        $this->countRequest($request);
        [$booking, $isNew] = $this->save($validator->validated());

        if ($isNew) {
            $mailer->sendNew($booking);
        }

        // A plain path: Laravel's redirect() would strip the ending slash.
        return new RedirectResponse($booking->privatePath().'?sent=1', 303);
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        $today = Carbon::now(self::TIME_ZONE)->startOfDay();

        return [
            'name' => ['bail', 'required', 'string', 'max:100'],
            'email' => ['bail', 'required', 'string', 'max:254', 'email:rfc'],
            'contact_method' => ['required', Rule::in(BookingRequest::CONTACT_METHODS)],
            'phone' => ['bail', 'nullable', 'required_unless:contact_method,email', 'string', 'max:30', 'regex:/^\+?[\d\s().-]*$/', function (string $attribute, mixed $value, \Closure $fail): void {
                $digits = strlen((string) preg_replace('/\D/', '', (string) $value));
                if ($digits < 10 || $digits > 15) {
                    $fail($this->page()->block('errors.phone.regex'));
                }
            }],
            'service' => ['required', Rule::in([...$this->serviceSlugs(), self::NOT_SURE])],
            'preferred_date' => [
                'bail', 'required', 'date_format:Y-m-d',
                'after_or_equal:'.$today->toDateString(),
                'before_or_equal:'.$today->copy()->addDays(self::DAYS_AHEAD)->toDateString(),
            ],
            'preferred_time' => ['required', Rule::in(BookingRequest::TIMES)],
            'vehicle_year' => ['bail', 'nullable', 'digits:4', 'integer', 'between:1900,'.($today->year + 1)],
            'vehicle_make' => ['nullable', 'string', 'max:60'],
            'vehicle_model' => ['nullable', 'string', 'max:60'],
            'message' => ['nullable', 'string', 'max:2000'],
            'consent' => ['accepted'],
        ];
    }

    /**
     * Saves the request. The same request sent twice within a few minutes, such
     * as by a double click, gives back the first one instead of a copy.
     *
     * @param  array<string, mixed>  $data
     * @return array{BookingRequest, bool} the request, and whether it is new
     */
    private function save(array $data): array
    {
        $service = $data['service'] === self::NOT_SURE
            ? null
            : Service::query()->where('slug', $data['service'])->first();
        $serviceName = $service === null ? $this->page()->block('fields.service.not_sure') : $service->name;

        return DB::transaction(function () use ($data, $service, $serviceName): array {
            $email = mb_strtolower($data['email']);

            // Requests from one address wait for each other here.
            DB::select('select pg_advisory_xact_lock(?)', [crc32('booking:'.$email)]);

            $existing = BookingRequest::query()
                ->whereRaw('lower(email) = ?', [$email])
                ->where('service_name', $serviceName)
                ->whereDate('preferred_date', $data['preferred_date'])
                ->where('preferred_time', $data['preferred_time'])
                ->where('created_at', '>=', now()->subMinutes(10))
                ->first();

            if ($existing !== null) {
                return [$existing, false];
            }

            $token = BookingRequest::newToken();

            $booking = BookingRequest::create([
                'reference' => BookingRequest::newReference(),
                'token' => $token,
                'token_hash' => BookingRequest::hashToken($token),
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => blank($data['phone'] ?? null) ? null : $data['phone'],
                'contact_method' => $data['contact_method'],
                'service_id' => $service?->id,
                'service_name' => $serviceName,
                'preferred_date' => $data['preferred_date'],
                'preferred_time' => $data['preferred_time'],
                'vehicle_year' => blank($data['vehicle_year'] ?? null) ? null : (string) $data['vehicle_year'],
                'vehicle_make' => blank($data['vehicle_make'] ?? null) ? null : $data['vehicle_make'],
                'vehicle_model' => blank($data['vehicle_model'] ?? null) ? null : $data['vehicle_model'],
                'message' => blank($data['message'] ?? null) ? null : $data['message'],
                'consented_at' => now(),
            ]);

            return [$booking, true];
        });
    }

    /**
     * Limits per visitor, plus an overall one that keeps a flood from using up
     * the free email allowance (100 a day).
     *
     * @return array<string, array{int, int}> key => [attempts, seconds]
     */
    private function limits(Request $request): array
    {
        $visitor = sha1((string) $request->ip());

        return [
            "booking:visitor:{$visitor}" => [5, 600],
            "booking:visitor-day:{$visitor}" => [20, 86400],
            'booking:everyone-day' => [45, 86400],
        ];
    }

    /** @return int|null minutes to wait, or null if the request may go ahead */
    private function tooManyRequests(Request $request): ?int
    {
        foreach ($this->limits($request) as $key => [$attempts]) {
            if (RateLimiter::tooManyAttempts($key, $attempts)) {
                return max(1, (int) ceil(RateLimiter::availableIn($key) / 60));
            }
        }

        return null;
    }

    private function countRequest(Request $request): void
    {
        foreach ($this->limits($request) as $key => [, $seconds]) {
            RateLimiter::hit($key, $seconds);
        }
    }

    /** @param  array<string, mixed>  $old */
    private function formWithMessage(array $old, string $message, int $status): Response
    {
        return $this->form($old, new MessageBag(['form' => $message]), $status);
    }

    /** @param  array<string, mixed>  $old */
    private function form(array $old = [], ?MessageBag $errors = null, int $status = 200): Response
    {
        $today = Carbon::now(self::TIME_ZONE);

        return response()->view('booking.create', [
            'page' => $this->page(),
            'settings' => Setting::current(),
            'groups' => Service::menu(),
            'notSure' => self::NOT_SURE,
            'old' => $old,
            'errors' => $errors ?? new MessageBag,
            'minDate' => $today->toDateString(),
            'maxDate' => $today->copy()->addDays(self::DAYS_AHEAD)->toDateString(),
        ], $status);
    }

    /** @return list<string> the slugs in the cached menu, so no query is needed */
    private function serviceSlugs(): array
    {
        $slugs = [];

        foreach (Service::menu() as $item) {
            foreach ([$item, ...$item['children']] as $service) {
                $slugs[] = trim($service['url'], '/');
            }
        }

        return $slugs;
    }

    private function page(): Page
    {
        return once(fn (): Page => Page::query()->where('slug', 'book-now')->firstOrFail());
    }
}
