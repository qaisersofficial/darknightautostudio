# Dark Knight Auto Studio website

A rebuild of the WordPress site for **Dark Knight Auto Studio**, a car detailing studio in Winnipeg, Manitoba. It is a Laravel 13 application with an admin panel, an online booking form, a blog and search, built to meet WCAG 2.2 AA and to be fast and easy to find in web search.

All visible text, prices, photos and settings live in the database and can be edited in the admin panel at `/admin`.

## Screenshots

Taken from a local copy of the site. Pictures show the studio's own work.

| Section | Screenshot |
| --- | --- |
| **Home**: hero picture, reviews, services, recent work | ![Home page](docs/screenshots/home.png) |
| **Home on a phone** (390 px wide) | ![Home page on a phone](docs/screenshots/home-mobile.png) |
| **Service page**, light template (the 3 main services) | ![Interior detailing](docs/screenshots/service-light.png) |
| **Service page**, dark template (the other 9 services) | ![Headlight polish](docs/screenshots/service-dark.png) |
| **Book now**: request form with a private status link by email | ![Book now](docs/screenshots/book-now.png) |
| **DIY blog** | ![Blog](docs/screenshots/blog.png) |
| **Search** | ![Search](docs/screenshots/search.png) |
| **About** | ![About](docs/screenshots/about.png) |
| **Contact** | ![Contact](docs/screenshots/contact.png) |
| **Accessibility statement** and feedback form | ![Accessibility](docs/screenshots/accessibility.png) |
| **Privacy policy** | ![Privacy](docs/screenshots/privacy.png) |
| **Admin sign-in** (two-factor login required) | ![Admin sign-in](docs/screenshots/admin-login.png) |

The admin screens (bookings, pages, services, reviews, articles, staff, subscribers) sit behind the two-factor sign-in and are not pictured here.

## Features

- **Public site**: Home, About, Contact, Privacy, Accessibility, 12 service pages, a blog with categories, RSS feed, search, and a newsletter sign-up with double opt-in. Public pages set no cookies and are cached as finished HTML.
- **Booking**: `/book-now/` saves the request first and emails second, so a failed email never loses a booking. Customers get a private link to see the status or ask for a change or cancellation. Spam is blocked by a same-origin check, a hidden trap field and rate limits.
- **Admin** (Filament 5): bookings with status tabs, search, CSV export and calendar files; phone bookings; pages, services, reviews, business details, staff, blog articles, Instagram posts, subscribers, accessibility feedback, photo uploads.
- **Search engine friendliness**: one H1 per page, canonical address, Open Graph and Twitter tags, linked data (business, service, article, breadcrumbs, images), `/sitemap.xml` with an image sitemap, `/robots.txt`, and redirects for the old WordPress addresses.
- **Accessibility**: real HTML elements, keyboard use, visible focus rings, 44 px touch targets, text errors with a focused summary, reduced-motion support, no accessibility overlay. See [docs/accessibility-report.md](docs/accessibility-report.md) for what was tested and what still needs people.
- **Media**: pictures go through one component that makes AVIF, WebP and JPEG sizes; five short silent videos with posters and text descriptions.
- **Security headers**: strict content security policy, HSTS over HTTPS, nosniff, frame and referrer rules.

## Before and after: SEO and accessibility audits

"Before" is the old WordPress site, from the faults recorded in [docs/LIVE-SITE.md](docs/LIVE-SITE.md) when the rebuild started (December 2026), or the state of this site before the audit that fixed it. "After" is this site at the pre-launch audit ([docs/prelaunch-report.md](docs/prelaunch-report.md)). The old site was read by hand, not scored with Lighthouse, so no "before" scores are claimed.

### SEO

