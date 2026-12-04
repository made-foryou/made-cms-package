/*
 * Made CMS: the panel of Wat is er nieuw (design 1.2, dark 2.2, phone 1.8).
 *
 * Every link with data-whats-new-open (the pill in the header, the card and the line at the foot of Start) goes to the
 * page of every version, the way without a script; the script makes them say that they open a dialog, and a plain
 * click opens the panel beside the page instead, as a modal dialog. Opening it is reading it: the version is noted as seen at once (POST made-cms/whats-new/seen, keepalive, so
 * following a link in the panel does not stop it), and once that is stored, closing the panel takes away what announced
 * the news (data-whats-new-news: the card, the pill and the badge in the menu). The focus goes back to the link that
 * opened the panel, or when that link went with the news to the element data-return names: the title of a screen, or
 * the bar of the edit shell, where the line in the bar opened it.
 *
 * The panel closes with its cross, Escape and a click beside it: pressed and let go on the dialog itself, which the
 * head, the versions and the foot fill. A folded version opens with its button (data-whats-new-fold), in the panel and
 * on the page of every version, which loads this script for that alone. "Melding sluiten" on the card
 * (form[data-whats-new-dismiss]) notes the version as seen without the panel and falls back to the form when the
 * request fails. "Sluiten" on the line in the edit bar is a button (button[data-whats-new-dismiss]) that never
 * falls back: a form would reload the shell before the side panel stored what it holds, so the line simply stays.
 *
 * Its config is JSON on the dialog: the token and the address that notes a version as seen.
 */

function configOf(element) {
    try {
        return JSON.parse(element.dataset.config ?? '');
    } catch {
        return null;
    }
}

/** Whether a click opens the panel: the main button without a key that asks the browser for another tab or window. */
function plainClick(event) {
    return ! event.defaultPrevented && event.button === 0 && ! event.metaKey && ! event.ctrlKey && ! event.shiftKey && ! event.altKey;
}

function start(dialog, config) {
    let opener = null;
    // The request that notes the version as seen, once per page while it succeeds: a promise of whether it did.
    let seen = null;
    let pressedBackdrop = false;

    function noteSeen() {
        seen ??= fetch(config.seen_url, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': config.csrf_token ?? '',
                'X-Requested-With': 'XMLHttpRequest',
            },
        }).then((response) => response.ok, () => false);

        return seen.then((noted) => {
            if (! noted) {
                seen = null;
            }

            return noted;
        });
    }

    /**
     * The focus after the news went: the element that had it while it is still there, or the button of the menu it is
     * in once that menu closed (the item of the account menu), else the element the dialog names to return to
     * (data-return: the title of the page, or the bar of the edit shell).
     */
    function settleFocus(element) {
        const folded = element?.closest('details:not([open])');

        if (folded) {
            folded.querySelector(':scope > summary')?.focus();

            return;
        }

        if (element?.isConnected) {
            element.focus();

            return;
        }

        const rest = document.getElementById(dialog.dataset.return || 'made-cms-titel');

        if (rest) {
            rest.tabIndex = -1;
            rest.focus();
        }
    }

    /** Notes the version as seen without the panel: once that is stored, the news goes and the focus finds a place. */
    function dismiss(fallback) {
        noteSeen().then((noted) => {
            if (! noted) {
                fallback();

                return;
            }

            dropNews();
            settleFocus(null);
        });
    }

    function dropNews() {
        document.querySelectorAll('[data-whats-new-news]').forEach((element) => element.remove());
    }

    function open(link) {
        if (dialog.open) {
            return;
        }

        opener = link;
        dialog.showModal();
        link.setAttribute('aria-expanded', 'true');
        dialog.querySelector('[data-whats-new-close]')?.focus();
        noteSeen();
    }

    /** Whether a pointer is beside the panel: on the dialog itself and outside its box, which its parts fill. */
    function beside(event) {
        if (event.target !== dialog) {
            return false;
        }

        const box = dialog.getBoundingClientRect();

        return event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom;
    }

    document.querySelectorAll('a[data-whats-new-open]').forEach((link) => {
        link.setAttribute('aria-haspopup', 'dialog');
        link.setAttribute('aria-expanded', 'false');
    });

    document.addEventListener('click', (event) => {
        const link = event.target instanceof Element ? event.target.closest('a[data-whats-new-open]') : null;

        if (link === null || ! plainClick(event)) {
            return;
        }

        event.preventDefault();
        open(link);
    });

    dialog.querySelector('[data-whats-new-close]')?.addEventListener('click', () => dialog.close());

    dialog.addEventListener('pointerdown', (event) => {
        pressedBackdrop = beside(event);
    });

    dialog.addEventListener('click', (event) => {
        if (pressedBackdrop && beside(event)) {
            dialog.close();
        }

        pressedBackdrop = false;
    });

    dialog.addEventListener('close', () => {
        const from = opener;

        opener = null;
        from?.setAttribute('aria-expanded', 'false');

        (seen ?? Promise.resolve(false)).then((noted) => {
            if (noted) {
                dropNews();
            }

            settleFocus(from);
        });
    });

    document.querySelectorAll('form[data-whats-new-dismiss]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            dismiss(() => form.submit());
        });
    });

    document.querySelectorAll('button[data-whats-new-dismiss]').forEach((button) => {
        if (button.form === null) {
            button.addEventListener('click', () => dismiss(() => {}));
        }
    });
}

/**
 * The versions fold in the panel and on the page alike: the server renders an earlier version folded with its button
 * hidden, so a page without a script shows no button that does nothing; the script shows the buttons and opens and
 * closes what each one controls.
 */
function startFolds() {
    document.querySelectorAll('[data-whats-new-fold]').forEach((fold) => {
        fold.hidden = false;
    });

    document.addEventListener('click', (event) => {
        const fold = event.target instanceof Element ? event.target.closest('[data-whats-new-fold]') : null;
        const contents = fold === null ? null : document.getElementById(fold.getAttribute('aria-controls') ?? '');

        if (fold === null || contents === null) {
            return;
        }

        const opens = fold.getAttribute('aria-expanded') !== 'true';

        fold.setAttribute('aria-expanded', String(opens));
        contents.hidden = ! opens;

        const text = fold.querySelector('span');

        if (text) {
            text.textContent = opens ? fold.dataset.textOpen : fold.dataset.textFolded;
        }
    });
}

startFolds();

const dialog = document.querySelector('dialog[data-whats-new]');
const config = dialog ? configOf(dialog) : null;

if (dialog && config) {
    start(dialog, config);
}
