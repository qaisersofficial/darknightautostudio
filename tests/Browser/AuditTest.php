<?php

use App\Models\Subscriber;
use App\Support\PageCache;

// The accessibility audit's checks that go beyond the other browser tests. What
// they cannot prove is written down in docs/accessibility-report.md.

/** The other posts, the other categories and the states reached by an address. */
const OTHER_STATES = [
    '/top-car-detailing-winnipeg-dark-night-auto-detailing/', '/top-rated-auto-detailing-near-you-dark-knight-auto-studio/', '/protect-car-paint-winnipeg-winter/',
    '/search/?q=detail', '/search/?q=zzzzqqq', '/search/?q=a', '/book-now/?service=window-tinting',
    '/subscribe/?sent=1', '/accessibility/?sent=1',
];

/**
 * Text and background pairs marked as readable in docs/LIVE-SITE.md, as the
 * browser reports them.
 */
const COLOUR_PAIRS = [
    // Ink or night text on paper and white.
    'rgb(13, 20, 26) on rgb(253, 253, 253)', 'rgb(13, 20, 26) on rgb(255, 255, 255)',
    // Rust and dark grey on light backgrounds.
    'rgb(188, 82, 52) on rgb(253, 253, 253)', 'rgb(188, 82, 52) on rgb(255, 255, 255)',
    'rgb(89, 89, 89) on rgb(253, 253, 253)', 'rgb(89, 89, 89) on rgb(255, 255, 255)',
    // White on rust, brown, ink, night and cards.
    'rgb(255, 255, 255) on rgb(188, 82, 52)', 'rgb(255, 255, 255) on rgb(60, 26, 17)',
    'rgb(255, 255, 255) on rgb(13, 20, 26)', 'rgb(255, 255, 255) on rgb(18, 18, 18)', 'rgb(255, 255, 255) on rgb(28, 28, 28)',
    // Light rust on dark backgrounds.
    'rgb(208, 111, 83) on rgb(13, 20, 26)', 'rgb(208, 111, 83) on rgb(18, 18, 18)',
    'rgb(208, 111, 83) on rgb(28, 28, 28)', 'rgb(208, 111, 83) on rgb(60, 26, 17)',
    // Ink on WhatsApp green.
    'rgb(13, 20, 26) on rgb(37, 211, 102)',
];

/** Text whose colours are not an approved pair. */
function unapprovedColours(mixed $page): array
{
    $pairs = $page->script(<<<'JS'
        () => {
            const background = (element) => {
                for (; element; element = element.parentElement) {
                    const colour = getComputedStyle(element).backgroundColor;
                    if (colour !== 'rgba(0, 0, 0, 0)') return colour;
                }
                return 'rgb(255, 255, 255)';
            };
            return [...document.querySelectorAll('body *')]
                .filter((element) => [...element.childNodes].some((node) => node.nodeType === 3 && node.textContent.trim()))
                .filter((element) => element.checkVisibility() && !element.closest('.sr-only, .trap'))
                .map((element) => getComputedStyle(element).color + ' on ' + background(element));
        }
    JS);

    return array_values(array_diff(array_unique($pairs), COLOUR_PAIRS));
}

/** How far the page scrolls sideways, in pixels. */
function sidewaysScroll(mixed $page): int
{
    return (int) $page->script('document.documentElement.scrollWidth - document.documentElement.clientWidth');
}

/** Links, buttons and fields under 44 by 44 pixels. Links in running text are exempt. */
function smallTargets(mixed $page): array
{
    return $page->script(<<<'JS'
        () => [...document.querySelectorAll('a[href], button, input, select, textarea, summary')]
            .filter((element) => element.checkVisibility() && !element.closest('.sr-only, .prose, .trap') && !element.classList.contains('sr-only'))
            .filter((element) => {
                const target = element.matches('[type=radio], [type=checkbox]') ? element.closest('label') ?? element : element;
                const box = target.getBoundingClientRect();
                // To a hundredth of a pixel: while a section slides up, the browser can
                // report a 44 pixel link as 43.9998.
                return [box.width, box.height].some((size) => Math.round(size * 100) < 4400);
            })
            .map((element) => element.outerHTML)
    JS);
}

