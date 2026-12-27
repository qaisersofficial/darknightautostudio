// Conveniences only: every page works without this script.

const nav = document.querySelector('[data-site-nav]');
const toggle = document.querySelector('[data-menu-toggle]');
const dropdowns = [...document.querySelectorAll('[data-dropdown]')];

function setMenu(open) {
    nav?.classList.toggle('is-open', open);
    toggle?.setAttribute('aria-expanded', String(open));
}

toggle?.addEventListener('click', () => setMenu(toggle.getAttribute('aria-expanded') !== 'true'));

// Escape closes an open dropdown, then the menu, and puts focus back on its button.
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    const open = dropdowns.find((details) => details.open);

    if (open) {
        open.open = false;
        open.querySelector('summary')?.focus();
    } else if (toggle?.getAttribute('aria-expanded') === 'true') {
        setMenu(false);
        toggle.focus();
    }
});

// A click or focus elsewhere closes the dropdowns.
for (const type of ['click', 'focusin']) {
    document.addEventListener(type, (event) => {
        for (const details of dropdowns) {
            if (details.open && !details.contains(event.target)) {
                details.open = false;
            }
        }
    });
}

// Booking forms: after the first press, further presses send nothing, so a
// double click makes one request. Coming back to the page resets it.
for (const form of document.querySelectorAll('[data-booking-form]')) {
    const button = form.querySelector('button[type="submit"]');
    const label = button?.textContent;

    form.addEventListener('submit', (event) => {
        if (form.dataset.sending) {
            event.preventDefault();
            return;
        }
        form.dataset.sending = 'true';
        if (button?.dataset.sending) {
            button.textContent = button.dataset.sending;
        }
    });

    window.addEventListener('pageshow', () => {
        delete form.dataset.sending;
        if (button && label) {
            button.textContent = label;
        }
    });
}

// The error summary, or the message that something was sent, takes focus, so it
// is read out. For browsers that skip its autofocus.
const message = document.querySelector('[data-error-summary], [data-notice]');
if (message && document.activeElement !== message) {
    message.focus();
}

// Content from other companies (Google's map) is only loaded
// when its button is pressed. Without this script, the links beside it work.
for (const box of document.querySelectorAll('[data-embed]')) {
    const button = box.querySelector('[data-embed-button]');

    button?.addEventListener('click', () => {
        const frame = document.createElement('iframe');
        frame.src = box.dataset.src;
        frame.title = box.dataset.title ?? '';
        frame.loading = 'lazy';
        frame.height = box.dataset.height ?? '400';
        frame.className = 'mt-4 w-full rounded-lg border-0 bg-white';
        frame.referrerPolicy = 'no-referrer';
        button.replaceWith(frame);
        frame.focus();
    });
}

// The offer box: shown once to each visitor, a few seconds in, on screens wide and
// tall enough for it. "Seen" is kept in this browser only (no cookie).
const offer = document.querySelector('[data-offer]');

if (offer && window.matchMedia('(min-width: 640px) and (min-height: 600px)').matches) {
    const key = 'dk-offer-seen';
    let seen = false;
    let cameFrom = null;

    try {
        seen = window.localStorage.getItem(key) === '1';
    } catch {
        seen = true;
    }

    const close = () => {
        if (offer.hidden) {
            return;
        }
        const hadFocus = offer.contains(document.activeElement);
        offer.hidden = true;
        if (hadFocus) {
            (cameFrom ?? document.getElementById('main'))?.focus();
        }
    };

    // It must never sit on top of the item that has focus.
    const moveAside = (element) => {
        if (offer.hidden || !element || element === document.body || element.id === 'main' || offer.contains(element)) {
            return;
        }
        const box = offer.getBoundingClientRect();
        const item = element.getBoundingClientRect();
        if (item.left < box.right && item.right > box.left && item.top < box.bottom && item.bottom > box.top) {
            close();
        }
    };

    offer.querySelector('[data-offer-close]')?.addEventListener('click', close);
    offer.addEventListener('focusin', (event) => {
        if (event.relatedTarget && !offer.contains(event.relatedTarget)) {
            cameFrom = event.relatedTarget;
        }
    });
    document.addEventListener('focusin', (event) => moveAside(event.target));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
        }
    });

    if (!seen) {
        window.setTimeout(() => {
            offer.hidden = false;
            moveAside(document.activeElement);
            try {
                window.localStorage.setItem(key, '1');
            } catch {
                // Not remembering is fine.
            }
        }, Number(offer.dataset.delay ?? 6000));
    }
}

// Sections slide up a little as they scroll into view, unless the device asks for less motion.
// Nothing here reads the page's layout (that would force it early, while the page loads):
// the observer's first report says which sections start below the screen.
if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const seen = new Set();
    const observer = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            const first = !seen.has(entry.target);
            seen.add(entry.target);

            if (entry.isIntersecting) {
                // Already on screen when the page opened: leave it where it is.
                if (!first) {
                    entry.target.classList.add('is-risen');
                }
                observer.unobserve(entry.target);
            } else if (first) {
                entry.target.classList.add('rise');
            }
        }
    }, { threshold: 0.05 });

    for (const section of document.querySelectorAll('main section')) {
        observer.observe(section);
    }
}
