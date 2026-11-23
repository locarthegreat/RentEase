/*
 * Slow-network loading screen.
 *
 * Every form submission (login, saving a tenant, adding a room, deleting a
 * record, ...) and every fetch call is watched here. The screen only appears
 * when the operation is still running after a short delay, so quick requests
 * never flash a loading notice.
 */

const SHOW_DELAY = 400;
const MIN_VISIBLE = 400;
const MAX_VISIBLE = 45000;

let defaultMessage = '';
let showTimer;
let hideTimer;
let maxTimer;
let pendingOperations = 0;
let shownAt = 0;

const NAVIGATION_FLAG = 'rentease-loading';

const loadingScreen = () => document.querySelector('[data-loading-screen]');

// Records that an action is navigating to another page, so the loading screen
// can continue running on the next page until that page is ready.
const markNavigation = () => {
    try {
        window.sessionStorage.setItem(NAVIGATION_FLAG, '1');
    } catch (error) {
        // Storage may be unavailable; the screen then only covers this page.
    }
};

const clearNavigation = () => {
    try {
        window.sessionStorage.removeItem(NAVIGATION_FLAG);
    } catch (error) {
        // Storage may be unavailable; there is nothing to clear.
    }
};

// SweetAlert popups already show their own loading state.
const isBlocked = () => Boolean(document.querySelector('.swal2-container'));

const show = (message) => {
    const element = loadingScreen();

    if (!element || isBlocked()) {
        return;
    }

    const messageElement = element.querySelector('[data-loading-screen-message]');

    if (messageElement) {
        messageElement.textContent = message || defaultMessage;
    }

    element.classList.add('is-visible');
    element.setAttribute('aria-hidden', 'false');
    document.body.classList.add('loading-screen-open');
    shownAt = Date.now();
    window.clearTimeout(maxTimer);
    maxTimer = window.setTimeout(hide, MAX_VISIBLE);
};

const hide = () => {
    window.clearTimeout(maxTimer);

    const element = loadingScreen();

    if (element) {
        element.classList.remove('is-visible');
        element.setAttribute('aria-hidden', 'true');
    }

    document.body.classList.remove('loading-screen-open');
    document.documentElement.classList.remove('loading-screen-active');
    shownAt = 0;
};

const begin = (options = {}) => {
    pendingOperations += 1;
    window.clearTimeout(hideTimer);
    window.clearTimeout(showTimer);
    showTimer = window.setTimeout(() => {
        // A prevented submission (confirm dialog, validation) is not an operation.
        if (options.isCancelled?.()) {
            pendingOperations = Math.max(0, pendingOperations - 1);
            clearNavigation();

            return;
        }

        if (pendingOperations === 0) {
            return;
        }

        show(options.message);
    }, SHOW_DELAY);
};

const end = () => {
    pendingOperations = Math.max(0, pendingOperations - 1);

    if (pendingOperations > 0) {
        return;
    }

    window.clearTimeout(showTimer);
    window.clearTimeout(hideTimer);

    const elapsed = shownAt ? Date.now() - shownAt : MIN_VISIBLE;
    hideTimer = window.setTimeout(hide, Math.max(0, MIN_VISIBLE - elapsed));
};

// A page restored from the browser cache must never keep the loading screen.
const reset = () => {
    pendingOperations = 0;
    window.clearTimeout(showTimer);
    window.clearTimeout(hideTimer);
    hide();
};

window.RentEaseLoading = { show, hide, reset };

document.addEventListener('DOMContentLoaded', () => {
    defaultMessage = document.querySelector('[data-loading-screen-message]')?.textContent.trim() ?? '';

    // An action navigated to this page: the screen has been spinning since the
    // previous page and stays visible until this page is ready to use.
    if (document.documentElement.classList.contains('loading-screen-active')) {
        window.addEventListener('load', hide, { once: true });
    }

    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (event.defaultPrevented || form.hasAttribute('data-skip-loading')) {
            return;
        }

        markNavigation();
        begin({
            message: form.dataset.loadingMessage,
            isCancelled: () => event.defaultPrevented,
        });
    });

    // Confirmed actions submit their form directly after the SweetAlert dialog.
    const nativeSubmit = window.HTMLFormElement.prototype.submit;

    window.HTMLFormElement.prototype.submit = function (...args) {
        if (! this.hasAttribute('data-skip-loading')) {
            markNavigation();
            begin({ message: this.dataset.loadingMessage });
        }

        return nativeSubmit.apply(this, args);
    };

    // Report previews and other background requests report their own completion,
    // including downloads where the current page stays open.
    const nativeFetch = window.fetch?.bind(window);

    if (nativeFetch) {
        window.fetch = (...args) => {
            begin();

            try {
                return nativeFetch(...args).finally(end);
            } catch (error) {
                end();

                throw error;
            }
        };
    }

    window.addEventListener('pageshow', reset);
});
