const entryOverlay = document.querySelector('[data-site-entry]');
const identityOverlay = document.querySelector('[data-identity-overlay]');
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const seenKey = 'zentrix.entry.seen';
const externalExitKey = 'zentrix.entry.external-exit';
const internalNavigationKey = 'zentrix.entry.internal-navigation';

function readSessionValue(key) {
    try {
        return window.sessionStorage.getItem(key);
    } catch {
        return null;
    }
}

function writeSessionValue(key, value) {
    try {
        window.sessionStorage.setItem(key, value);
    } catch {
        // The animation remains available when browser storage is restricted.
    }
}

function removeSessionValue(key) {
    try {
        window.sessionStorage.removeItem(key);
    } catch {
        // Storage is optional for the entry experience.
    }
}

function playEntrySequence() {
    if (!entryOverlay) {
        return;
    }

    entryOverlay.hidden = false;
    entryOverlay.classList.remove('is-playing');
    void entryOverlay.offsetWidth;
    entryOverlay.classList.add('is-playing');

    window.setTimeout(() => {
        entryOverlay.hidden = true;
        entryOverlay.classList.remove('is-playing');
    }, reducedMotion ? 180 : 1580);
}

const navigation = performance.getEntriesByType('navigation')[0];
const navigationType = navigation?.type ?? 'navigate';
const referrerOrigin = (() => {
    if (!document.referrer) {
        return null;
    }

    try {
        return new URL(document.referrer).origin;
    } catch {
        return null;
    }
})();
const referrerIsExternal = referrerOrigin !== null && referrerOrigin !== window.location.origin;
const referrerIsSameOrigin = referrerOrigin === window.location.origin;
const returningFromExternal = Boolean(readSessionValue(externalExitKey)) || referrerIsExternal;
const recentlyNavigatedInternally = Number(readSessionValue(internalNavigationKey) ?? 0) > Date.now() - 10000;
const firstEntry = readSessionValue(seenKey) !== '1' && !referrerIsSameOrigin;
const directEntry = navigationType === 'navigate' && !document.referrer && !recentlyNavigatedInternally;
const identityTransitionIsActive = identityOverlay instanceof HTMLElement && !identityOverlay.hidden;

removeSessionValue(externalExitKey);
removeSessionValue(internalNavigationKey);
writeSessionValue(seenKey, '1');

if (!identityTransitionIsActive && (firstEntry || navigationType === 'reload' || returningFromExternal || directEntry)) {
    playEntrySequence();
}

window.addEventListener('pageshow', (event) => {
    if (event.persisted && readSessionValue(externalExitKey)) {
        removeSessionValue(externalExitKey);
        playEntrySequence();
    }
});

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element) || event.defaultPrevented
        || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    const link = event.target.closest('a[href]');
    if (!(link instanceof HTMLAnchorElement) || link.hasAttribute('download')
        || (link.target && link.target !== '_self')) {
        return;
    }

    let destination;
    try {
        destination = new URL(link.href, window.location.href);
    } catch {
        return;
    }

    if (!['http:', 'https:'].includes(destination.protocol)) {
        return;
    }

    if (destination.origin !== window.location.origin) {
        writeSessionValue(externalExitKey, '1');
        return;
    }

    const currentUrl = `${window.location.origin}${window.location.pathname}${window.location.search}`;
    if (`${destination.origin}${destination.pathname}${destination.search}` !== currentUrl) {
        writeSessionValue(internalNavigationKey, String(Date.now()));
    }

    if (!link.hasAttribute('data-identity-transition') || !identityOverlay) {
        return;
    }

    event.preventDefault();
    identityOverlay.hidden = false;
    identityOverlay.setAttribute('aria-hidden', 'false');
    identityOverlay.classList.remove('is-playing');
    void identityOverlay.offsetWidth;
    identityOverlay.classList.add('is-playing');

    window.setTimeout(() => {
        window.location.assign(destination.href);
    }, reducedMotion ? 180 : 700);
});

document.addEventListener('submit', (event) => {
    if (!(event.target instanceof HTMLFormElement)
        || (event.target.target && event.target.target !== '_self')) {
        return;
    }

    try {
        const destination = new URL(event.target.action || window.location.href, window.location.href);
        writeSessionValue(
            destination.origin === window.location.origin ? internalNavigationKey : externalExitKey,
            String(Date.now()),
        );
    } catch {
        return;
    }
});
