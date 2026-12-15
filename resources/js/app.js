import Alpine from 'alpinejs';

const FOCUSABLE_SELECTOR = [
    'a[href]',
    'area[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(', ');

Alpine.directive('modal-trap', (el, { expression }, { effect, evaluateLater, cleanup }) => {
    const evaluate = evaluateLater(expression);
    let previousActiveElement = null;
    let previousOverflow = '';
    let active = false;

    const getFocusable = () =>
        Array.from(el.querySelectorAll(FOCUSABLE_SELECTOR)).filter(
            (node) => node.offsetParent !== null && !node.hasAttribute('inert')
        );

    const onKeydown = (event) => {
        if (!active || event.key !== 'Tab') {
            return;
        }

        const focusable = getFocusable();

        if (focusable.length === 0) {
            event.preventDefault();
            el.focus();
            return;
        }

        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (event.shiftKey) {
            if (document.activeElement === first || !el.contains(document.activeElement)) {
                event.preventDefault();
                last.focus();
            }
        } else if (document.activeElement === last || !el.contains(document.activeElement)) {
            event.preventDefault();
            first.focus();
        }
    };

    const activate = () => {
        if (active) {
            return;
        }

        active = true;
        previousActiveElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        document.addEventListener('keydown', onKeydown);

        requestAnimationFrame(() => {
            if (!active) {
                return;
            }

            if (!el.contains(document.activeElement)) {
                const focusable = getFocusable();

                if (focusable.length > 0) {
                    focusable[0].focus();
                } else {
                    if (!el.hasAttribute('tabindex')) {
                        el.setAttribute('tabindex', '-1');
                    }
                    el.focus();
                }
            }
        });
    };

    const deactivate = () => {
        if (!active) {
            return;
        }

        active = false;
        document.removeEventListener('keydown', onKeydown);
        document.body.style.overflow = previousOverflow;

        if (previousActiveElement && previousActiveElement.isConnected) {
            previousActiveElement.focus();
        }

        previousActiveElement = null;
    };

    effect(() => {
        evaluate((value) => {
            if (value) {
                activate();
            } else {
                deactivate();
            }
        });
    });

    cleanup(() => {
        deactivate();
    });
});

window.Alpine = Alpine;

const SKELETON_SKIP_PATH_PATTERN = /(\/export\b|\/download\b|\/cetak\b|\/print\b|\.(pdf|xlsx?|csv|zip|png|jpe?g)$)/i;

let skeletonShowTimer = null;
let skeletonSafetyTimer = null;

Alpine.store('pageLoading', {
    active: false,

    schedule(delay = 150) {
        this.clearTimers();

        skeletonShowTimer = window.setTimeout(() => {
            this.active = true;
            skeletonSafetyTimer = window.setTimeout(() => {
                this.active = false;
            }, 12000);
        }, delay);
    },

    show() {
        this.clearTimers();
        this.active = true;
    },

    hide() {
        this.clearTimers();
        this.active = false;
    },

    clearTimers() {
        if (skeletonShowTimer !== null) {
            window.clearTimeout(skeletonShowTimer);
            skeletonShowTimer = null;
        }
        if (skeletonSafetyTimer !== null) {
            window.clearTimeout(skeletonSafetyTimer);
            skeletonSafetyTimer = null;
        }
    },
});

window.PageSkeleton = {
    show: () => Alpine.store('pageLoading').show(),
    hide: () => Alpine.store('pageLoading').hide(),
};

function isNavigableLink(anchor, event) {
    if (
        !anchor ||
        event.defaultPrevented ||
        event.button !== 0 ||
        event.metaKey ||
        event.ctrlKey ||
        event.shiftKey ||
        event.altKey
    ) {
        return false;
    }

    if (
        anchor.hasAttribute('download') ||
        anchor.hasAttribute('data-no-skeleton') ||
        anchor.closest('[data-no-skeleton]') ||
        (anchor.target && anchor.target !== '_self')
    ) {
        return false;
    }

    const rawHref = anchor.getAttribute('href');
    if (
        !rawHref ||
        rawHref.startsWith('#') ||
        rawHref.startsWith('javascript:') ||
        rawHref.startsWith('mailto:') ||
        rawHref.startsWith('tel:')
    ) {
        return false;
    }

    let url;
    try {
        url = new URL(anchor.href, window.location.href);
    } catch {
        return false;
    }

    if (url.origin !== window.location.origin) {
        return false;
    }

    if (url.href === window.location.href) {
        return false;
    }

    if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) {
        return false;
    }

    if (SKELETON_SKIP_PATH_PATTERN.test(url.pathname)) {
        return false;
    }

    return true;
}

document.addEventListener('click', (event) => {
    const anchor = event.target instanceof Element ? event.target.closest('a[href]') : null;
    if (isNavigableLink(anchor, event)) {
        Alpine.store('pageLoading').schedule(150);
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target instanceof HTMLFormElement ? event.target : null;
    if (
        !form ||
        event.defaultPrevented ||
        form.hasAttribute('data-no-skeleton') ||
        form.closest('[data-no-skeleton]') ||
        (form.target && form.target !== '_self')
    ) {
        return;
    }

    const action = form.getAttribute('action') || window.location.href;
    if (SKELETON_SKIP_PATH_PATTERN.test(action)) {
        return;
    }

    Alpine.store('pageLoading').schedule(150);
});

window.addEventListener('pageshow', () => {
    Alpine.store('pageLoading').hide();
});

document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') {
        Alpine.store('pageLoading').hide();
    }
});

if (document.readyState === 'complete') {
    Alpine.start();
} else {
    document.addEventListener(
        'DOMContentLoaded',
        () => {
            Alpine.start();
        },
        { once: true }
    );
}
