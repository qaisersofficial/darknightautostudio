<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Rate limits for a public form: a few tries per visitor, and an overall daily
 * cap that keeps a flood from using up the free email allowance.
 */
class FormGuard
{
    /**
     * @param  int  $perVisitor  tries in ten minutes
     * @param  int  $perVisitorDay  tries in a day
     * @param  int  $everyoneDay  tries in a day, from all visitors
     */
    public function __construct(
        private readonly string $name,
        private readonly int $perVisitor = 5,
        private readonly int $perVisitorDay = 20,
        private readonly int $everyoneDay = 40,
    ) {}

    /** @return int|null minutes to wait, or null if the request may go ahead */
    public function wait(Request $request): ?int
    {
        foreach ($this->limits($request) as $key => [$attempts]) {
            if (RateLimiter::tooManyAttempts($key, $attempts)) {
                return max(1, (int) ceil(RateLimiter::availableIn($key) / 60));
            }
        }

        return null;
    }

    public function count(Request $request): void
    {
        foreach ($this->limits($request) as $key => [, $seconds]) {
            RateLimiter::hit($key, $seconds);
        }
    }

    /** @return array<string, array{int, int}> key => [attempts, seconds] */
    private function limits(Request $request): array
    {
        $visitor = sha1((string) $request->ip());

        return [
            "{$this->name}:visitor:{$visitor}" => [$this->perVisitor, 600],
            "{$this->name}:visitor-day:{$visitor}" => [$this->perVisitorDay, 86400],
            "{$this->name}:everyone-day" => [$this->everyoneDay, 86400],
        ];
    }
}
