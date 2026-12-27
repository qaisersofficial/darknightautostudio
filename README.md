# Dark Knight Auto Studio website

A full rebuild of a WordPress site as a Laravel application: a public website, an online booking system, a blog with search, and an admin panel the studio's staff use to edit everything. I built it for **Dark Knight Auto Studio**, a car detailing studio in Winnipeg, Manitoba, with two goals that can be measured: WCAG 2.2 AA accessibility and a technically clean, fast, search-friendly site.

**Live demo:** <https://darknightautostudio.onrender.com> (free hosting, so the first visit after a quiet spell can take about 25 seconds to wake. It is marked "noindex" until the studio launches it on its own domain.)

## What I built

- **Public site**: Home, About, Contact, Privacy, Accessibility statement, 12 service pages, a DIY blog with categories and an RSS feed, site search, and a newsletter sign-up with double opt-in.
- **Booking system**: saves the request first and sends email second, so a failed email never loses a booking. Customers get a private link to check the status or ask for a change or cancellation. Spam is stopped by a same-origin check, a hidden trap field and rate limits, so the pages need no cookies or session.
- **Admin panel** (Filament 5, two-factor sign-in required): bookings with status tabs, search, CSV export and calendar files; phone bookings; pages, services, reviews, business details, blog articles, recent work, subscribers, accessibility feedback, photo uploads and staff accounts. Every visible word on the site is editable here.
- **Search friendliness**: one H1 per page, canonical address, Open Graph and Twitter tags, linked data (business, service, article, breadcrumbs, images) built from the database, an XML sitemap with an image sitemap, `robots.txt`, and redirects that keep every old WordPress address.
- **Accessibility**: real HTML elements, full keyboard use, visible focus rings, 44 px touch targets, text errors with a focused summary, reduced-motion support, and no accessibility overlay widget.
- **Speed**: public pages are cached as finished HTML, pictures are made in AVIF, WebP and JPEG sizes, and five short silent videos load only when played.
- **Security**: strict content security policy, HSTS over HTTPS, row security on every table, no secrets in the repository.

## Screenshots

Taken from a local copy of the site. The pictures show the studio's own work.

### Public site

| Section | Screenshot |
| --- | --- |
| **Home**: hero picture, reviews, services, recent work | ![Home page](docs/screenshots/home.png) |
| **Home on a phone** (390 px wide) | ![Home page on a phone](docs/screenshots/home-mobile.png) |
| **Service page**, light layout (the 3 main services) | ![Interior detailing](docs/screenshots/service-light.png) |
| **Service page**, dark layout (the other 9 services) | ![Headlight polish](docs/screenshots/service-dark.png) |
| **Book now**: request form with a private status link by email | ![Book now](docs/screenshots/book-now.png) |
| **DIY blog** | ![Blog](docs/screenshots/blog.png) |
| **Search** | ![Search](docs/screenshots/search.png) |
| **About** | ![About](docs/screenshots/about.png) |
| **Contact** | ![Contact](docs/screenshots/contact.png) |
| **Accessibility statement** and feedback form | ![Accessibility](docs/screenshots/accessibility.png) |
| **Privacy policy** | ![Privacy](docs/screenshots/privacy.png) |

### Admin panel

The booking and subscriber lists are empty here because this is a fresh local database.

| Section | Screenshot |
| --- | --- |
| **Sign-in** (two-factor required) | ![Admin sign-in](docs/screenshots/admin-login.png) |
| **To do**: what needs action and visits coming up | ![To do](docs/screenshots/admin-todo.jpg) |
| **Bookings**: status tabs, search, CSV download, add a phone booking | ![Bookings](docs/screenshots/admin-bookings.jpg) |
| **Services** | ![Services](docs/screenshots/admin-services.jpg) |
| **Edit a service**: name, layout, text, photos, FAQs, search title | ![Edit a service](docs/screenshots/admin-edit-service.jpg) |
| **Pages** | ![Pages](docs/screenshots/admin-pages.jpg) |
| **Reviews** | ![Reviews](docs/screenshots/admin-reviews.jpg) |
| **Business details**: name, phone, address, WhatsApp, social links | ![Business details](docs/screenshots/admin-business-details.jpg) |
| **Blog articles** | ![Articles](docs/screenshots/admin-articles.jpg) |
| **Recent work** (the videos on the home page) | ![Recent work](docs/screenshots/admin-recent-work.jpg) |
| **Subscribers**: status tabs and CSV download | ![Subscribers](docs/screenshots/admin-subscribers.jpg) |

