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
