{{-- Repairs to faults axe finds in Filament's own markup. Remove each once Filament fixes it. --}}
<style>
    /* "Nothing here" texts are too faint to read (WCAG 1.4.3). */
    .fi-in-placeholder, .fi-ta-placeholder { color: #475569; }

    /* Focus shows only as a faint grey on the sidebar and tabs, and as a thin,
       half-transparent ring on buttons (WCAG 2.4.7). Fields keep their own ring. */
    .fi-body :is(a, button, [tabindex]):focus-visible { outline: 3px solid #0f172a !important; outline-offset: 2px !important; }
    /* Inside, where the box around them would cut an outer ring off. */
    .fi-body :is(.fi-sidebar-item-btn, .fi-tabs-item):focus-visible { outline-offset: -3px !important; }

    /* The top bar stays put, so scrolling to the focused item stops below it (WCAG 2.4.11). */
    html { scroll-padding-top: 5rem; }
</style>
<script>
    // A table that scrolls sideways has to be reachable by keyboard (WCAG 2.1.1).
    (() => {
        // The title of a pop-up message is not a heading of the page (heading order, WCAG 1.3.1).
        const plainTitles = () => document.querySelectorAll('h3.fi-no-notification-title:not([role])')
            .forEach((title) => title.setAttribute('role', 'presentation'));
        const scrollingTables = () => document.querySelectorAll('.fi-ta-content-ctn').forEach((box) => {
            const scrolls = box.scrollWidth > box.clientWidth;
            if (scrolls === box.hasAttribute('tabindex')) return;
            if (scrolls) {
                box.setAttribute('tabindex', '0');
                box.setAttribute('role', 'region');
                box.setAttribute('aria-label', 'Table, scrolls sideways');
            } else {
                ['tabindex', 'role', 'aria-label'].forEach((name) => box.removeAttribute(name));
            }
        });
        const repair = () => { plainTitles(); scrollingTables(); };
        let queued = false;
        const queue = () => {
            if (queued) return;
            queued = true;
            requestAnimationFrame(() => { queued = false; repair(); });
        };
        new MutationObserver(queue).observe(document.documentElement, { childList: true, subtree: true });
        addEventListener('resize', queue);
        addEventListener('DOMContentLoaded', queue);
    })();
</script>
