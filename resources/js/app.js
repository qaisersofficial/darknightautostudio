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

// The error summary takes focus, for browsers that skip its autofocus.
const summary = document.querySelector('[data-error-summary]');
if (summary && document.activeElement !== summary) {
    summary.focus();
}
