// Feedback while the next page loads (every page reloads: filters are links, forms post and redirect).
// - A thin bar on top for any navigation: links, filter chips and forms (components/loading.blade.php).
// - The casita spinner on the button of a sent POST form, which is also disabled so it isn't sent twice.
// Going back to a page kept in memory (bfcache) puts everything back as it was.

// Fast loads finish before this, so the bar doesn't flash.
const BAR_DELAY_MS = 150;

let barTimer = null;

function bar() {
    return document.getElementById('page-loading-bar');
}

function showBar() {
    clearTimeout(barTimer);
    barTimer = setTimeout(() => {
        if (bar()) bar().hidden = false;
    }, BAR_DELAY_MS);
}

// Disables the button and puts the casita spinner in it (also used by push.js while it subscribes).
export function markBusy(button) {
    const template = document.getElementById('spinner-template');
    if (!button || button.disabled || !template) return;

    button.disabled = true;
    button.dataset.busy = '';
    button.prepend(template.content.cloneNode(true));
}

export function markIdle(button) {
    button.disabled = false;
    delete button.dataset.busy;
    button.querySelector('.spinner')?.remove();
}

function reset() {
    clearTimeout(barTimer);
    if (bar()) bar().hidden = true;

    document.querySelectorAll('[data-busy]').forEach(markIdle);
}

function isPageNavigation(event, link) {
    const opensElsewhere = (link.target && link.target !== '_self') || link.hasAttribute('download');
    const withModifier = event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey;
    const otherSite = link.origin !== window.location.origin;
    const samePage = link.pathname === window.location.pathname && link.search === window.location.search;
    const samePageAnchor = link.getAttribute('href').startsWith('#') || (samePage && link.hash !== '');

    return !event.defaultPrevented && !opensElsewhere && !withModifier && !otherSite && !samePageAnchor;
}

document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href]');
    if (link && isPageNavigation(event, link)) showBar();
});

document.addEventListener('submit', (event) => {
    // After the other handlers: a form handled by JS (preventDefault) doesn't navigate.
    setTimeout(() => {
        if (event.defaultPrevented) return;

        showBar();
        const form = event.target;
        if (form.method === 'post') markBusy(event.submitter ?? form.querySelector('[type="submit"]'));
    });
});

window.addEventListener('pageshow', (event) => {
    if (event.persisted) reset();
});
