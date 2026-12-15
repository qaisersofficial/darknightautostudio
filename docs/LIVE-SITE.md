# The current WordPress site: reference

Captured from <https://darkknightautostudio.ca/> on December 13, 2026, so nobody has to crawl it again. Use it for wording, contact details and design values. The plan is kept outside the repository.

The page text is word for word, mistakes included. Fix the faults listed below when building; don't copy them.

## Business details

| Item | Value |
| --- | --- |
| Name | Dark Knight Auto Studio |
| Phone | +1 (431) 688-9189 (`tel:+14316889189`) |
| WhatsApp | `https://wa.me/14316889189` |
| Email on the contact page | info@darkknightautostudio.ca |
| Email in the footer | detailntint@gmail.com |
| Address | 3 Sandpiper Dr, Winnipeg, MB R3T 5E6, Canada |
| Map position | 49.775887, -97.1669803 |
| Hours | "24/7" on the contact page. One blog post's hidden data says Monday to Saturday, 08:00 to 18:00. **Confirm with the studio.** |
| Facebook | `https://www.facebook.com/people/Dark-Knight-Auto-Studio/61589925969259/` |
| Instagram | `https://www.instagram.com/dark_knight_detail/` |
| TikTok | `https://www.tiktok.com/@dark.knight.studi` |
| Google Analytics | `G-M5VF5PXW54` |
| Map embed | `https://www.google.com/maps?q=49.775887,-97.1669803&z=19&output=embed` |
| Google reviews link | `https://www.google.com/maps/place/Dark+Knight+Auto+Studio/@49.775887,-97.1669803,17z/data=!4m8!3m7!1s0xa551a40f0ec1dd7:0x1110a11a66e0f76!8m2!3d49.775887!4d-97.1669803!9m1!1b1!16s%2Fg%2F11z7n08r0s!18m1!1e1` |

## Addresses and menu

All 25 addresses end in a slash. The version without it redirects (301) to the version with it.

- **Menu, in order:** Home `/`, Book Now `/book-now/`, Contact `/contact/`, Interior Detailing `/interior-detailing/` (Seat shampooing `/seat-shampooing/`, Steam cleaning `/steam-cleaning/`), Exterior Detailing `/exterior-detailing/` (Clay bar treatment `/clay-bar-treatment/`, Full body wash `/full-body-wash/`, Wheel Washing `/wheel-washing/`, Exhaust tip polishing `/exhaust-tip-polishing/`), Headlight Polish `/headlight-polish/`, Engine Detailing `/engine-detailing/`, Paint Correction `/paint-correction/`, Window Tinting `/window-tinting/`, About `/about/`, DIY Blogs `/diy-blog/`
- **Not in the menu:** `/privacy-policy/`
- **Categories:** `/category/winter/`, `/category/detailing/`
- **Other files:** `/feed/`, `/sitemap.xml` (`/sitemap_index.xml` and `/wp-sitemap.xml` redirect to it), `/robots.txt`, `/llms.txt`, `/ads.txt` (holds an AdSense publisher ID, but no ad code was found on the homepage)
- **Footer:** menu, email, phone, four social links, newsletter form, "© 2026 darkknightautostudio. All rights reserved."

## Blog posts

Fetch the full HTML from `https://darkknightautostudio.ca/wp-json/wp/v2/posts?per_page=20&_embed=wp:term`. Each post has one table and one Unsplash image with alt text, and no inline styles. "Ceramic coating" and "Mobile detailing" below mean the post offers a service that isn't on the menu; keep or cut it once the studio answers.

| Date | Address | Title | Category | Fix on import |
| --- | --- | --- | --- | --- |
| 2026-09-06 | `/top-car-detailing-winnipeg-dark-night-auto-detailing/` | Top Car Detailing Winnipeg \| Dark Night Auto Detailing | detailing | Links to `/contact-us/` and `/services/`, which return 404. "Dark Night" name. Ceramic coating. |
| 2026-09-02 | `/buying-selling-or-keeping-a-car-why-detailing-holds-the-key/` | Buying, Selling, or Keeping a Car? Why Detailing Holds the Key | detailing | Remove 1 script tag. Ceramic coating. |
| 2026-08-31 | `/top-rated-auto-detailing-near-you-dark-knight-auto-studio/` | Top-Rated Auto Detailing Near You \| Dark Knight Auto Studio | detailing | Remove 2 script tags (wrong hours and map position). One link uses an old address that redirects. Ceramic coating. |
| 2026-08-29 | `/best-auto-detailing-in-winnipeg-dark-night-car-cleaning/` | Best Auto Detailing in Winnipeg \| Dark Night Car Cleaning | winter | "Dark Night" name. Mobile detailing. |
| 2026-08-27 | `/protect-car-paint-winnipeg-winter/` | Protecting Your Car's Paint in Winnipeg Winters | winter | Ceramic coating. |

The old address `/top-rated-auto-detailing-near-you/` redirects to the third post. Keep that redirect.

## Design values