## Before and after: SEO and accessibility audits

"Before" is the old WordPress site as I reviewed it when the rebuild started (December 2026), or this site before the audit that fixed it. "After" is this site at the pre-launch audit ([docs/prelaunch-report.md](docs/prelaunch-report.md)), re-run on December 27, 2026. I read the old site by hand and did not score it with Lighthouse, so no "before" scores are claimed.

### SEO

| Area | Before | After |
| --- | --- | --- |
| Headings on service pages | Two H1 headings on all 12 service pages | One H1 per page, naming the service and the city |
| Meta descriptions | Scraped from page text (the home page's began "× 🎉 Get Exclusive Discounts") | Written per page, kept in the database |
| Share images and tags | None | Canonical address, Open Graph and Twitter tags with an image on every indexable page |
| Business data (linked data) | Only in one blog post, and wrong | Business, service, article, breadcrumb, logo and image data built from the database. No invented ratings or opening hours |
| Sitemap and robots | Provided by WordPress | `/sitemap.xml` with 27 addresses and an image sitemap, `robots.txt` from the app. Old WordPress sitemap addresses (`/sitemap_index.xml`, `/wp-sitemap.xml`) returned 404 in the audit and now redirect with a 301 |
| Old addresses | n/a | Every WordPress address kept, with its ending slash |
| Other host names | n/a | A launch switch (`REDIRECT_TO_APP_URL`) sends `www` and the `onrender.com` address to the real address with a 301. It was missing before the audit |
| Business name | "darkknightautostudio" and "Dark Night" in places | "Dark Knight Auto Studio" everywhere |
| Logo file | 1.49 MB shown at 194×109 | Resized versions, favicons, app icons and a web manifest |
| Speed (Lighthouse, mobile settings, local) | Not measured | 15 of 17 pages score 99 to 100 for performance and 100 for SEO. Two articles score 91 and 94 because of slow stock photos. CI holds the home page and a service page to performance 0.95 and SEO 1 |
| Page weight | Not measured | 113 to 276 KB per page |
| Search tests, December 27 | n/a | 345 passed. A crawl of all 27 sitemap addresses found one H1, a canonical link, a description and a share image on each |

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
| Automated check (axe, WCAG 2.2 AA, minor and moderate issues included) | Not run | No issues on every page at 390 and 1440 px, with menus and errors open. Re-run on December 27: 170 tests passed |
| Faults axe cannot see | Not checked | Nine found by keyboard and size tests, and fixed: no focus ring on the date field; rings lost on dark sections; the offer box covering the focused item; native pop-up errors on sign-up forms; unannounced "sent" messages; error-summary links leaving the field off screen; search links under 44 px; weak admin focus; admin top bar covering the focused item |
| Lighthouse accessibility score | Not measured | 100 on the 15 pages scored (local copy) |
| Screen readers, real phones, Safari and Firefox, testers with disabilities | Not tested | **Still to do** (steps at the end of [docs/accessibility-report.md](docs/accessibility-report.md)). Tools cannot prove a site is accessible |

Full results and limits: [docs/accessibility-report.md](docs/accessibility-report.md) and [docs/prelaunch-report.md](docs/prelaunch-report.md).

## Stack

| Part | Choice |
| --- | --- |
| App | Laravel 13, PHP 8.5, Blade, Tailwind 4 through Vite, a little plain JavaScript |
| Admin | Filament 5 with Livewire 4 |
| Database | PostgreSQL 17 (Supabase in the current deployment) |
| Server | FrankenPHP in Docker (see `Dockerfile`), deployed on Render |
| Email | Gmail API, Resend or Brevo (choose with `MAIL_MAILER`) |
| Files | Local disk, or any S3-compatible bucket (`MEDIA_DRIVER=s3`) |
| Tests | Pest 5 with browser tests (Playwright), axe, Lighthouse CI |
| Fonts | Trirong and Manrope, served from the site itself |

## Run it locally

You need PHP 8.5 (with `intl`), Composer, a current Node and a PostgreSQL database.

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

Open <http://127.0.0.1:8000>. Create the first admin account with `php artisan admin:create`; two-factor sign-in is set up on first login.

### Settings that matter

Copy `.env.example` and change these. Never commit `.env`.

| Variable | Purpose |
| --- | --- |
| `APP_URL` | The final public address. Canonical links, the sitemap and the share tags are built from it. |
| `SITE_INDEXABLE` | `false` keeps search engines out. Set `true` only at launch. |
| `REDIRECT_TO_APP_URL` | `true` sends visitors on any other host name to `APP_URL` with a 301. |
| `DB_*` | Database connection. |
| `MAIL_MAILER`, `MAIL_FROM_ADDRESS` | `gmail`, `resend` or `brevo`, and the sender. Add the matching keys. |
| `MEDIA_DRIVER` | `local` or `s3` for admin photo uploads. |

## Checks

```powershell
npm run build
vendor/bin/pint
vendor/bin/phpstan analyse --memory-limit=1G
vendor/bin/pest
sh scripts/smoke.sh <url> noindex      # "indexable" after launch
```

Browser tests need `npx playwright install chromium` (Playwright is pinned to 1.63.0). Run one browser test run at a time. At the last full audit: 1,353 tests passed, Pint and PHPStan were clean, axe found nothing, and Lighthouse scored 99 to 100 on 15 of 17 pages measured locally. Continuous integration runs the whole suite, builds the Docker image, smoke-tests the container and runs Lighthouse on every pull request.

## Known limits

- The test suite has only been run against PostgreSQL. The code is mostly portable to MySQL (queries go through Eloquent, and the one PostgreSQL-only class returns early on other databases), but that is untested.
- Not yet checked: screen readers, real phones, Safari, Firefox, WAVE, and testers with disabilities.
- Nobody can guarantee a search position. The site meets the technical measures I could test; ranking also depends on content, links and time.
- The old WordPress site was not scored with Lighthouse, so the "before" columns list found faults, not scores.

## Project layout

| Path | Contents |
| --- | --- |
| `routes/site.php` | Public routes (no session, cached HTML) |
| `app/Filament/` | The admin panel |
| `app/Support/` | Page cache, photo helper, form guard and other helpers |
| `database/content/*.json` | Starting text for pages, services, reviews and posts |
| `public/images`, `public/video` | The studio's pictures and videos, with `manifest.json` |
| `scripts/` | Smoke test, admin creation, logo and media builders |
| `docs/` | Accessibility report, pre-launch report, screenshots |

## Acknowledgements

- **Dark Knight Auto Studio**, Winnipeg, for the original site, content, logo and the work shown in the pictures and videos.
- The open-source projects this site stands on: [Laravel](https://laravel.com), [Filament](https://filamentphp.com), [Livewire](https://livewire.laravel.com), [Tailwind CSS](https://tailwindcss.com), [Vite](https://vite.dev), [FrankenPHP](https://frankenphp.dev), [Pest](https://pestphp.com), [Playwright](https://playwright.dev), [axe-core](https://github.com/dequelabs/axe-core), [Lighthouse](https://github.com/GoogleChrome/lighthouse), [Larastan](https://github.com/larastan/larastan), [Laravel Pint](https://laravel.com/docs/pint), [Flysystem](https://flysystem.thephpleague.com), [sharp](https://sharp.pixelplumbing.com) and [FFmpeg](https://ffmpeg.org).
- Fonts: [Trirong](https://fonts.google.com/specimen/Trirong) and [Manrope](https://fonts.google.com/specimen/Manrope), both under the SIL Open Font License, packaged by [Fontsource](https://fontsource.org).
- Some blog articles use photographs from [Unsplash](https://unsplash.com), under the Unsplash licence.
- Hosting and services used: [Render](https://render.com), [Supabase](https://supabase.com), [GitHub Actions](https://github.com/features/actions), [Resend](https://resend.com), [Brevo](https://www.brevo.com) and the Gmail API.
- Accessibility guidance from the [W3C WCAG 2.2](https://www.w3.org/TR/WCAG22/) and the Accessibility for Manitobans Act.
- Everyone who tests the site, reports a fault or sends accessibility feedback through the form on `/accessibility/`: thank you.

## Licence

MIT. See [LICENSE](LICENSE). The studio's name, logo, photographs, videos and written content belong to Dark Knight Auto Studio and are not covered by that licence.