| Area | Before | After |
| --- | --- | --- |
| Headings on service pages | Two H1 headings on all 12 service pages | One H1 per page, naming the service and the city |
| Meta descriptions | Scraped from page text (the home page's began "× 🎉 Get Exclusive Discounts") | Written per page, kept in the database |
| Share images and tags | None | Canonical address, Open Graph and Twitter tags with an image on every indexable page |
| Business data (linked data) | Only in one blog post, and wrong | Business, service, article, breadcrumb, logo and image data built from the database. No invented ratings or opening hours |
| Sitemap and robots | Provided by WordPress | `/sitemap.xml` with 27 addresses and an image sitemap, `robots.txt` from the app. Old WordPress sitemap addresses (`/sitemap_index.xml`, `/wp-sitemap.xml`) were returning 404 in the audit and now redirect with a 301 |
| Old addresses | n/a | Every WordPress address kept, with its ending slash |
| Other host names | n/a | A launch switch (`REDIRECT_TO_APP_URL`) sends `www` and the `onrender.com` address to the real address with a 301. It was missing before the audit |
| Business name | "darkknightautostudio" and "Dark Night" in places | "Dark Knight Auto Studio" everywhere |
| Logo file | 1.49 MB shown at 194×109 | Resized versions, favicons, app icons and a web manifest |
| Speed (Lighthouse, mobile settings, local) | Not measured | 15 of 17 pages score 99 to 100 for performance and 100 for SEO. Two articles score 91 and 94 because of slow stock photos. CI holds the home page and a service page to performance 0.95 and SEO 1 |
| Page weight | Not measured | 113 to 276 KB per page |

### Accessibility

| Area | Before | After |
| --- | --- | --- |
| Colour contrast | Several text and button colour pairs failed | Only approved pairs are used, checked in tests on every page |
| Image descriptions | All 37 page photos had empty alt text | Every photo has a description, checked by tests |
| Heading order | Exterior page jumped from H1 to H5; emoji inside headings | One H1 and headings in order on every page |
| Sign-up pop-up | No dialog role, no label on the email field | A small offer box with labels, closed with a button or Escape, never covering the focused item |
| Form results | Not announced to screen readers | Errors and "sent" messages are text, and the message takes focus |
| Names for controls | WhatsApp link and map frame had no name | Named; the map and videos load only on a button press |
| Moving content | Hero video with no pause button | Hero picture drifts for 4 seconds then stops; none with reduced motion. Videos have native controls and a text description |
| Automated check (axe, WCAG 2.2 AA, minor and moderate issues included) | Not run | No issues on every page at 390 and 1440 px, with menus and errors open |
| Faults axe cannot see | Not checked | Nine found by keyboard and size tests, and fixed: no focus ring on the date field; rings lost on dark sections; the offer box covering the focused item; native pop-up errors on sign-up forms; unannounced "sent" messages; error-summary links leaving the field off screen; search links under 44 px; weak admin focus; admin top bar covering the focused item |
| Lighthouse accessibility score | Not measured | 100 on the 15 pages scored (local copy) |
| Screen readers, real phones, Safari and Firefox, testers with disabilities | Not tested | **Still to do** (steps at the end of [docs/accessibility-report.md](docs/accessibility-report.md)). Tools cannot prove a site is accessible |

## Stack

| Part | Choice |
| --- | --- |
| App | Laravel 13, PHP 8.5, Blade, Tailwind 4 through Vite, a little plain JavaScript |
| Admin | Filament 5 with Livewire 4 |
| Database | PostgreSQL 17 (Supabase in the current deployment) |
| Server | FrankenPHP in Docker (see `Dockerfile`) |
| Email | Gmail API, Resend or Brevo (choose with `MAIL_MAILER`) |
| Files | Local disk, or any S3-compatible bucket (`MEDIA_DRIVER=s3`) |
| Tests | Pest 5 with browser tests (Playwright), axe, Lighthouse CI |
| Fonts | Trirong and Manrope, served from the site itself |

## Run it locally

You need PHP 8.5 (with `intl`), Composer, a current Node and a database.

```powershell
composer install
npm ci
Copy-Item .env.example .env
php artisan key:generate
# Edit .env: set the DB_* values, then create the database.
php artisan migrate --seed
npm run build
php artisan serve
```

Open <http://127.0.0.1:8000>. Create the first admin account with `scripts/create-admin.ps1` (two-factor sign-in is set up on first login).

## Settings that matter

Copy `.env.example` and change these. Never commit `.env`.

| Variable | Purpose |
| --- | --- |
| `APP_URL` | The final public address. Canonical links, the sitemap and the share tags are built from it. |
| `SITE_INDEXABLE` | `false` keeps search engines out (`robots.txt` says "disallow all" and pages are marked `noindex`). Set `true` only at launch. |
| `REDIRECT_TO_APP_URL` | `true` sends visitors on any other host name to `APP_URL` with a 301. Turn on at launch. |
| `DB_*` | Database connection. |
| `MAIL_MAILER`, `MAIL_FROM_ADDRESS` | `gmail`, `resend` or `brevo`, and the sender. Add the matching keys (`GOOGLE_*`, `RESEND_API_KEY`, `BREVO_API_KEY`). |
| `MEDIA_DRIVER` | `local` or `s3` for admin photo uploads. |

## Hand-over notes

### Putting the site on a domain

Point the domain at your host, set `APP_URL` to the final address, then set `SITE_INDEXABLE=true` and `REDIRECT_TO_APP_URL=true` together. The launch checklist, with a rollback plan, is in [docs/prelaunch-report.md](docs/prelaunch-report.md). Notes from the audit:

- Do not add a "cache everything" rule in a CDN. Pages are sent with `max-age=0, must-revalidate` and the app does not clear a CDN's cache, so edits in the admin would stay hidden.
- Free hosts that sleep when idle need a small job that calls `/up` every 10 minutes.
- Behind a proxy or CDN, check which visitor address the rate limits see (trigger the hidden trap field once and read the logged address).
- Keep email addresses wrapped in `<!--email_off-->` if Cloudflare is used.

### Switching the database to MySQL

The current deployment runs on PostgreSQL, and the test suite has only been run against PostgreSQL. The code is mostly portable: queries go through Eloquent, the one PostgreSQL-only class (`app/Support/LockTables.php`, which turns on row security) returns early on other databases, and the few raw queries are standard SQL. To switch:

1. Set `DB_CONNECTION=mysql` and the `DB_*` values (MySQL 8 or MariaDB 10.6 or newer, `utf8mb4`).
2. Run `php artisan migrate --seed` on an empty database and click through every page and the admin.
3. Run the test suite against MySQL and fix anything it finds (`phpunit.xml` and CI use PostgreSQL by default). `.github/workflows/` also starts a `postgres:17` service for tests; change it to MySQL.
4. Move existing data with a tool that converts types. Do not copy a PostgreSQL dump straight in.

New tables in this project use `timestamp`, not `timestampTz`. Check that the database session time zone is what you expect.

### Open items for the studio

These are listed in the reports under `docs/`:

- Confirm the Instagram videos may be used (some show a licence plate or a phone number), and supply better photos. Eight services have no honest photo yet.
- Real opening hours, prices, a verified email sending domain, a sharper logo (SVG or a PNG 1500 px wide or more, then `node scripts/make-brand.mjs`).
- Read and approve the privacy policy and accessibility statement texts in `database/content/pages.json`.
- Run the hand tests with screen readers and testers with disabilities (steps at the end of [docs/accessibility-report.md](docs/accessibility-report.md)). The public accessibility statement says pages are checked by hand, so either do this or change the sentence.

## Checks

```powershell
npm run build
vendor/bin/pint
vendor/bin/phpstan analyse --memory-limit=1G
vendor/bin/pest
sh scripts/smoke.sh <url> noindex      # "indexable" after launch
```

Browser tests need `npx playwright install chromium` (Playwright is pinned to 1.63.0). Run one browser test run at a time. At the last audit: 1,353 tests passed, Pint and PHPStan clean, axe found nothing, and Lighthouse scored 99 to 100 on 15 of 17 pages measured locally.

## Project layout

| Path | Contents |
| --- | --- |
| `routes/site.php` | Public routes (no session, cached HTML) |
| `app/Filament/` | The admin panel |
| `app/Support/` | Page cache, photo helper, form guard and other helpers |
| `database/content/*.json` | Starting text for pages, services, reviews and posts |
| `public/images`, `public/video` | The studio's pictures and videos, with `manifest.json` |
| `scripts/` | Smoke test, admin creation, logo and media builders |
| `docs/` | Accessibility report, pre-launch report, live-site notes |

## Acknowledgements

- **Dark Knight Auto Studio**, Winnipeg, for the original site, content, logo and the work shown in the pictures and videos.
- The open-source projects this site stands on: [Laravel](https://laravel.com), [Filament](https://filamentphp.com), [Livewire](https://livewire.laravel.com), [Tailwind CSS](https://tailwindcss.com), [Vite](https://vite.dev), [FrankenPHP](https://frankenphp.dev), [Pest](https://pestphp.com), [Playwright](https://playwright.dev), [axe-core](https://github.com/dequelabs/axe-core), [Lighthouse](https://github.com/GoogleChrome/lighthouse), [Larastan](https://github.com/larastan/larastan), [Laravel Pint](https://laravel.com/docs/pint), [Flysystem](https://flysystem.thephpleague.com), [sharp](https://sharp.pixelplumbing.com) and [FFmpeg](https://ffmpeg.org).
- Fonts: [Trirong](https://fonts.google.com/specimen/Trirong) and [Manrope](https://fonts.google.com/specimen/Manrope), both under the SIL Open Font License, packaged by [Fontsource](https://fontsource.org).
- Some blog articles use photographs from [Unsplash](https://unsplash.com), under the Unsplash licence.
- Hosting and services used during development: [Render](https://render.com), [Supabase](https://supabase.com), [GitHub Actions](https://github.com/features/actions), [Resend](https://resend.com), [Brevo](https://www.brevo.com) and the Gmail API.
- Accessibility guidance from the [W3C WCAG 2.2](https://www.w3.org/TR/WCAG22/) and the Accessibility for Manitobans Act.
- Everyone who tests the site, reports a fault or sends accessibility feedback through the form on `/accessibility/`: thank you.

## Licence

MIT. See [LICENSE](LICENSE). The studio's name, logo, photographs, videos and written content belong to Dark Knight Auto Studio and are not covered by that licence.
