# Accessibility report

Target: WCAG 2.2, level AA. Audit of December 21, 2026.

**This is not a statement that the website is fully accessible.** It records what was measured by tools and tests, what was only read in the code, and what still needs a person. No screen reader, real phone or tester with a disability has been used yet.

## What was checked

**Public pages:** home, about, contact, privacy policy, accessibility, the 12 service pages, the booking form, the private booking page, the blog list, a category, all five articles, search (with results, without, and too short), sign-up, confirm and unsubscribe, and "page not found". Also form errors, "sent" messages, the menus, the offer box, and the Instagram and map frames once opened.

**Admin:** sign-in, two-step setup, every list, create and edit screen, a booking, and the pop-up forms.

**How**

| Check | Where |
| --- | --- |
| axe 4, all rules it runs by default plus the WCAG 2.2 target-size rule, zero issues of any severity | Public pages at 320, 390, 768, 1024, 1440 and 1920 px; admin screens at the same widths (pop-up forms and sign-in at 390 and 1440 px) |
| No sideways scrolling | Every public page and admin screen at those widths, and public pages at 320 by 256 (400% zoom) |
| Text at 200%, and the WCAG text-spacing settings | Every public page |
| Real Tab presses: a focus ring on every stop, nothing hidden behind a fixed bar or box | Home, contact, booking, accessibility, a service page and an article; five admin screens |
| Text colours are only the approved pairs | Every public page (colours at rest; hover colours were read in the style sheet) |
| Links, buttons and fields at least 44 by 44 px (links inside running text are exempt) | Every public page. The admin is held to the 24 px of WCAG 2.5.8 |
| One H1, headings in order | Every public page and admin screen |
| Reduced motion, Windows contrast themes (emulated), no JavaScript | See the tests |

The tests are in `tests/Browser/` and run on every change. They use Chromium only.

## Found and fixed in this audit

None of these were reported by axe.

1. The booking date field had no focus ring.
2. The focus ring of the phone bar and of the WhatsApp button was near-black and could vanish into a dark section.
3. The offer box could cover the item with keyboard focus (2.4.11), did not fit a short or zoomed screen, and lost focus when closed.
4. The sign-up form in the footer and offer box relied on the browser's own pop-up messages. Errors are now text on the sign-up page, with a summary that takes focus.
5. The "thank you" message after sending feedback or signing up could be far down the page and was not announced. It now takes focus.
6. A link in the error summary could leave the question above its field off screen.
7. Links in search results were less than 44 px tall.
8. Admin: focus showed only as a faint grey on the sidebar and tabs, and as a thin half-transparent ring on buttons.
9. Admin: the fixed top bar could cover the focused column heading.

## The 55 level A and AA criteria

**Tested** = an automated test covers it (tools find only part of what can go wrong). **Read** = judged from the pages and code. **Person** = not yet judged. **N/A** = the site has no such content.

| Criterion | Level | Result | Notes |
| --- | --- | --- | --- |
| 1.1.1 Non-text content | A | Tested | Images need a description; whether each one is a good description needs a person |
| 1.2.1 Audio-only and video-only | A | N/A | No audio or video of our own. Instagram videos are Instagram's; each has a text description and a link |
| 1.2.2 Captions (prerecorded) | A | N/A | As above |
| 1.2.3 Audio description or alternative | A | N/A | As above |
| 1.2.4 Captions (live) | AA | N/A | |
| 1.2.5 Audio description | AA | N/A | |
| 1.3.1 Info and relationships | A | Tested | |
| 1.3.2 Meaningful sequence | A | Read | Page order matches the visual order; confirm with a screen reader |
| 1.3.3 Sensory characteristics | A | Read | |
| 1.3.4 Orientation | AA | Read | Nothing locks the orientation; try on a phone |
| 1.3.5 Identify input purpose | AA | Read | Name, email and phone have autocomplete values |
| 1.4.1 Use of colour | A | Read | Errors have text; links in text are underlined |
| 1.4.2 Audio control | A | N/A | |
| 1.4.3 Contrast (minimum) | AA | Tested | |
| 1.4.4 Resize text | AA | Tested | |
| 1.4.5 Images of text | AA | Read | None on the pages |
| 1.4.10 Reflow | AA | Tested | Wide article tables and admin tables scroll in their own box |
| 1.4.11 Non-text contrast | AA | Read | Field borders, buttons and focus rings. Admin fields use the admin kit's light borders: check |
| 1.4.12 Text spacing | AA | Tested | Public pages |
| 1.4.13 Content on hover or focus | AA | N/A | Nothing appears on hover |
| 2.1.1 Keyboard | A | Tested | Public pages; in the admin only five screens were walked |
| 2.1.2 No keyboard trap | A | Tested | Same pages |
| 2.1.4 Character key shortcuts | A | Read | No single-key shortcuts |
| 2.2.1 Timing adjustable | A | Person | Public pages have no time limit. The admin signs staff out after a quiet period: check the warning |
| 2.2.2 Pause, stop, hide | A | Read | No moving content that lasts |
| 2.3.1 Three flashes | A | Read | Nothing flashes |
| 2.4.1 Bypass blocks | A | Tested | Skip link and landmarks |
| 2.4.2 Page titled | A | Tested | |
| 2.4.3 Focus order | A | Read | Confirm by hand, above all in the admin's pop-ups |
| 2.4.4 Link purpose | A | Read | |
| 2.4.5 Multiple ways | AA | Read | Menu, footer, search and sitemap |
| 2.4.6 Headings and labels | AA | Read | |
| 2.4.7 Focus visible | AA | Tested | |
| 2.4.11 Focus not obscured | AA | Tested | |
| 2.5.1 Pointer gestures | A | Read | Single taps only; the maps frame is Google's |
| 2.5.2 Pointer cancellation | A | Read | Ordinary links and buttons |
| 2.5.3 Label in name | A | Read | Try with voice control |
| 2.5.4 Motion actuation | A | N/A | |
| 2.5.7 Dragging movements | AA | Read | Nothing needs dragging; admin lists have move up and down buttons and photo upload has a button |
| 2.5.8 Target size (minimum) | AA | Tested | |
| 3.1.1 Language of page | A | Tested | |
| 3.1.2 Language of parts | AA | N/A | English only |
| 3.2.1 On focus | A | Read | |
| 3.2.2 On input | A | Read | |
| 3.2.3 Consistent navigation | AA | Read | One header and footer everywhere |
| 3.2.4 Consistent identification | AA | Read | |
| 3.2.6 Consistent help | A | Read | Contact details in the same place on every page |
| 3.3.1 Error identification | A | Tested | Public forms. Admin error messages are the admin kit's own: check with a screen reader |
| 3.3.2 Labels or instructions | A | Tested | |
| 3.3.3 Error suggestion | AA | Read | |
| 3.3.4 Error prevention | AA | Read | A booking can be changed or cancelled; deleting in the admin asks first |
| 3.3.7 Redundant entry | A | Read | |
| 3.3.8 Accessible authentication | AA | Person | No puzzle or picture test. Check that a password manager and pasting the six-digit code work |
| 4.1.2 Name, role, value | A | Tested | |
| 4.1.3 Status messages | AA | Person | Messages take focus or have a status role; only a screen reader shows what is read out |

