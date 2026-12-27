# Pre-launch report

Date of the check: December 25, 2026. Branch `phase-9-prelaunch-audit`. The live copy at <https://darknightautostudio.onrender.com> was checked the same day.

**In short:** the site is in good shape for launch. Every page and template passed the automated checks, and the test suite passes. The faults found were small and are fixed. What stands between the site and launch is mostly things only the owner or the studio can do (see "Still open"), plus a few steps on launch day that must be done in the right order.

Nothing in this check touched DNS, Cloudflare, Render's domain settings, `SITE_INDEXABLE`, or the WordPress site. No form was submitted on any live site.

## What was tested, and how

| Area | How | Result |
| --- | --- | --- |
| Whole application | Pint, PHPStan, and the full Pest suite (1,351 tests: Feature and Browser, one browser run at a time, throwaway PostgreSQL 19 on port 5433) | All pass. One browser test timed out at 5 seconds loading a stock photo from Unsplash on this PC's slow network; it passed when run again alone (see "Known quirks") |
| Live site | `scripts/smoke.sh` against the Render address in "noindex" mode, plus a crawl of every linked page | Passes. 26 pages, all answer 200, no broken images, no missing alt text, no cookies |
| Redirects | Every old WordPress address from the live-site notes, with and without the ending slash | Working, except two (fixed, below) |
| Booking, blog, search, sign-up, feedback, 404, admin | Existing automated tests (saving, "Not sent", private status page, rate limits, double opt-in, formula-safe exports, two-factor, every admin list and form, saving clears the cache) | All pass |
| Search tools | A crawl of every page (titles, descriptions, H1, canonical, Open Graph, Twitter, linked data), `/sitemap.xml`, `/robots.txt` in both modes, security headers | See "Search" |
| Speed, best practice, accessibility score | Lighthouse 13 (mobile settings) on 17 pages of every template, against a local copy set to "indexable" | See "Speed" |
| Accessibility | axe with the WCAG 2.2 AA rules on every page at 390 and 1440 px, and the audit tests in `tests/Browser/AuditTest.php` at all six widths (keyboard, focus, zoom, text spacing, reduced motion, contrast, targets) | No issues found |

## Search

**Pages.** Every public page has exactly one H1, its own title and description, a canonical address built from `APP_URL`, Open Graph and Twitter tags with an absolute image and its description, and valid linked data. Service pages carry `Service` and breadcrumbs, articles carry `BlogPosting` and breadcrumbs, and the home and contact pages carry the business (with address, phone, map position, social links and the logo as an image object). There are no opening hours, ratings or reviews in the data, on purpose.

**Sitemap.** `/sitemap.xml` lists all 27 indexable addresses (home, 7 pages, 12 services, 5 articles and 2 categories), with the work pictures on the home page. It does not list the search results, the private booking page or the confirm and unsubscribe pages, which are all marked "noindex".

**Robots.** While `SITE_INDEXABLE=false`: "disallow everything", as it should be. When `true`, it will say: allow everything except `/admin`, `/livewire`, `/book-now/request/`, `/subscribe/confirm/` and `/unsubscribe/`, and give the sitemap address. Checked on a local copy.

**Titles and descriptions.** All pages have both. A few are longer or shorter than the ideal and have not been changed, because editing them would need a content migration for no measurable gain:

- Titles over about 65 characters, which Google may shorten: the "Buying, selling or keeping a car" article (81), "Protecting your car's paint" (73), wheel washing (75) and about (68).
- Descriptions under 100 characters: privacy policy (93) and the two category pages (78 and 88). They can be lengthened in the admin.

**Page weight.** 113 to 276 KB per page. The two largest are articles with a stock photo.

## Speed

Lighthouse, mobile settings, a local copy on PHP's built-in server (the real container is faster):

- 15 of 17 pages: performance 99 to 100, accessibility 100, best practices 100, SEO 100, no layout shift.
- Two articles scored 91 and 94 because their stock photo comes from Unsplash and this PC's connection to it is slow (largest paint 2.5 seconds). The photo already loads first and in the right size. CI's own Lighthouse run (in the container) held every template it checks at 95 or better.
- The search results page scores 66 for SEO only because it is deliberately marked "noindex". The 404 page cannot be scored because its status is 404.

## Fixed in this check