/** Adds a user style sheet, looks for text that is cut off or pushed off the page, and removes it. */
function cutOffWith(mixed $page, string $css): array
{
    return $page->script('() => {
        const style = document.createElement("style");
        style.textContent = '.json_encode($css).';
        document.head.append(style);
        const width = document.documentElement.clientWidth;
        const found = [...document.querySelectorAll("body *")]
            .filter((element) => element.checkVisibility() && !element.closest(".sr-only, .trap, .table-scroll, .hero-media, iframe") && !element.classList.contains("sr-only"))
            .filter((element) => element.getBoundingClientRect().right > width + 1
                || (["hidden", "clip"].includes(getComputedStyle(element).overflowX) && element.scrollWidth > element.clientWidth + 1))
            .map((element) => element.outerHTML.slice(0, 120));
        if (document.documentElement.scrollWidth > width) found.push("the page scrolls sideways");
        style.remove();
        return found.slice(0, 5);
    }');
}

test('every page and state passes at every width', function (string $path) {
    $page = visit($path);
    $faults = [];

    foreach (WIDTHS as $width) {
        $page->resize($width, 900);

        $found = array_filter([
            'axe' => axeViolations($page),
            'colours' => unapprovedColours($page),
            'small' => smallTargets($page),
            'sideways' => sidewaysScroll($page) > 0 ? sidewaysScroll($page) : null,
            'h1' => $page->script("document.querySelectorAll('h1').length") === 1 ? null : 'not exactly one H1',
        ]);
        if ($found !== []) {
            $faults[$width] = $found;
        }
    }

    expect($faults)->toBe([]);
})->with([...PAGES, ...OTHER_STATES]);

// WCAG 1.4.4 (text at 200%), 1.4.10 (400% zoom is 320 by 256) and 1.4.12 (text spacing).
test('text can be enlarged, spaced out and zoomed', function (string $path) {
    $spacing = '* { line-height: 1.5 !important; letter-spacing: 0.12em !important; word-spacing: 0.16em !important } p { margin-bottom: 2em !important }';
    $page = visit($path);
    $faults = [];

    foreach ([[320, 256], [1280, 1024]] as [$width, $height]) {
        $page->resize($width, $height);

        $found = array_filter([
            'zoom' => sidewaysScroll($page),
            'spacing' => cutOffWith($page, $spacing),
            'large text' => cutOffWith($page, 'html { font-size: 200% !important }'),
        ]);
        if ($found !== []) {
            $faults["{$width}x{$height}"] = $found;
        }
    }

    expect($faults)->toBe([]);
})->with(PAGES);

// Real Tab presses: every stop shows a ring, none is completely covered
// (WCAG 2.4.7 and 2.4.11), and nothing that can be pressed is left out.
test('the keyboard reaches everything, with a visible focus ring that nothing covers', function (string $path, int $width, int $height) {
    $page = visit($path)->resize($width, $height);
    // With smooth scrolling a focused item arrives a moment after it is focused; the check measures where it ends up.
    $page->script("document.documentElement.style.scrollBehavior = 'auto'");

    $expected = (int) $page->script(<<<'JS'
        () => [...document.querySelectorAll('a[href], button, input:not([type=hidden]), select, textarea, summary, [tabindex="0"]')]
            .filter((element) => element.checkVisibility() && element.tabIndex >= 0 && !element.closest('.trap'))
            // One Tab stop for each group of radio buttons.
            .filter((element) => element.type !== 'radio' || element === document.querySelector(`[name="${element.name}"]`))
            .length
    JS);

    $reached = [];
    $faults = [];

    // A date field takes a few presses of its own, and each video's controls several more.
    $extra = 4 + 8 * (int) $page->script("document.querySelectorAll('video').length");

    for ($press = 0; $press < $expected + $extra; $press++) {
        $page->keys('html > body', 'Tab');

        $stop = $page->script(<<<'JS'
            () => new Promise((done) => requestAnimationFrame(() => requestAnimationFrame(() => {
                const element = document.activeElement;
                if (!element || element === document.body) return done(null);
                const box = (element.matches('[type=radio], [type=checkbox]') ? element.closest('label') ?? element : element).getBoundingClientRect();
                const shows = [0.05, 0.5, 0.95].some((x) => [0.15, 0.5, 0.85].some((y) => {
                    const top = document.elementFromPoint(box.left + box.width * x, box.top + box.height * y);
                    return top && (element.contains(top) || top.contains(element));
                }));
                const style = getComputedStyle(element);
                element.dataset.tabbed ??= String(performance.now());
                done({ id: element.dataset.tabbed, html: element.outerHTML.slice(0, 120), shows, ring: style.outlineStyle !== 'none' && parseFloat(style.outlineWidth) >= 2 });
            })))
        JS);

        if ($stop === null) {
            break;
        }
        $reached[$stop['id']] = true;
        if (! $stop['shows'] || ! $stop['ring']) {
            $faults[] = $stop['html'].($stop['ring'] ? ' is covered' : ' has no ring');
        }
    }

    expect($faults)->toBe([])
        ->and(count($reached))->toBeGreaterThanOrEqual($expected);
})->with(['/', '/contact/', '/book-now/', '/accessibility/', '/interior-detailing/', '/buying-selling-or-keeping-a-car-why-detailing-holds-the-key/'])
    ->with([[390, 700], [1440, 700]]);