| Item | Value |
| --- | --- |
| Colours | Rust `#bc5234`, brown `#3c1a11` (footer), near-black `#0d141a`, off-white `#fdfdfd` |
| Dark sections | Reviews `#090909`, Instagram `#0d0d0d`, cards `#121212` and `#151515` |
| Sub-service pages | Background `#121212`, cards `rgba(28,28,28,.9)` with border `#2a2a2a` |
| Accents | WhatsApp green `#25d366`, stars `#ffc107` |
| Headings | Trirong 700: 3rem, 2.5rem, 2.3rem; 1.9rem on phones |
| Text | Manrope 400, 500, 700; 1rem |
| Layout | Content 1140px wide, header 1100px, breakpoints at 767px and 1024px |
| Shapes | 20px image corners, 50px pill buttons with 20px 45px padding |
| Movement | Fade-up on scroll |

**Contrast of the colour pairs.** Text needs 4.5:1, large text and controls 3:1.

| Pair | Ratio | Use |
| --- | --- | --- |
| White on rust `#bc5234` | 4.78 | Yes |
| Rust on off-white `#fdfdfd` | 4.70 | Yes |
| White on brown `#3c1a11` | 15.58 | Yes |
| Near-black `#0d141a` on WhatsApp green | 9.35 | Yes: use this for WhatsApp buttons |
| White on WhatsApp green | 1.98 | **No** (used today) |
| Rust on near-black `#0d141a` or `#121212` | 3.88, 3.92 | Large text only |
| Light rust `#d06f53` on `#0d141a`, `#121212`, `#151515`, `#1c1c1c`, `#3c1a11` | 5.37, 5.42, 5.29, 4.93, 4.51 | Yes: use this for small rust text on dark |
| Grey `#777` on `#121212` | 4.18 | **No** for small text (used today); use `#999` |
| Grey `#999` on white | 2.85 | **No** (popup small print today); use `#595959` |
| Field border `#767676` on white | 4.54 | Yes |
| Stars `#ffc107` on white | 1.63 | **No**; fine on dark (12.22) |

## How it behaves

- **Popup:** homepage only, 1 second after every load, covers the whole page with a dark layer. Results appear in browser alert boxes.
- **WhatsApp bubble:** every page. Label "Chat with us on WhatsApp", message "Hello Dark Knight Auto Studio, I want to book a service".
- **Booking form:** on `/book-now/`, `/interior-detailing/`, `/exterior-detailing/` and `/headlight-polish/`. Name, Email, Date, Message, consent box ("I consent to use of provided personal data for the purpose of responding to the request as described in Privacy Policy which I have read. I may withdraw my consent at any time."), button "Book now". Where the messages are delivered is unknown.
- **Hero video:** Pexels clip 6159208, looping and silent (720p 2.8 MB, 540p 1.7 MB, 360p 0.6 MB).
- **Instagram posts:** DZobgX5AZ81, Dah0s5GRCg4, Dal9ozntOMk, DbbvxKeNK8w, DbkKQhdgOC5, DboS9JWt49j (`https://www.instagram.com/p/<id>/`).
- **Analytics events:** `whatsapp_click`, `social_icon_click`, `phone_click`, `phone_number_copy`, `instagram_post_click`.
- **Hosting:** Cloudflare handles DNS and sits in front of the site; the studio's mailbox is at Hostinger.

## Times the site already states

For the "At a glance" boxes. Prices appear nowhere on the site.

| Service | Time |
| --- | --- |
| Interior detailing | 3 to 6 hours |
| Exterior detailing | 3 to 5 hours |
| Headlight polish | 1 to 2 hours |
| Full body wash | 45 to 60 minutes |
| Engine detailing | 45 to 60 minutes |
| Exhaust tip polishing | 20 to 30 minutes |
| Paint correction | 1 to 3 days |
| Window tinting | 2 to 4 hours; keep windows up for 3 to 5 days |
| Seat shampooing | Only drying time is given: 2 to 4 hours. **Ask the studio.** |
| Steam cleaning, clay bar, wheel washing | Not stated. **Ask the studio.** |

## Faults to fix

**Content**

1. Homepage "Our Services" cards have no service name and no link.
2. Exterior page: each text belongs to the title before it. The general intro sits under "Hand Wash", the hand-wash text under "Paint Decontamination", and the clay text under "Polish & Protect".
3. Homepage "Follow Us on Instagram" opens `https://www.instagram.com/`, not the studio's profile.
4. The business is called "darkknightautostudio" in page titles and the About text, and "Dark Night" in two posts. Use "Dark Knight Auto Studio" everywhere.
5. Opening hours and map position disagree between the contact page and one blog post.
6. Both Window Tinting WhatsApp buttons have no pre-filled message.
7. The privacy policy's contact section gives only the website address. Add an email and phone number.
8. Spelling mixes "odours" and "odors". Use Canadian spelling.

**Search**