1. **`/sitemap_index.xml` and `/wp-sitemap.xml` returned 404.** WordPress redirected both to `/sitemap.xml`, and search engines that remember them would have found nothing. They now redirect (301). A test covers it.
2. **Nothing sent visitors from the `onrender.com` address, or from `www`, to the real address.** Pages already name the real address as canonical, but two live copies of the site is a bad start. A new switch, `REDIRECT_TO_APP_URL`, sends every other address to the one in `APP_URL` with a permanent redirect, keeping the path and query. It is off by default (so the test container, a local PC and Render's health check are unaffected) and is turned on as one of the launch-day steps. Tests cover it, including that a form post is never redirected.

## Still open

| # | What | Who | How serious |
| --- | --- | --- | --- |
| 1 | **The accessibility page says each page is checked by hand, with screen readers, before launch. That has not happened.** The hour with an iPhone and Android phone, the hour with NVDA, Narrator and a keyboard, and two testers with disabilities (steps are at the end of `docs/accessibility-report.md`) must be done, or the sentence under "How We Test" must be changed first | Owner | Must be resolved before launch |
| 2 | Confirm the studio agrees to the five Instagram videos and pictures being used on the site. Some show a licence plate or a phone number, which should be checked and blurred or cut if the studio prefers | Studio | Before launch |
| 3 | Real opening hours. Until then none are shown and none are in the business data | Studio | Should have |
| 4 | A sending domain for email, verified with the mail service. Today booking mail goes through the Gmail account of the owner, which works but is a personal address. The booking inbox is also still the owner's address (set in code and a migration), not the studio's | Owner, studio | Should have |
| 5 | The logo is soft because the original is only 300 px wide. An SVG or a file 1500 px or wider, then `node scripts/make-brand.mjs` | Studio | Should have |
| 6 | Prices (all services say "ask for a free quote"), and honest photos for eight services: seat shampooing, steam cleaning, clay bar, wheel washing, exhaust tip, engine, paint correction, window tinting | Studio | Nice to have |
| 7 | The five articles use Unsplash stock photos hotlinked from Unsplash. They are slow on a poor connection and depend on another company's site. Replace with the studio's own photos | Studio | Nice to have |
| 8 | The privacy policy and accessibility statement texts have not been reviewed by the studio (or a lawyer) | Studio | Before launch |
| 9 | `/ads.txt` (it holds an AdSense publisher number on WordPress but no ads were found) and `/llms.txt` both return 404 on the new site. Search results are not affected; if the studio uses AdSense, tell us and `ads.txt` will be added | Studio | Low |
| 10 | Old WordPress picture addresses (`/wp-content/uploads/...`) and `?p=` addresses return 404. Google Images may still list them. Watch Search Console's "not found" list for a month and add redirects | Owner | Low |
| 11 | Free hosting: the Render service sleeps after 15 idle minutes and takes about 25 seconds to wake, showing Render's own loading page. This happened during this check. The small Cloudflare Worker that calls `/up` every 10 minutes (launch step 6) is therefore required, not optional | Owner | Must do at launch |
| 12 | **Visitor addresses behind Cloudflare and Render were not verified.** The booking, search and sign-up limits use the visitor's address. Render adds its own proxy addresses to the chain, and a second Cloudflare in front adds another; if the site reads the wrong one, all visitors through one Cloudflare data centre share one limit. The overall daily cap still protects the free email allowance. After launch: submit the booking form once with the hidden trap field filled in (the log line "trap field filled in" shows the address it saw) and check it is the visitor's real address, not a Cloudflare one. If not, the site should read the `CF-Connecting-IP` header | Owner and developer | Check on launch day |
| 13 | Not testable here: Safari, Firefox, real phones, screen readers, WAVE, an independent HTML validator, and whether Google accepts the linked data. Use Google's Rich Results Test and Search Console after launch | Owner | Check after launch |
| 14 | A delivered test booking email has still not been confirmed from the booking form itself (the Gmail route was confirmed with a test message) | Owner | Before launch |

## Known quirks (not faults)

- The "buying, selling" article can time out a browser test on this PC because Unsplash is slow here. It passes in CI.
- The admin is held to the 24 px target size of WCAG 2.5.8, not the 44 px of the public site, as set out in the accessibility report.
- Free Supabase pauses after a week without use; the nightly backup keeps it awake. Do not turn the backup off.

## Correction to earlier notes

The earlier plan said a Cloudflare cache rule would hold public pages and that the app would clear that cache when content is saved. **The app does not clear Cloudflare's cache, and the pages are sent with `max-age=0, must-revalidate`.** So do not add a "cache everything" rule for pages: edits saved in the admin would not show. The site already serves a cached page in about 0.4 seconds. Cloudflare will still cache pictures, fonts, styles and scripts (static files) by itself. If page caching is ever wanted, use a short edge time of a few minutes.

## Launch-day checklist

Do these in this order, at a quiet hour. Expect a few minutes of interruption. Do **not** start until items 1, 2, 8 and 14 above are resolved.

**The day before**

1. In Cloudflare, lower the time-to-live of the `darkknightautostudio.ca` and `www` records to 5 minutes. Write down (or screenshot) every DNS record as it is now, especially the mail records (MX, SPF, DKIM) and the records pointing at the WordPress host.
2. Back up WordPress: files and database (from Hostinger).
3. Run the GitHub "Backup" workflow by hand and check it finishes.
4. Merge this pull request and let Render deploy it. Run `sh scripts/smoke.sh https://darknightautostudio.onrender.com noindex`.

**On the day**

5. In Render, open the service, then Settings, then Custom Domains. Add `darkknightautostudio.ca` and `www.darkknightautostudio.ca`.
6. In Cloudflare DNS, point the apex and `www` records at the `onrender.com` host Render shows, as **DNS only** (grey cloud). Leave all mail records alone. Wait until Render shows both domains as verified with a certificate.
7. Turn Cloudflare's proxy on (orange cloud) and set encryption to **Full**. Check that <https://darkknightautostudio.ca/> shows the new site (it still says "noindex").
8. Add the small Cloudflare Worker: it answers `/robots.txt` itself and calls `/up` every 10 minutes. No page cache rule (see the correction above).
9. In Render, Environment, change these three together and save (the service restarts):
   - `APP_URL` = `https://darkknightautostudio.ca`
   - `SITE_INDEXABLE` = `true`
   - `REDIRECT_TO_APP_URL` = `true`
10. When it is live, run `sh scripts/smoke.sh https://darkknightautostudio.ca indexable`. Also check by hand: `https://www.darkknightautostudio.ca/about` redirects to `https://darkknightautostudio.ca/about/`; `https://darknightautostudio.onrender.com/about/` redirects to the real address; `/robots.txt` allows search engines and names the sitemap; view source of the home page and check the canonical address, and that "noindex" is gone.
11. Make one real booking and confirm it reaches the booking inbox; confirm it in the admin; check the calendar file. Then do the visitor-address check (open item 12).
12. Check the first emails' links open the real address, not `onrender.com`.
13. Submit `https://darkknightautostudio.ca/sitemap.xml` in Google Search Console and Bing Webmaster Tools; run the URL inspection on five pages; update the Google Business Profile link.
14. Leave WordPress as it is for 30 days. Do not cancel the Hostinger plan until the studio's mailbox is known to be independent of it.

**For the first month:** watch Search Console's "not found" and "coverage" lists each week and add redirects where needed; record positions for the phrases in the SEO plan.

**Rollback (any time in the first 30 days)**

1. In Render, set `SITE_INDEXABLE` = `false` and `REDIRECT_TO_APP_URL` = `false`, and `APP_URL` back to the `onrender.com` address.
2. In Cloudflare, point the apex and `www` records back at the values written down on the day before, as they were. With the 5-minute time-to-live, visitors are back on WordPress within minutes.
3. Remove the two domains from Render if they should not stay.
4. If Google had already begun to index the new site, tell Search Console; the addresses are the same on both sites, so nothing needs removing.

## Is this file still true?

`docs/accessibility-report.md` still matches the site: the new tests added since it was written (the picture, videos, logo and offer box) pass at every width, and nothing in this check changed a page. Its list of "still to do by a person" is unchanged and is open item 1 above.

## Re-check on December 27, 2026

Run after pull request #15 was merged and live.

| Area | How | Result |
| --- | --- | --- |
| Search tests | `tests/Feature` (SEO, brand, public pages, links) and `tests/Browser/SeoTest.php` | 345 tests passed (1,546 assertions) |
| Accessibility tests | `tests/Browser/AccessibilityTest.php` and `AuditTest.php` | 170 tests passed (264 assertions) |
| Live search crawl | Every address in the live `/sitemap.xml` (27) on the Render address | 27 of 27 have one H1, a canonical link, a description and a share image (one request came back blank once and passed when repeated) |
| Robots | `/robots.txt` on the Render address | "Disallow: /" while `SITE_INDEXABLE=false`, as intended |
| Old sitemap addresses | `/sitemap_index.xml`, `/wp-sitemap.xml` | 301 to `/sitemap.xml` |
| Live smoke test | `scripts/smoke.sh ... noindex` | All checks passed |

Nothing found in this re-check changes the open items above.