// The phone bar and the WhatsApp bubble sit over sections of every colour.
test('the focus ring of the fixed buttons shows on any background', function () {
    $page = visit('/')->resize(390, 700);
    $page->keys('html > body', 'Tab');

    $offsets = $page->script(<<<'JS'
        () => [...document.querySelectorAll('[aria-label="Quick contact"] a')].map((link) => {
            link.focus();
            return parseFloat(getComputedStyle(link).outlineOffset);
        })
    JS);

    // Inside the button, so against its own colour.
    expect($offsets)->each->toBeLessThan(0);

    $page->resize(1440, 900);
    $shadow = $page->script("(() => { const a = document.querySelector('[aria-label=\"WhatsApp\"] a'); a.focus(); return getComputedStyle(a).boxShadow; })()");

    expect($shadow)->toContain('rgb(255, 255, 255)');
});

test('menus, the offer box and other companies\' content pass axe when open', function (int $width) {
    $page = visit('/')->resize($width, 900);
    if ($width < 1024) {
        $page->click('[data-menu-toggle]');
    }
    $page->click('[data-dropdown] > summary');

    expect(axeViolations($page))->toBe([])->and(sidewaysScroll($page))->toBe(0);

    $page->keys(':focus', 'Escape');
    $page->script("document.querySelector('[data-offer]').hidden = false");

    expect(axeViolations($page))->toBe([]);

    $page->script("document.querySelector('[data-offer]').hidden = true");
    foreach (['/contact/' => '[data-embed-button]'] as $path => $button) {
        $page->navigate($path)->click($button);
        // The other company's page is not ours to check, so it is not loaded.
        $page->script("document.querySelector('iframe').src = 'about:blank'");

        expect(axeViolations($page))->toBe([])->and(sidewaysScroll($page))->toBe(0);
    }
})->with(WIDTHS);

test('axe finds nothing on the pages for an answered link or a closed booking', function (int $width) {
    $subscriber = function (string $status): Subscriber {
        $token = Subscriber::newToken();

        return Subscriber::create(['email' => $status.'@example.com', 'status' => $status, 'token' => $token, 'token_hash' => Subscriber::hashToken($token), 'consented_at' => now()]);
    };

    foreach ([
        $subscriber('confirmed')->confirmPath(),
        $subscriber('unsubscribed')->confirmPath(),
        makeBooking(['status' => 'cancelled'])->privatePath(),
        makeBooking(['status' => 'confirmed', 'confirmed_for' => now()->addDay(), 'customer_request' => 'change'])->privatePath().'?asked=1',
    ] as $path) {
        $page = visit($path)->resize($width, 900);

        expect(axeViolations($page))->toBe([])
            ->and(unapprovedColours($page))->toBe([])
            ->and(sidewaysScroll($page))->toBe(0);
    }
})->with([320, 1440]);