1. All 12 service pages have two H1 headings: the short page name, then the hero line. Every other page has one. In the rebuild the single H1 names the service and the city ("Window Tinting in Winnipeg"), and a hero line that doesn't say so becomes the sentence below it.
2. Descriptions are scraped from page text. The homepage's starts with "× 🎉 Get Exclusive Discounts".
3. No share images. The only local-business data is in one blog post, and it is wrong.
4. The logo is 1.49 MB and shown at 194×109.

**Accessibility**

1. The contrast failures in the table above.
2. Popup: no dialog role, no label on the email field.
3. No page announces form results to screen readers.
4. The WhatsApp bubble link has no name; the map frame has no title.
5. The hero video has no pause button.
6. Seven homepage links open new tabs without warning.
7. All 37 page photos have empty alt text.
8. Exterior page headings jump from H1 to H5. Emoji sit inside headings on the sub-service pages.

**Other**

1. The `phone_number_copy` event can never fire, because its script looks for a number format the page doesn't use.
2. The blog author's public display name is a personal Gmail address. Publish posts as "Dark Knight Auto Studio".

## Claims the studio must confirm before we repeat them

- "24/7" opening hours
- "Top rated by 100+ clients" and the 5.0 Google rating
- Steam "kills 99.9% of bacteria, germs, viruses, and mold spores"
- "99% UV Blockage" for window film
- Ceramic coating (four posts) and mobile detailing (one post), which the service menu doesn't list
- "Real vehicles. Real detailing. Real results.", while every photo on the pages is stock

## Checking the live site again

- Pages: `curl -sSL --max-time 40 <address>`. Emoji output in Python needs `python -X utf8`.
- Content API: `/wp-json/wp/v2/pages`, `posts`, `media`, `categories`.
- Never submit its forms. They reach the real business.

## Page text

Images are Unsplash photo IDs with the size used; the full address is `https://images.unsplash.com/<id>?q=85&w=<width>&h=<height>&fit=crop`.

### Home `/`

