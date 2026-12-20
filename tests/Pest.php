<?php

use App\Models\BookingRequest;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => $this->seed(ContentSeeder::class))
    ->in('Feature', 'Browser');

/** The 12 service pages, at their WordPress addresses. */
const SERVICE_PAGES = [
    '/interior-detailing/', '/seat-shampooing/', '/steam-cleaning/',
    '/exterior-detailing/', '/clay-bar-treatment/', '/full-body-wash/', '/wheel-washing/', '/exhaust-tip-polishing/',
    '/headlight-polish/', '/engine-detailing/', '/paint-correction/', '/window-tinting/',
];

/** Every public page, for the checks that run on all of them. Add each new page here. */
const PAGES = ['/', '/about/', '/contact/', '/privacy-policy/', '/accessibility/', '/book-now/', ...SERVICE_PAGES, '/no-such-page/'];

/** The widths every page is checked at, in CSS pixels. 320 is also 400% zoom. */
const WIDTHS = [320, 390, 768, 1024, 1440, 1920];

/**
 * Everything axe finds, of any severity. Pest's own assertion leaves the WCAG 2.2
 * target-size rule switched off, so axe is run here with it turned on.
 *
 * @return list<string> one line for each problem
 */
function axeViolations(mixed $page): array
{
    static $axe;
    $axe ??= (string) file_get_contents(base_path('vendor/pestphp/pest-plugin-browser/resources/js/axe.min.js'));

    $page->script($axe);

    $violations = $page->script(<<<'JS'
        async () => (await window.axe.run(document, { rules: { 'target-size': { enabled: true } } })).violations
    JS);

    return array_values(array_map(
        fn (array $violation): string => sprintf(
            '%s (%s): %s',
            $violation['id'],
            $violation['impact'],
            implode(', ', array_map(fn (array $node): string => implode(' ', $node['target']), $violation['nodes'])),
        ),
        $violations,
    ));
}

/** A member of staff who has set up two-factor login. */
function staff(): User
{
    $user = User::factory()->create();
    $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

    return $user;
}

/**
 * A saved booking request.
 *
 * @param  array<string, mixed>  $attributes
 */
function makeBooking(array $attributes = []): BookingRequest
{
    $token = BookingRequest::newToken();

    return BookingRequest::create($attributes + [
        'reference' => BookingRequest::newReference(),
        'token' => $token,
        'token_hash' => BookingRequest::hashToken($token),
        'name' => 'Alex Visitor',
        'email' => 'alex@example.com',
        'phone' => '204 555 0100',
        'contact_method' => 'email',
        'service_name' => 'Window Tinting',
        'preferred_date' => now()->addWeek()->toDateString(),
        'preferred_time' => 'morning',
        'consented_at' => now(),
    ]);
}
