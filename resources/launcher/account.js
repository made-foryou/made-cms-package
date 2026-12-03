/*
 * Made CMS: the account menu (design 1.6, 3.3 and 19.8c).
 *
 * The menu is a details element in the header of the shell, in the bar of the edit shell and in the edit bar on the
 * site; without this script it opens by itself and Uitloggen posts. The script makes it a menu button: a click or
 * Enter opens it with the focus on the first item (arrow down too, arrow up on the last), the arrow keys, Home and End
 * go along the items, and Escape closes it with the focus back on the button. A click beside it closes it as well and
 * gives the button the focus only when nothing else took it; the focus leaving the menu (Tab, a click in the frame of
 * the edit shell) closes it where the focus went. Choosing an item closes it.
 *
 * One script for the three places: it listens on the document and finds the menu in the path of an event, so it also
 * reaches into the open shadow root of the launcher, also one built after this script ran. Escape stops at the menu
 * while it is open, so it never closes the side menu or a choice of the bar at the same time.
 */

const MENU = 'details[data-account]';
const ITEM = '[role="menuitem"]';

let open = null;

/** The menu that is open, forgetting one that another script closed (the launcher, logging out). */
function current() {
    if (open !== null && ! open.open) {
        open = null;
    }

    return open;
}

/** The account menu an event happened in, also inside a shadow root, or null. */
function menuOf(event) {
    return event.composedPath().find((node) => node instanceof Element && node.matches(MENU)) ?? null;
}

function buttonOf(menu) {
    return menu.querySelector(':scope > summary');
}

function itemsOf(menu) {
    return [...menu.querySelectorAll(ITEM)].filter((item) => ! item.closest('[hidden]'));
}

/** The element that has the focus, also inside a shadow root. */
function focused() {
    let element = document.activeElement;

    while (element?.shadowRoot?.activeElement) {
        element = element.shadowRoot.activeElement;
    }

    return element;
}

function show(menu, item = 'first') {
    if (open !== null && open !== menu) {
        hide(open, false);
    }

    menu.open = true;
    buttonOf(menu)?.setAttribute('aria-expanded', 'true');
    open = menu;

    const items = itemsOf(menu);

    (item === 'last' ? items.at(-1) : items[0])?.focus();
}

function hide(menu, refocus) {
    menu.open = false;
    buttonOf(menu)?.setAttribute('aria-expanded', 'false');

    if (open === menu) {
        open = null;
    }

    if (refocus) {
        buttonOf(menu)?.focus();
    }
}

/** Moves the focus along the items: by a step from the focused one, wrapping around, or to the first or the last. */
function move(menu, where) {
    const items = itemsOf(menu);
    const at = items.indexOf(focused());

    if (items.length === 0) {
        return;
    }

    const next = {
        first: 0,
        last: items.length - 1,
        next: at < 0 ? 0 : (at + 1) % items.length,
        previous: at < 0 ? items.length - 1 : (at - 1 + items.length) % items.length,
    }[where];

    items[next].focus();
}

document.addEventListener('click', (event) => {
    current();

    const menu = menuOf(event);
    const path = event.composedPath();

    if (menu !== null && path.includes(buttonOf(menu))) {
        event.preventDefault();

        if (menu.open) {
            hide(menu, true);
        } else {
            show(menu);
        }

        return;
    }

    if (menu !== null && menu === open) {
        // An item does what it does (a link, the panel of Wat is er nieuw, the logout form); the menu goes.
        if (path.some((node) => node instanceof Element && node.matches(ITEM))) {
            hide(menu, false);
        }

        return;
    }

    if (open !== null) {
        const beside = open;

        hide(beside, false);

        // A click on nothing to operate leaves the focus nowhere, or on a region that only holds it for a script (the
        // bar, the title of a screen): then it goes back to the button. A control that took it keeps it.
        const at = focused();

        if (at === null || at === document.body || at.getAttribute('tabindex') === '-1') {
            buttonOf(beside)?.focus();
        }
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && current() !== null) {
        event.preventDefault();
        event.stopPropagation();
        hide(open, true);

        return;
    }

    const menu = menuOf(event);

    if (menu === null) {
        return;
    }

    if (event.composedPath()[0] === buttonOf(menu)) {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            show(menu, event.key === 'ArrowUp' ? 'last' : 'first');
        }

        return;
    }

    const where = { ArrowDown: 'next', ArrowUp: 'previous', Home: 'first', End: 'last' }[event.key];

    if (menu.open && where !== undefined) {
        event.preventDefault();
        move(menu, where);
    }
}, true);

document.addEventListener('focusin', (event) => {
    if (current() !== null && menuOf(event) !== open) {
        hide(open, false);
    }
});

// The frame of the edit shell takes the focus without a focusin here.
window.addEventListener('blur', () => {
    if (current() !== null) {
        hide(open, false);
    }
});

// The browser opens a details element by itself too (finding text in the page): the button follows it.
document.addEventListener('toggle', (event) => {
    const menu = event.target instanceof Element && event.target.matches(MENU) ? event.target : null;

    if (menu === null) {
        return;
    }

    buttonOf(menu)?.setAttribute('aria-expanded', String(menu.open));

    if (menu.open) {
        open = menu;
    } else if (open === menu) {
        open = null;
    }
}, true);