- Popup heading: 🎉 Get Exclusive Discounts
- Subscribe to receive exclusive discounts, special rates and the latest offers from Dark Knight Auto Studio.
- Button: Subscribe Now
- We respect your privacy. No spam.
- **H1:** Bring Back the Brilliance
- Precision detailing for vehicles that deserve a flawless finish, inside and out.
- Link: Book Now (/book-now/)
- Link: View Services (/interior-detailing/)
- ★ CUSTOMER REVIEWS
- **H2:** Our Customers Love the Results.
- Don’t just take our word for it. See why customers trust Dark Knight Auto Studio for professional car detailing in Winnipeg.
- 5.0
- Based on Google Reviews
- Review by Farooq Haider: For car detailing in Winnipeg the best service is here. Highly recommended.
- Review by Imran Ullah Gonda: Excellent service, all stains removed, even took care of minor details.
- Review by Donardo Umali: Did a nice job with good price, came in right on time. I will recommend this to anyone.
- Want to see more customer experiences? Check out all our reviews on Google.
- Link: G Show All Reviews ↗ (Google Maps listing)
- Link: Book Now → (/book-now/)
- ✦ OUR RECENT WORK
- **H2:** See Our Work In Action. (six Instagram posts follow)
- Real vehicles. Real detailing. Real results. Take a look at some of our recent work in Winnipeg.
- Want to see more of our work? Follow Dark Knight Auto Studio on Instagram.
- Link: ◎ Follow Us on Instagram ↗ (https://www.instagram.com/)
- Link: Book Now → (/book-now/)
- **H2:** Our Services
- Image: `photo-1622319102508-a1cdd3e69acd` 340×340
- Deep-cleaned carpets, refreshed surfaces, and carefully restored cabin comfort.
- Image: `photo-1635275490506-ee47630fed70` 340×340
- Paint-safe washing, decontamination, and finishing touches for a lasting exterior shine.
- Image: `photo-1665191211622-7590f2d902c3` 340×340
- Restore cloudy headlights for sharper visibility, cleaner style, and safer nighttime driving.
- **H2:** Restore Your Ride
- Give your vehicle the refined finish, careful attention, and premium treatment it deserves.
- Link: Book Now (/book-now/)

### `/interior-detailing/`

- **H1:** A Refined Interior, Down to Every Detail
- Restore your vehicle’s cabin with meticulous interior detailing, premium products, and careful attention to every surface.
- Link: Book Now (/book-now/)
- **H2:** Deep Clean
- Deep-cleaned carpets, mats, and upholstery
- **H2:** Premium Care
- Conditioned leather, vinyl, and trim
- **H2:** Fresh Comfort
- A fresher, cleaner, more comfortable cabin
- **H2:** Interior Detailing
- Image: `photo-1600188881015-c01168ab7a4a` 340×340
- Deep-cleaned carpets, mats, seats, and upholstery for a fresher cabin.
- Image: `photo-1688508897314-a714cc4e585b` 340×340
- Precision cleaning for dashboards, consoles, vents, doors, and hard-to-reach areas.
- Image: `photo-1618642542397-ef97a739f1d7` 340×340
- Professional finishing protects interior surfaces while restoring a refined appearance.
- **H2:** Interior Gallery
- A closer look at interiors restored with precision, care, and meticulous attention to detail.
- Image: `photo-1694025991491-3b18604073f0` 500×500
- Image: `photo-1583895877182-4bcc82fa315a` 500×500
- Image: `photo-1696075377781-64c823b328e2` 700×730
- Image: `photo-1647921703079-42e35f892278` 500×500
- Image: `photo-1699077908436-8044c92c9e49` 500×500
- FAQ: **Which vehicles benefit from interior detailing?** Our interior detailing service suits daily drivers, family vehicles, luxury cars, and vehicles needing a thorough refresh.
- FAQ: **What areas are included in the service?** We deep-clean carpets, upholstery, leather, dashboards, consoles, vents, mats, and high-touch surfaces.
- FAQ: **How long does interior detailing take?** Service time depends on vehicle size and condition, typically taking three to six hours.
- FAQ: **Can detailing remove stains and odours?** Yes, professional products and careful techniques help remove stains, odours, dust, and everyday buildup.
- FAQ: **Should I remove belongings beforehand?** Please remove personal belongings before arrival so our team can clean every area efficiently.
- **H2:** Interior Detailing FAQ
- **H2:** Refresh Your Interior
- Immaculate
- Image: `photo-1633348571807-b823606c473d` 400×400

### `/exterior-detailing/`

- **H1:** Exterior Detailing, Finished To Perfection
- Restore your vehicle’s shine with meticulous exterior detailing, premium products, and finish-focused care built for Canadian roads.
- Link: Book Now (/book-now/)
- Image: `photo-1478014831934-3d5b83f12b9d` 340×200
- Deep-cleaned surfaces
- **H5:** Thorough Care
- Image: `photo-1677917362048-a9e5267d7882` 340×200
- Gloss-enhancing protection
- **H5:** Lasting Gloss
- Image: `photo-1699077786037-31b3448aa43a` 340×200
- Road-ready exterior finish
- **H5:** Sharper Finish
- **H2:** Hand Wash
- Restore your vehicle’s shine with meticulous washing, decontamination, polishing, and protection tailored to its finish.
- Image: `photo-1659001576376-34e2cafbd539` 340×340
- **H2:** Paint Decontamination
- A careful hand wash removes grime while protecting delicate paint, trim, wheels, and emblems.
- Image: `photo-1691708772320-a72f56058ca6` 340×340
- **H2:** Polish & Protect
- Paint-safe clay treatment lifts embedded contaminants, leaving the surface exceptionally smooth.
- Image: `photo-1541360711008-5bff09e39838` 340×340
- **H2:** Premium Finish
- Finish with durable protection that enhances gloss and helps repel Canadian road dirt and weather.
- **H2:** Exterior Gallery
- Precision exterior care that restores gloss, depth, and lasting protection.
- Image: `photo-1673765393416-19fecd6f9187` 600×600
- Image: `photo-1681835659541-7a3b68acb5d5` 600×600
- Image: `photo-1554294314-80a5fb7e6bd5` 600×600
- Image: `photo-1649325375626-97c964129629` 600×600
- **H2:** Exterior FAQs
- FAQ: **What does exterior detailing include?** We safely hand-wash, decontaminate, polish, protect, and finish your vehicle’s exterior with meticulous attention to detail.
- FAQ: **How long does detailing take?** Most exterior details take three to five hours, depending on vehicle size, condition, and selected services.
- FAQ: **Can you tailor the service?** Yes. We tailor every detail to your vehicle’s paint, finish, condition, and specific protection needs.
- FAQ: **Does exterior protection improve paint care?** Our protection options help repel water, road grime, salt, and environmental contaminants while enhancing gloss.
- FAQ: **How should I prepare my vehicle?** For the best results, remove personal items and mention any scratches, stains, or areas needing special attention.
- **H2:** Exterior Detailing

### `/headlight-polish/`

- **H1:** Headlight Polish & Restoration
- Restore cloudy headlights to a clearer, brighter finish for safer nighttime driving and a sharper appearance.
- Link: Book Now (/book-now/)
- **H2:** ★★★★★
- **H2:** Top rated by 100+ clients
- **H2:** Headlight Restoration
- Image: `photo-1437532270928-9bd131112f21` 340×340
- Restore cloudy lenses and bring back a sharper, cleaner appearance.
- Image: `photo-1694216552800-e33d997df104` 340×340
- Remove oxidation, haze, and surface buildup for improved nighttime visibility.
- Image: `photo-1677024070603-00f0cb12f115` 340×340
- Finish with professional polishing and protection built for Canadian driving conditions.
- **H2:** Clearer Vision
- Restore clarity, brightness, and confidence with professionally polished headlights.
- Image: `photo-1682298291858-e4bfd172be36` 300×400
- Image: `photo-1686623124524-60bfaed2859f` 800×400
- Image: `photo-1698615548878-e4777a551e4b` 800×400
- Image: `photo-1618723301603-733dc04a1990` 300×400
- **H2:** Headlight FAQ
- FAQ: **How long does headlight polishing take?** Most headlight polishing appointments take approximately one to two hours.
- FAQ: **Will polishing improve my headlights’ brightness?** Yes, polishing can significantly improve clarity, brightness, and nighttime visibility.
- FAQ: **What imperfections can headlight polishing remove?** We safely remove oxidation, haze, yellowing, and surface imperfections.
- FAQ: **How long will the polished finish last?** Results vary by condition, exposure, maintenance, and the vehicle’s storage.
- FAQ: **Should I add protective coating afterward?** We recommend pairing polishing with protective coating for longer-lasting results.
- **H2:** Book Your Polish

### `/about/`

- Image: `photo-1583917070471-e6e2022a31af` 273×462
- Image: `photo-1583489147330-7be822bfb9ca` 273×462
- **H2:** Detailing With Purpose
- At darkknightautostudio, meticulous interior and exterior detailing restores your vehicle’s finish, comfort, and confidence through careful work and premium standards.
- Link: Book Now (/book-now/)
- Image: `photo-1694094019928-c6c6ec8e7ddf` 584×650
- **H2:** Our Background
- At darkknightautostudio, every vehicle receives careful, hands-on attention, premium products, and a finish that reflects genuine pride in our craft.
- **H2:** Refined Results
- Professional detailing, tailored for Canadian roads and discerning owners.
- Built On Care
- **H2:** Interior Detailing
- Meticulous interior care that refreshes every surface, from leather seats to hard-to-reach details.
- Image: `photo-1681738937608-346856873768` 340×340
- **H2:** Exterior Detailing
- A polished exterior finish that removes buildup and restores your vehicle’s clean, confident presence.
- Image: `photo-1578808046691-877c185fd4f5` 340×340
- **H2:** Headlight Polish
- Precision headlight polishing for clearer lenses, improved visibility, and a sharper front-end appearance.
- Image: `photo-1586053149033-a3bdba1b1c5c` 340×340
- **H2:** Quality, Every Time
- Careful workmanship, premium products, and service tailored to Canadian driving conditions.

### `/contact/`

- **H2:** Let’s Talk Details
- Reach out for quotes, bookings, or trusted vehicle advice.
- Link: info@darkknightautostudio.ca (email link)
- +1 (431) 688-9189 / 3 Sandpiper Dr, Winnipeg, MB R3T 5E6, Canada
- Link: Facebook (https://www.facebook.com/people/Dark-Knight-Auto-Studio/61589925969259/#)
- Link: Instagram (https://www.instagram.com/dark_knight_detail/)
- Link: Tiktok (https://www.tiktok.com/@dark.knight.studi)
- Image: `photo-1485291571150-772bcfc10da5` 550×550
- **H2:** Our Location
- Find our Canadian studio and bring your vehicle.
- **H2:** Address
- 3 Sandpiper Dr, Winnipeg, MB R3T 5E6, Canada
- **H2:** Hours
- 24/7
- Map embed: https://www.google.com/maps?q=49.775887,-97.1669803&z=19&output=embed
- Link: 📍 Click on the map to get directions (Google Maps listing)

### `/book-now/`

- Image: `photo-1681835659509-58ed863f07cc` 400×400
- **H2:** Book Your Detail
- Reserve.

### `/privacy-policy/`

- **H1:** Privacy Policy
- Effective Date: September 17, 2026
- Link: https://darkknightautostudio.ca (/)
- At Dark Knight Auto Studio, we value your privacy. This policy explains what information we collect and how we use it.
- 1. Information We Collect We only collect personal information when you fill out a form or contact us on our website:
  - Name, phone number, and email address
  - Vehicle details (make, model, year)
  - Requested auto detailing services
- We also automatically collect basic browsing info, such as your IP address, browser type, and which pages you view.
- 2. How We Use Your Information We use your information to:
  - Schedule detailing appointments and provide quotes
  - Reply to your questions and send booking confirmations
  - Improve our website and services
- 3. Cookies We use basic cookies to remember your preferences and understand how visitors use our website. You can turn off cookies anytime through your web browser settings.
- 4. Sharing Your Information We do not sell or trade your personal information to third parties. We only share non-personal usage data with trusted analytics tools (like Google Analytics) to help us improve the site.
- 5. Consent By using our website, you agree to this Privacy Policy.
- 6. Contact Us If you have any questions, reach out to us at:
- Link: https://darkknightautostudio.ca (/)

### Sub-service pages (dark template)

#### `/seat-shampooing/`

- **H1:** Professional Car Seat Shampooing & Stain Removal in Winnipeg
- **Intro:** Deep-extract embedded dirt, stubborn stains, body oils, and trapped odors from your fabric or leather seats to revive your interior.
- **Buttons:** Get a Quote on WhatsApp (WhatsApp, message: "Hi, I want to get a quote for Seat Shampooing."); Explore Process (#features)
- **Features:**
  - 🧼 Deep Extraction Shampoo: Hot-water extraction and professional upholstery cleaners lift deep-seated dirt and grime from the foam padding beneath the fabric.
  - 🧪 Specialized Stain Treatment: Targeted spot removal solutions safely break down coffee spills, ink, food stains, pet marks, and mud without harming your seat fibers.
  - 🌬️ Odor & Allergen Neutralizing: Eliminates trapped allergens, dust mites, smoke smells, and damp odors to leave your cabin smelling fresh and clean.
- **FAQ:**
  - How long do car seats take to dry after shampooing? Depending on humidity and temperature, seats typically take about 2 to 4 hours to dry completely. We use high-powered extractors to remove as much moisture as possible during the process.
  - Can you remove tough stains like coffee or pet urine? Yes! Our professional stain-removal agents and extraction tools are specifically formulated to break down organic and chemical stains effectively.
  - Is this service safe for leather seats as well? For leather seats, we use specialized leather cleaners and conditioners instead of hot-water extraction to gently clean, nourish, and protect the hide.
- **Closing:** **Ready to Revive Your Car Interior?** Message our team on WhatsApp to book your seat shampooing and interior detailing service. Button: Chat & Book on WhatsApp (WhatsApp, message: "Hi, I want to book Seat Shampooing service.")

#### `/steam-cleaning/`

- **H1:** Professional Interior Steam Cleaning & Sanitization in Winnipeg
- **Intro:** Harness the natural power of high-temperature vapor to sanitize, deodorize, and deep-clean every surface of your car’s interior without harsh chemicals.
- **Buttons:** Get a Quote on WhatsApp (WhatsApp, message: "Hi, I want to get a quote for Steam Cleaning."); Explore Process (#features)
- **Features:**
  - 🦠 Chemical-Free Sanitization: High-temperature vapor naturally kills 99.9% of bacteria, germs, viruses, and mold spores embedded in high-touch cabin surfaces.
  - 💨 Deep Vent & Crevice Purging: Easily penetrates tight gaps, dashboard buttons, cup holders, and AC air vents where dust, sticky residues, and allergens collect.
  - ✨ Safe on All Surfaces: Gentle yet incredibly effective on leather, vinyl, dashboard plastics, seatbelts, carpets, and floor mats without leaving sticky residues.
- **FAQ:**
  - Will steam damage my leather or dashboard electronics? No, when handled by professionals, controlled vapor is entirely safe. It effectively cleans delicate dashboard panels and leather without soaking sensitive electronics.
  - Can steam cleaning remove persistent odors? Yes! Because steam breaks down the organic root cause of bad smells (like bacteria, stale food, or smoke particles) rather than just masking them, it provides deep deodorization.
  - Is steam cleaning included in standard interior detailing? Yes, steam cleaning is integrated as a core technique during our comprehensive interior detailing packages to sanitize and detail complex interior areas.
- **Closing:** **Ready for a Deeply Sanitized Interior?** Message our team on WhatsApp to book your interior steam cleaning service today. Button: Chat & Book on WhatsApp (WhatsApp, message: "Hi, I want to book a Steam Cleaning service.")

#### `/clay-bar-treatment/`

- **H1:** Professional Clay Bar Paint Decontamination in Winnipeg
- **Intro:** Remove embedded microscopic contaminants, industrial fallout, and rail dust to restore an ultra-smooth, glass-like feel to your vehicle’s paint.
- **Buttons:** Get a Quote on WhatsApp (WhatsApp, message: "Hi, I want to get a quote for Clay Bar Treatment."); Explore Benefits (#features)
- **Features:**
  - 🧪 Deep Surface Decontamination: Lifts stubborn embedded particles like tree sap, industrial fallout, brake dust, and asphalt speckles that standard washing leaves behind.
  - ✨ Glass-Smooth Finish: Leaves your vehicle’s exterior feeling completely smooth to the touch, drastically improving optical clarity and gloss.
  - 🛡️ Maximizes Protection: Creates an immaculate foundation for waxes, sealants, or ceramic coatings to bond tightly and last significantly longer.
- **FAQ:**
  - How do I know if my car needs a clay bar treatment? Run a clean hand or plastic bag lightly across your washed paint. If it feels rough like fine sandpaper instead of completely smooth, your car has embedded pollutants and needs a clay treatment.
  - Does a clay bar damage or scratch the car paint? When performed professionally with specialized lubricants, claying is entirely safe and non-abrasive to your clear coat.
  - How often should clay bar treatment be done? We typically recommend a full decontamination clay treatment once or twice a year, especially heading into spring after harsh Winnipeg winters.
- **Closing:** **Ready for That Glass-Smooth Feel?** Message our team on WhatsApp to schedule your paint decontamination service today. Button: Chat & Book on WhatsApp (WhatsApp, message: "Hi, I want to book a Clay Bar Treatment.")

#### `/full-body-wash/`

- **H1:** Professional Full Body Wash & Exterior Maintenance in Winnipeg
- **Intro:** A meticulous, scratch-free multi-stage hand wash designed to safely lift dirt, road grime, and salt while protecting your vehicle’s clear coat.
- **Buttons:** Book a Wash on WhatsApp (WhatsApp, message: "Hi, I want to get a quote for a Full Body Wash."); Explore Package (#features)
- **Features:**
  - 🫧 Foaming Pre-Soak: Thick pH-neutral snow foam encapsulates and loosens abrasive dirt particles so they slide off safely without scratching your paint.
  - 🛞 Wheel & Tire Deep Clean: Dedicated wheel cleaners break down baked-on brake dust and road grime, followed by a crisp tire dressing finish.
  - ✨ Streak-Free Dry & Shine: Safely dried using plush microfiber towels and warm air blowers to prevent water spots, leaving an immaculate gloss.
- **FAQ:**
  - How is this different from an automated drive-thru car wash? Automated washes use harsh brushes that trap dirt and cause swirl marks. Our 100% hand wash method protects your vehicle’s clear coat from scratches and paint damage.
  - Does the full body wash include cleaning the wheels and glass? Yes! Our full body wash includes a thorough exterior wash, wheel face cleaning, tire dressing, and exterior window cleaning.
  - How long does a full body wash take? A professional hand wash typically takes about 45 to 60 minutes to complete.
- **Closing:** **Ready to Give Your Car a Fresh Shine?** Send us a message on WhatsApp to book your hand wash slot today. Button: Chat & Book on WhatsApp (WhatsApp, message: "Hi, I want to book a Full Body Wash.")

#### `/wheel-washing/`

- **H1:** Professional Wheel Washing & Brake Dust Removal in Winnipeg
- **Intro:** Eliminate stubborn iron fallout, baked-on brake dust, and road grime to bring your rims and tires back to a pristine, glossy finish.
- **Buttons:** Get a Quote on WhatsApp (WhatsApp, message: "Hi, I want to get a quote for Wheel Washing."); Explore Benefits (#features)
- **Features:**
  - 🛞 Iron Fallout Dissolver: Specialized chemical solutions chemically react with and dissolve embedded iron brake dust particles safely off your wheel barrels and spokes.
  - 🪥 Barrel & Caliper Detailing: Using specialized soft-bristled brushes to thoroughly clean deep behind the spokes, brake calipers, and wheel wells where grime hides.
  - ✨ Premium Tire Dressing: Finished with a dry-to-the-touch, long-lasting UV protectant tire dressing that provides a rich, dark satin or gloss look without sling.
- **FAQ:**
  - Can you remove baked-on brake dust from older wheels? Yes! Our multi-stage chemical decontamination process breaks down even years of stubborn, baked-on carbon and metallic brake dust.
  - Is wheel cleaning safe for custom or matte rims? Absolutely. We use pH-balanced, wheel-safe cleaners tailored specifically to your rim finish, whether they are chrome, alloy, matte black, or painted.
  - Is this included in regular detailing packages? Standard wheel cleaning is part of our body washes and details, but dedicated deep-cleaning wheel decontamination can also be booked as a specialized service.
- **Closing:** **Ready to Make Your Rims Shine?** Message our team on WhatsApp to book your wheel cleaning service today. Button: Chat & Book on WhatsApp (WhatsApp, message: "Hi, I want to book a Wheel Washing service.")

#### `/exhaust-tip-polishing/`

- **H1:** Professional Exhaust Tip Polishing in Winnipeg
- **Intro:** Transform blackened, carbon-stained exhaust tips back to a brilliant chrome or mirror-like finish that completes your vehicle’s clean look.
- **Buttons:** Get a Quote on WhatsApp (WhatsApp, message: "Hi, I want to get a quote for Exhaust Tip Polishing."); Explore Process (#features)
- **Features:**
  - 🔥 Carbon & Soot Removal: Safely breaks down baked-on carbon deposits and exhaust soot inside and outside the metal tips without scratching the finish.
  - ✨ Mirror-Finish Polish: Using specialized metal polishes and fine abrasives to eliminate oxidation, rust spots, and haze, restoring a deep metallic reflection.
  - 🛡️️ Protective Metal Sealant: Finished with a high-temperature metal sealant to repel future carbon buildup, moisture, and road salt for longer-lasting shine.
- **FAQ:**
  - Can severely rusted or black exhaust tips be saved? In most cases, yes! Even if they look completely black or rusted over, professional grade metal compounds can restore a remarkable amount of shine.
  - Is this service safe for chrome and stainless steel tips? Yes, we use specific non-scratch formulations designed safely for factory chrome, polished stainless steel, and titanium exhaust tips.
  - How long does exhaust tip polishing take? Depending on the level of carbon buildup, it typically takes about 20 to 30 minutes, or it can be added as an upgrade to any detail package.
- **Closing:** **Ready to Make Your Exhaust Tips Shine?** Message our team on WhatsApp to book your exhaust tip polishing service today. Button: Chat & Book on WhatsApp (WhatsApp, message: "Hi, I want to book an Exhaust Tip Polishing service.")

#### `/engine-detailing/`

- **H1:** Professional Engine Bay Detailing in Winnipeg
- **Intro:** Safely degrease, deep-clean, and dress your engine bay to eliminate stubborn grime, dust, and fluid residue under the hood.
- **Buttons:** Get an Engine Quote on WhatsApp (WhatsApp, message: "Hi, I'm interested in Engine Detailing services for my vehicle."); Explore Process (#features)
- **Features:**
  - 🧼 Safe Degreasing & Wash: Carefully targeted steam and specialized eco-friendly degreasers strip away heavy grease, oil buildup, and road salt without damaging sensitive electronics.
  - 🛡️ Plastic & Rubber Protection: Hoses, plastic covers, and rubber components are treated with a premium UV-blocking dressing to prevent cracking and restore a deep matte finish.
  - 🔍 Easier Leak Detection: A spotless, clean engine bay makes it significantly easier to spot fluid leaks, worn belts, or mechanical issues early on.
- **FAQ:**
  - Is it safe to wash a modern car engine bay? Yes, absolutely. We use controlled low-pressure rinsing, cover sensitive electronic components like alternators and fuse boxes, and use specialized steam methods to ensure total safety.
  - How long does engine detailing take? A professional engine bay detailing session typically takes about 45 to 60 minutes depending on how much buildup is present.
  - How often should I have my engine bay detailed? We recommend getting an engine detail once or twice a year—especially after winter to clear away corrosive road salt and grime.
- **Closing:** **Ready to Clean Up Under the Hood?** Book your appointment or message our team directly via WhatsApp to get your engine bay looking brand new. Button: Chat & Book on WhatsApp (WhatsApp, message: "Hi, I want to book an Engine Detailing service.")

#### `/paint-correction/`

- **H1:** Professional Paint Repair & Correction in Winnipeg
- **Intro:** Erase swirls, scratches, oxidation, and paint defects to restore a mirror-like, showroom finish to your vehicle’s exterior.
- **Buttons:** Get a Paint Quote on WhatsApp (WhatsApp, message: "Hi, I'm interested in Paint Repair services for my vehicle."); Explore Process (#features)
- **Features:**
  - ✨ Swirl & Scratch Removal: Safely level out clear coat imperfections, spider webbing, and minor surface scratches caused by automated car washes.
  - 🔍 Deep Gloss Restoration: Multi-stage paint correction processes strip away dull oxidation, bringing back profound depth, clarity, and mirror reflection.
  - 🛡️ Long-Lasting Shield: Finished with high-grade protection layers to lock in your paint’s gloss and guard against harsh Winnipeg weather elements.
- **FAQ:**
  - What is the difference between paint repair and a standard car wash? While a wash cleans surface dirt, paint correction is a meticulous mechanical leveling process using specialized compounds and machine polishers to permanently remove defects from your clear coat.
  - Can all scratches be completely removed? Scratches that catch your fingernail have usually penetrated through the clear coat into the primer or base coat; these can be significantly minimized, while surface-level clear coat scratches can be completely erased.
  - How long does a paint correction service take? Depending on the size of your vehicle and the severity of the paint defects, professional paint correction typically takes anywhere from 1 to 3 days to achieve flawless results.
- **Closing:** **Ready to Restore Your Car’s Gloss?** Send us a quick photo of your vehicle’s paint via WhatsApp for a personalized assessment and booking. Button: Chat & Book on WhatsApp (WhatsApp, message: "Hi, I want to get a quote for Paint Repair.")

#### `/window-tinting/`

- **H1:** A Refined Finish, Protection Down to Every Detail
- **Intro:** Enhance your vehicle’s privacy, block harmful UV rays, and drastically reduce cabin heat with premium window tinting installed with meticulous precision in Winnipeg.
- **Buttons:** Instant WhatsApp Booking (WhatsApp, no pre-filled message); Explore Benefits (#features)
- **Features:**
  - ☀️ Heat & Glare Control: Significantly lower interior temperatures during Winnipeg summers and eliminate blinding road glare.
  - 🛡️ 99% UV Blockage: Protect your skin and safeguard your vehicle’s leather seats, dashboard, and trim from cracking and fading.
  - 🔒 Privacy & Style: Keep valuables hidden from prying eyes while giving your vehicle a sleek, custom aesthetic look.
- **FAQ:**
  - Is automotive window tinting legal in Manitoba? Yes, window tinting is fully legal provided it complies with provincial regulations regarding Visible Light Transmission (VLT) percentages.
  - How long does the installation take? Most complete vehicle tint installations are finished within 2 to 4 hours depending on the model.
  - How should I care for my new window tint? Avoid rolling down your windows for 3 to 5 days to allow the film’s adhesive backing to fully cure.
- **Closing:** **Ready to Upgrade Your Ride?** Have questions or want to confirm your vehicle schedule? Chat with our team instantly. Button: Chat & Book on WhatsApp (WhatsApp, no pre-filled message)