test('the offer box closes rather than cover the item with focus', function () {
    $page = visit('/')->resize(640, 800);

    $page->script("document.querySelector('[data-offer]').hidden = false");
    // At the top of the screen, well away from the box.
    $page->script("document.querySelector('header [data-brand]').focus()");

    expect($page->script("document.querySelector('[data-offer]').hidden"))->toBeFalse();

    // A footer link brought to the bottom left corner, under the box.
    $page->script(<<<'JS'
        const link = [...document.querySelectorAll('footer a')].find((a) => a.textContent.trim() === 'About');
        link.scrollIntoView({ block: 'end', behavior: 'instant' });
        link.focus({ preventScroll: true });
    JS);

    expect($page->script("document.querySelector('[data-offer]').hidden"))->toBeTrue()
        ->and($page->script('document.activeElement.textContent.trim()'))->toBe('About');
});

test('closing the offer box puts focus back where it came from', function () {
    $page = visit('/')->resize(1440, 900);

    $page->script("document.querySelector('[data-offer]').hidden = false");
    $page->script("document.querySelector('header [data-brand]').focus()");
    $page->script("document.querySelector('#offer-email').focus()");
    $page->keys('#offer-email', 'Escape');

    expect($page->script("document.activeElement.hasAttribute('data-brand')"))->toBeTrue();
});

test('the offer box stays away from screens too short to hold it', function () {
    config(['site.offer_delay_ms' => 300]);
    PageCache::clear();

    // A computer screen at 200% zoom.
    $page = visit('/')->resize(960, 540);
    $page->script("localStorage.removeItem('dk-offer-seen')");
    $page->navigate('/')->wait(1.5);

    expect($page->script("document.querySelector('[data-offer]').hidden"))->toBeTrue();
});

test('the short sign-up form shows its errors as text, with a summary that has focus', function () {
    $page = visit('/about/')->resize(390, 900);

    $page->click('footer form button[data-sending]');
    $page->assertSee('There is a problem with your sign-up')->assertSee('Tick the box to agree to receive emails.');

    expect($page->script("document.activeElement.hasAttribute('data-error-summary')"))->toBeTrue();
});

test('the message that something was sent takes focus', function (string $path) {
    $page = visit($path)->resize(390, 700);

    expect($page->script("document.activeElement.hasAttribute('data-notice')"))->toBeTrue();
})->with(['/accessibility/?sent=1', '/subscribe/?sent=1']);

test('a link in the error summary puts the keyboard in its field, with its label in view', function () {
    $page = visit('/book-now/')->resize(390, 700);

    $page->click('main button[type="submit"]');
    $page->click('a[href="#booking-email"]');
    $page->wait(0.5);

    expect($page->script('document.activeElement.id'))->toBe('booking-email')
        ->and($page->script("document.querySelector('label[for=booking-email]').getBoundingClientRect().top"))->toBeGreaterThanOrEqual(0);
});

test('nothing moves when the device asks for less motion', function () {
    $page = visit('/', ['reducedMotion' => 'reduce'])->resize(1440, 900);

    expect($page->script("matchMedia('(prefers-reduced-motion: reduce)').matches"))->toBeTrue()
        ->and($page->script("document.querySelectorAll('.rise').length"))->toBe(0)
        ->and($page->script('document.getAnimations().length'))->toBe(0);
});

// Windows contrast themes replace the page's colours.
test('buttons, fields and the focus ring keep their edges in a contrast theme', function () {
    $page = visit('/book-now/', ['forcedColors' => 'active'])->resize(1440, 900);
    $page->keys('html > body', 'Tab');

    $unedged = $page->script(<<<'JS'
        () => [...document.querySelectorAll('.button, .field-input')]
            .filter((element) => element.checkVisibility())
            .filter((element) => parseFloat(getComputedStyle(element).borderTopWidth) < 1)
            .map((element) => element.outerHTML)
    JS);

    expect($unedged)->toBe([])
        ->and($page->script('getComputedStyle(document.activeElement).outlineStyle'))->toBe('solid')
        ->and(axeViolations($page))->toBe([]);
});
