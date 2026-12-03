/*
 * Made CMS: the panel of Wat is er nieuw (design 1.2, dark 2.2, phone 1.8).
 *
 * Every link with data-whats-new-open (the pill in the header, the card and the line at the foot of Start) goes to the
 * page of every version, the way without a script; the script makes them say that they open a dialog, and a plain
 * click opens the panel beside the page instead, as a modal dialog. Opening it is reading it: the version is noted as seen at once (POST made-cms/whats-new/seen, keepalive, so
 * following a link in the panel does not stop it), and once that is stored, closing the panel takes away what announced
 * the news (data-whats-new-news: the card, the pill and the badge in the menu). The focus goes back to the link that
 * opened the panel, or to the title of the page when that link went with the news.
 *
 * The panel closes with its cross, Escape and a click beside it: pressed and let go on the dialog itself, which the
 * head, the versions and the foot fill. A folded version opens with its button (data-whats-new-fold). "Melding sluiten"
 * on the card (form[data-whats-new-dismiss]) notes the version as seen without the panel and falls back to the form
 * when the request fails.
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

    /** The focus after the news went: the element that had it while it is still there, else the title of the page. */
    function settleFocus(element) {
        if (element?.isConnected) {
            element.focus();

            return;
        }

        const title = document.getElementById('made-cms-titel');

        if (title) {
            title.tabIndex = -1;
            title.focus();
        }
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

            noteSeen().then((noted) => {
                if (! noted) {
                    form.submit();

                    return;
                }

                dropNews();
                settleFocus(null);
            });
        });
    });
}

const dialog = document.querySelector('dialog[data-whats-new]');
const config = dialog ? configOf(dialog) : null;

if (dialog && config) {
    start(dialog, config);
}
