const entryOverlay = document.querySelector('[data-site-entry]');
const identityOverlay = document.querySelector('[data-identity-overlay]');
const workspaceEntrySequence = entryOverlay?.querySelector('[data-workspace-entry-sequence]');
const workspaceEntryOnLoad = entryOverlay?.hasAttribute('data-workspace-entry-on-load') ?? false;
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const externalExitKey = 'zentrix.entry.external-exit';
const internalNavigationKey = 'zentrix.entry.internal-navigation';
let entryAnimationTimeout = null;
let workspaceEntryInProgress = false;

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

function clearEntryAnimationTimeout() {
    if (entryAnimationTimeout !== null) {
        window.clearTimeout(entryAnimationTimeout);
        entryAnimationTimeout = null;
    }
}

function hideEntryOverlay() {
    if (!entryOverlay) {
        return;
    }

    entryOverlay.hidden = true;
    entryOverlay.setAttribute('aria-hidden', 'true');
    entryOverlay.classList.remove('is-playing', 'is-workspace-playing', 'is-workspace-arrival');
    workspaceEntrySequence?.setAttribute('aria-hidden', 'true');
}

function beginEntryOverlay(animationClass) {
    if (!entryOverlay) {
        return false;
    }

    clearEntryAnimationTimeout();
    entryOverlay.hidden = false;
    entryOverlay.setAttribute('aria-hidden', 'false');
    workspaceEntrySequence?.setAttribute(
        'aria-hidden',
        animationClass === 'is-workspace-playing' ? 'false' : 'true',
    );
    entryOverlay.classList.remove('is-playing', 'is-workspace-playing');
    void entryOverlay.offsetWidth;
    entryOverlay.classList.add(animationClass);

    return true;
}

function playEntrySequence() {
    if (!beginEntryOverlay('is-playing')) {
        return;
    }

    entryAnimationTimeout = window.setTimeout(() => {
        entryAnimationTimeout = null;
        hideEntryOverlay();
    }, reducedMotion ? 180 : 1580);
}

function playWorkspaceEntry(destination) {
    if (!beginEntryOverlay('is-workspace-playing')) {
        workspaceEntryInProgress = false;
        console.error('Workspace entry animation could not start because its overlay is missing.');
        return;
    }

    entryAnimationTimeout = window.setTimeout(() => {
        entryAnimationTimeout = null;
        window.location.assign(destination.href);
    }, reducedMotion ? 650 : 3500);
}

function playWorkspaceArrival() {
    if (!beginEntryOverlay('is-workspace-playing')) {
        return;
    }

    entryOverlay.classList.add('is-workspace-arrival');
    workspaceEntryInProgress = true;
    entryAnimationTimeout = window.setTimeout(() => {
        entryAnimationTimeout = null;
        workspaceEntryInProgress = false;
        hideEntryOverlay();
    }, reducedMotion ? 650 : 3500);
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
const returningFromExternal = Boolean(readSessionValue(externalExitKey)) || referrerIsExternal;
const recentlyNavigatedInternally = Number(readSessionValue(internalNavigationKey) ?? 0) > Date.now() - 10000;
const directEntry = navigationType === 'navigate' && !document.referrer && !recentlyNavigatedInternally;
const identityTransitionIsActive = identityOverlay instanceof HTMLElement && !identityOverlay.hidden;

removeSessionValue(externalExitKey);
removeSessionValue(internalNavigationKey);

if (workspaceEntryOnLoad) {
    playWorkspaceArrival();
} else if (!identityTransitionIsActive && (navigationType === 'reload' || returningFromExternal || directEntry)) {
    playEntrySequence();
}

window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }

    workspaceEntryInProgress = false;
    clearEntryAnimationTimeout();
    hideEntryOverlay();

    if (readSessionValue(externalExitKey)) {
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

    if (link.hasAttribute('data-workspace-entry')) {
        if (destination.origin !== window.location.origin) {
            return;
        }

        if (!entryOverlay || !workspaceEntrySequence) {
            console.error('Workspace entry animation could not start because its markup is missing.');
            return;
        }

        event.preventDefault();
        if (workspaceEntryInProgress) {
            return;
        }

        workspaceEntryInProgress = true;
        playWorkspaceEntry(destination);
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