## Known limits

- Inside Google's map, accessibility is Google's. It loads only on request and has a text alternative and a link. The recent-work videos and pictures are ours and sit on the site itself (added December 25, 2026): no autoplay, no sound track, native play and pause controls, a written description for each, and a description on every photo. The browser's own video controls were checked only in Chromium, which has no H.264 decoder, so playback itself was not exercised.
- The home page picture drifts for four seconds and stops (WCAG 2.2.2 needs no pause button for that) and does nothing under reduced motion. Contrast of the white text over it is measured from a screenshot at six widths in `tests/Browser/MediaTest.php`, with the text hidden.
- The admin is built with Filament. Faults in its markup are repaired in `resources/views/filament/accessibility.blade.php`; check them again after upgrading it.
- Admin screens have no error summary at the top of a form, only messages beside fields.
- Emails and the calendar file were not audited.
- Only Chromium was used. Safari and Firefox were not.
- Content added later in the admin (articles, photo descriptions, link words) can break the results above. Tools cannot tell whether words are clear or a description is right.
- The public accessibility page says each page is checked by hand and with screen readers before launch. That has not happened yet.

## Still to do by a person, before launch

**About an hour with an iPhone and an Android phone** (VoiceOver on one, TalkBack on the other):

1. Find the service for a stained seat, book it, and read the confirmation. Listen for: every field's name, the errors, the "thank you" message.
2. Open and close the menu and the Services list.
3. Find the address and open the map button.
3a. On the home page, find the recent-work videos, play one and pause it with the screen reader's controls, and listen to its description.
4. Turn the phone sideways, and set the text size to the largest.
5. Sign in to the admin and confirm a booking.

**On a Windows computer, about an hour:** the same tasks with NVDA, then with Narrator, then with the keyboard only; once with a contrast theme on; once with voice control (say "click Book Now"). Also Firefox, and Safari if a Mac is at hand. Run the WAVE browser extension on one page of each kind.

**Two testers with disabilities,** at least one who uses a screen reader every day. A local disability organization can help find them. Give them the same tasks, watch without helping, and write down where they stop. Whatever stops them gets fixed.

Record results in this file, with the date, the device and the software version.

## Re-check on December 27, 2026

Run again after the pre-launch changes were merged (pull request #15), on a local copy with a throwaway PostgreSQL 19.

| Check | Result |
| --- | --- |
| `tests/Browser/AccessibilityTest.php` and `tests/Browser/AuditTest.php`: axe with the WCAG 2.2 AA rules at every level (minor and moderate included) on every page at 390 and 1440 px; keyboard, focus, zoom, text spacing, reduced motion, contrast and target-size checks | 170 tests passed (264 assertions), no issues found |

The limits above still stand: no screen readers, real phones, Safari, Firefox, WAVE or testers with disabilities were involved. The public accessibility statement promises hand checks before launch, so those must be done or the wording changed.
