// The lists of the pages screen (design 15.1, the blocks of 5.1): moving a page by dragging its grip or with the
// buttons of its row. The block of the main menu holds the tree; each other menu of the site a flat list in its own
// order (data-levels="1"), where a page only goes up and down. A page stays in the list it is dragged in.
//
// One request per move (PUT …/position, MovePage, or PUT …/menus/{menu}/position, MovePageInMenu). The script never
// draws a list itself: after every answer, also a refusal, it reads the screen again and takes the lists and the menu
// from it, so the server's markup is the only one and a list always shows how the pages are stored.
//
// Searching and filtering is one plain form (data-pages-filters) that works without this script. The script shows the
// pages of every tick and switch at once, of typing after a pause, and of a chip, "Wis filters" or a tag of a row,
// without leaving the screen: it reads the screen again at that address and takes the parts that follow the pages from
// it. A tick keeps the windows as they are, so an open window and the focus stay; Klaar and Escape only close it. One
// window is open at a time, a window of the search or of the tags of a row. What a search finds is one flat list that
// moves nothing: the server leaves out its grips and buttons.
//
// An arrow collapses the pages under a page. The server draws the start (collapsed from PagesResponse::COLLAPSE_FROM
// pages); the browser remembers per site what an editor opened and closed, and a page it remembers nothing of keeps
// the start. A collapsed page holds its pages as hidden rows: a place never goes under a hidden page, so a page moved
// under a collapsed page goes last under it, and that page opens.
//
// The rules of a place live once, in place(): the buttons and dragging both ask it. They are the list's own, not the
// server's: nothing goes before or under the home page, and the tree hangs no page deeper than config.depth levels
// ("Ligt onder" on the page itself and MovePage go deeper); a list of another menu has one level.
//
// A block opens and closes without this script (details); the browser remembers per site what an editor closed.
//
// The screen Categorieën under Nieuws uses it to move a category in its one flat list (data-categories), by its grip
// or with the arrows, and reads the screen again after every move as the tree does.
//
// The news screen uses this script too, for its search, its filters, its groups and its rounds of articles: it has the
// same markup (data-pages, data-swap, data-block) and no list to move a page in (data-tree). The keys of its groups hold
// an underscore (NewsResponse::UPCOMING, LIVE), which no key of a menu holds, so their state never meets a block's.
//
// The screen Formulieren uses only its groups that fold (FormsResponse::OPEN, REST), in the same markup.
//
// The window with the tags of a row is a plain form that works without this script, with only the tags of the page.
// The script fills it with every tag (template[data-tag-options], with their counts), keeps the ticks of the page,
// hides the tags that do not hold what the editor types and says what "Maak" makes; Escape or a click beside it
// closes it without saving. It decides nothing: the server makes, finds and refuses a tag.

const host = document.querySelector('[data-pages]');
const lists = () => [...(host?.querySelectorAll('[data-tree]') ?? [])];
const listOf = (element) => element.closest('[data-tree]');
const listAt = (key) => host?.querySelector('[data-tree][data-list="' + key + '"]') ?? null;

if (host !== null) {
    const config = JSON.parse(host.dataset.config ?? '{}');
    const texts = config.texts ?? {};
    const limit = Number(config.depth ?? 3);
    const slot = (name) => host.querySelector('[data-slot="' + name + '"]');
    const EDGE = 64;

    let busy = false;
    let dragging = null;

    /* Fills :placeholders like Laravel does: the longest name first, so :n never eats into :name. */
    const format = (text, replace = {}) => Object.keys(replace)
        .sort((a, b) => b.length - a.length)
        .reduce((result, key) => result.replaceAll(':' + key, String(replace[key])), text ?? '');

    function announce(text) {
        const region = slot('tree-announce');

        region.textContent = '';
        window.setTimeout(() => {
            region.textContent = text;
        }, 50);
    }

    /* The message above the tree when a move did not work; it stays until it is closed or the next move. */
    function notice(text) {
        const shelf = slot('tree-notice');

        if (text === null) {
            shelf.replaceChildren();

            return;
        }

        const box = host.querySelector('template[data-tree-notice]').content.firstElementChild.cloneNode(true);

        box.querySelector('[data-slot="tree-notice-text"]').textContent = text;
        box.querySelector('[data-slot="tree-notice-close"]').addEventListener('click', () => notice(null));
        shelf.replaceChildren(box);
    }

    /* ---------------------------------------------------------------------------------------------------------------
     * The rows and their places
     * ------------------------------------------------------------------------------------------------------------ */

    /* How many levels a list hangs a page in: the tree as deep as config.depth, the list of another menu one. */
    const levelsOf = (tree) => Number(tree?.dataset.levels ?? limit);

    /* The rows of a list, the tree of the main menu when none is given; none while a search finds nothing. */
    function rows(tree = listAt('main')) {
        const levels = levelsOf(tree);

        return [...(tree?.querySelectorAll(':scope > li.boomrij') ?? [])].map((el) => ({
            el,
            tree,
            list: tree.dataset.list,
            levels,
            id: Number(el.dataset.page),
            parent: el.dataset.parent === '' ? null : Number(el.dataset.parent),
            depth: Number(el.dataset.depth),
            home: el.hasAttribute('data-home'),
            shown: ! el.hidden,
            title: el.querySelector('.boomrij-naam')?.textContent.trim() ?? '',
            path: wholePath(el.querySelector('.boomrij-pad')),
        }));
    }

    /* The whole address of a row: a page under another shows only its last part, with the whole one as its title. */
    function wholePath(pad) {
        return pad === null ? '' : (pad.getAttribute('title') ?? pad.textContent.trim());
    }

    /* The page with the pages under it, the rows without them, and how many levels the branch reaches below the page. */
    function branch(all, row) {
        const start = all.indexOf(row);
        let end = start + 1;

        while (end < all.length && all[end].depth > row.depth) {
            end++;
        }

        const own = all.slice(start, end);

        return {
            own,
            others: [...all.slice(0, start), ...all.slice(end)],
            height: Math.max(...own.map((item) => item.depth)) - row.depth,
        };
    }

    const siblingsOf = (all, row) => all.filter((item) => item.parent === row.parent);

    /* Where the branch of others starting at a row ends: the gap after it. */
    function after(others, row) {
        let gap = others.indexOf(row) + 1;

        while (gap < others.length && others[gap].depth > row.depth) {
            gap++;
        }

        return gap;
    }

    /* The last row before a gap that shows: the rows a collapsed page holds lie between it and the gap. */
    const shownBefore = (others, gap) => others.slice(0, gap).findLast((item) => item.shown) ?? null;

    /*
     * The depths a page can take in a gap between two rows, in the order of the tree. The deepest is one below the last
     * row that shows, never under a page a collapsed page holds: in the gap after a collapsed page that is last under it.
     */
    function range(others, gap) {
        const previous = shownBefore(others, gap);
        const next = others[gap] ?? null;

        return { min: next === null ? 0 : next.depth, max: previous === null ? 0 : previous.depth + 1 };
    }

    /*
     * The place a page gets in a gap of the tree without its branch, at a depth: its parent and its place among the
     * pages there, as MovePage counts it (every sibling, the page itself left out). A place the tree does not offer
     * comes back as a reason; same is the place the page has already.
     */
    function place(all, row, gap, depth) {
        const { others, height } = branch(all, row);
        const { min, max } = range(others, gap);

        if (depth < min || depth > max) {
            return { reason: null };
        }

        let parent = null;

        for (let index = gap - 1; depth > 0 && index >= 0; index--) {
            if (others[index].depth === depth - 1) {
                parent = others[index];
                break;
            }
        }

        const parentId = parent === null ? null : parent.id;
        const home = others.findIndex((item) => item.home && item.depth === 0);

        if (depth === 0 && home >= gap) {
            return { reason: 'after_home' };
        }

        if (parent !== null && parent.home && row.parent !== parent.id) {
            return { reason: 'under_home' };
        }

        if (depth > row.depth && depth + height > row.levels - 1) {
            return { reason: 'too_deep' };
        }

        const position = others.slice(0, gap).filter((item) => item.parent === parentId && item.depth === depth).length;
        const current = siblingsOf(all, row).indexOf(row);

        return { parentId, parent, position, depth, same: parentId === row.parent && position === current };
    }

    /* The place each button of a row moves its page to, or the reason it cannot. */
    function target(all, row, direction) {
        const { others } = branch(all, row);
        const siblings = siblingsOf(all, row);
        const index = siblings.indexOf(row);

        switch (direction) {
            case 'up':
                return index === 0 ? { reason: 'first' } : place(all, row, others.indexOf(siblings[index - 1]), row.depth);
            case 'down':
                return index === siblings.length - 1 ? { reason: 'last' } : place(all, row, after(others, siblings[index + 1]), row.depth);
            case 'indent':
                return index === 0 ? { reason: 'no_previous' } : place(all, row, after(others, siblings[index - 1]), row.depth + 1);
            default: {
                const parent = all.find((item) => item.id === row.parent);

                return parent === undefined ? { reason: 'top' } : place(all, row, after(others, parent), row.depth - 1);
            }
        }
    }

    function reason(key) {
        return format(texts[key] ?? '', { levels: limit });
    }

    /* Every button of every list says whether it can move its page now, and why not. */
    function arm() {
        for (const tree of lists()) {
            const all = rows(tree);

            for (const row of all) {
                for (const button of row.el.querySelectorAll('[data-move-to]')) {
                    button.dataset.label ??= button.getAttribute('aria-label') ?? '';

                    const result = target(all, row, button.dataset.moveTo);
                    const refused = result.reason !== undefined;

                    button.setAttribute('aria-disabled', refused ? 'true' : 'false');
                    button.setAttribute('aria-label', refused && result.reason !== null
                        ? format(texts.disabled, { label: button.dataset.label, reason: reason(result.reason) })
                        : button.dataset.label);
                }
            }
        }
    }

    /* ---------------------------------------------------------------------------------------------------------------
     * Moving
     * ------------------------------------------------------------------------------------------------------------ */

    async function request(url, body) {
        const response = await fetch(url, {
            method: 'PUT',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': config.csrf_token ?? '',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(body),
        });

        let data = null;

        try {
            data = await response.json();
        } catch {
            data = null;
        }

        return { status: response.status, data };
    }

    function problem(status, data) {
        if (status === 401 || status === 419) {
            return texts.expired;
        }

        const errors = Object.values(data?.errors ?? {});

        return status === 422 && errors.length > 0 ? String([errors[0]].flat()[0]) : texts.failed;
    }

    /* Takes every part of the screen that follows the pages (data-swap: the cards, the filters, the list) and the items
     * of the menu from a screen read again; a part it keeps stays, but the parts inside it are taken. */
    function swap(page, keep = []) {
        for (const part of document.querySelectorAll('[data-swap]')) {
            if (keep.includes(part.dataset.swap)) {
                continue;
            }

            const fresh = page.querySelector('[data-swap="' + part.dataset.swap + '"]');

            if (fresh !== null) {
                part.replaceWith(document.adoptNode(fresh));
            }
        }

        const menu = page.querySelector('#made-cms-menu');

        if (menu !== null) {
            document.querySelector('#made-cms-menu')?.replaceChildren(...[...menu.childNodes].map((node) => document.adoptNode(node)));
        }

        apply();
        arm();
    }

    /* Reads the screen again at an address; the parsed screen, or null when it could not. */
    async function read(url, signal = undefined) {
        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { Accept: 'text/html' },
                signal,
            });
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');

            return response.ok && page.querySelector('[data-pages]') !== null ? page : null;
        } catch {
            return null;
        }
    }

    /* Reads the screen again and takes the parts that follow the pages from it; false when it could not. */
    async function reload() {
        const page = await read(window.location.href);

        if (page === null) {
            return false;
        }

        swap(page);

        return true;
    }

    /* What the screen reader says once the page is in its new place, read from its list as the server drew it. */
    function told(id, before, key) {
        const tree = listAt(key);
        const all = rows(tree);
        const row = all.find((item) => item.id === id);

        if (row === undefined) {
            return '';
        }

        const siblings = siblingsOf(all, row);
        const replace = { title: row.title, n: siblings.indexOf(row) + 1, m: siblings.length, path: row.path };

        if (tree.dataset.moved !== undefined) {
            return format(tree.dataset.moved, replace);
        }

        if (row.parent === before) {
            return format(texts.moved, replace);
        }

        const parent = all.find((item) => item.id === row.parent);

        return parent === undefined
            ? format(texts.moved_top, replace)
            : format(texts.moved_under, { ...replace, parent: parent.title });
    }

    async function move(row, to, focus = null) {
        if (busy || to.same) {
            return;
        }

        busy = true;
        host.setAttribute('aria-busy', 'true');
        notice(null);

        if (to.parentId !== null) {
            choose({ [to.parentId]: true });
        }

        const { status, data } = await request(row.el.dataset.move, { parent_id: to.parentId, position: to.position })
            .catch(() => ({ status: 0, data: null }));
        const reloaded = await reload();

        busy = false;
        host.removeAttribute('aria-busy');

        if (focus !== null) {
            listAt(row.list)?.querySelector('[data-page="' + row.id + '"] [data-move-to="' + focus + '"]')?.focus();
        }

        if (status !== 204) {
            notice(problem(status, data));

            return;
        }

        if (! reloaded) {
            notice(texts.failed);

            return;
        }

        announce(told(row.id, row.parent, row.list));
    }

    host.addEventListener('click', (event) => {
        const button = event.target.closest('[data-move-to]');
        const tree = button === null ? null : listOf(button);

        if (tree === null || button.getAttribute('aria-disabled') === 'true') {
            return;
        }

        const all = rows(tree);
        const row = all.find((item) => item.el.contains(button));
        const to = target(all, row, button.dataset.moveTo);

        if (to.reason === undefined) {
            move(row, to, button.dataset.moveTo);
        }
    });

    /* ---------------------------------------------------------------------------------------------------------------
     * Collapsing
     * ------------------------------------------------------------------------------------------------------------ */

    const OPEN = 'made-cms-pages-open';
    const BLOCKS = 'made-cms-pages-blocks';
    const opened = remembered(OPEN);
    const blocks = remembered(BLOCKS);

    /* What the browser remembers under a name: open or not, by the id of a page or the key of a block. */
    function remembered(name) {
        try {
            const stored = JSON.parse(window.localStorage.getItem(name) ?? '{}');

            return stored !== null && typeof stored === 'object' && ! Array.isArray(stored) ? stored : {};
        } catch {
            return {};
        }
    }

    /* Remembers choices under a name; a browser that keeps nothing still collapses, it only forgets. */
    function remember(name, kept, choices) {
        Object.assign(kept, choices);

        try {
            window.localStorage.setItem(name, JSON.stringify(kept));
        } catch {
            // Nothing to remember in.
        }
    }

    /* Opens or closes pages and remembers it. */
    const choose = (choices) => remember(OPEN, opened, choices);

    const toggleOf = (row) => row.el.querySelector(':scope > .boomrij-klap > [data-tree-toggle]');

    /*
     * Shows the screen as the editor left it: every block opens or closes as remembered, else it stays open; in the
     * tree every page that holds pages opens or closes as remembered, else as the server drew it, and a row shows while
     * every page above it is open.
     */
    function apply() {
        let closedAt = Infinity;
        let anyOpen = false;

        for (const block of host.querySelectorAll('[data-block-toggle]')) {
            const open = blocks[block.closest('[data-block]')?.dataset.block ?? ''];

            if (typeof open === 'boolean' && block.open !== open) {
                block.open = open;
            }
        }

        for (const row of rows()) {
            const button = toggleOf(row);

            if (row.depth <= closedAt) {
                closedAt = Infinity;
            }

            row.el.hidden = row.depth > closedAt;

            if (button === null) {
                continue;
            }

            const open = opened[row.id] ?? button.getAttribute('aria-expanded') === 'true';

            button.setAttribute('aria-expanded', open ? 'true' : 'false');
            button.setAttribute('aria-label', open ? button.dataset.labelCollapse : button.dataset.labelExpand);
            button.hidden = false;
            anyOpen ||= open;

            if (! open && ! row.el.hidden) {
                closedAt = row.depth;
            }
        }

        const all = host.querySelector('[data-tree-all]');

        if (all !== null) {
            all.textContent = anyOpen ? all.dataset.labelCollapse : all.dataset.labelExpand;
            all.hidden = false;
        }
    }

    host.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-tree-toggle]');
        const all = event.target.closest('[data-tree-all]');

        if (toggle !== null) {
            const row = rows().find((item) => item.el.contains(toggle));

            choose({ [row.id]: toggle.getAttribute('aria-expanded') !== 'true' });
            apply();
            arm();
        } else if (all !== null) {
            const parents = rows().filter((row) => toggleOf(row) !== null);
            const open = ! parents.some((row) => toggleOf(row).getAttribute('aria-expanded') === 'true');

            choose(Object.fromEntries(parents.map((row) => [row.id, open])));
            apply();
            arm();
        }
    });

    /* A block that opens or closes; toggle does not bubble, so the host listens while it goes down. */
    host.addEventListener('toggle', (event) => {
        const block = event.target;
        const key = block instanceof HTMLDetailsElement && block.matches('[data-block-toggle]')
            ? block.closest('[data-block]')?.dataset.block
            : undefined;

        if (key !== undefined) {
            remember(BLOCKS, blocks, { [key]: block.open });
        }
    }, true);

    /* ---------------------------------------------------------------------------------------------------------------
     * Searching and filtering in place: the form shows its pages without leaving the screen. The server reads the
     * address and draws the list; the address bar takes the address it hands back (data-address).
     * ------------------------------------------------------------------------------------------------------------ */

    const filters = host.querySelector('form[data-pages-filters]');
    const field = filters?.querySelector('input[name="q"]') ?? null;
    const popovers = () => [...host.querySelectorAll('details[data-filter-popover]')];
    const WAIT = 250;
    let generation = 0;
    let reading = null;
    let typing = 0;

    /* The address the form sends, built as the browser builds it. */
    function formAddress() {
        const url = new URL(filters.action, window.location.href);

        url.search = new URLSearchParams(new FormData(filters)).toString();

        return url;
    }

    /* Shows the screen at an address: only the newest answer counts, and one that cannot be read becomes a visit. A
     * tick keeps the windows (keep), a link takes them and the text of the field from the answer too. */
    async function refresh(url, { keep = true, focus = null } = {}) {
        const mine = ++generation;

        reading?.abort();
        reading = new AbortController();
        host.setAttribute('aria-busy', 'true');

        const page = await read(url.toString(), reading.signal);

        if (mine !== generation) {
            return;
        }

        host.removeAttribute('aria-busy');

        if (page === null) {
            window.location.assign(url.toString());

            return;
        }

        swap(page, keep ? ['filters'] : []);

        const address = host.querySelector('[data-swap="list"]')?.dataset.address;

        if (address !== undefined) {
            window.history.replaceState(window.history.state, '', address);

            if (! keep) {
                field.value = new URL(address, window.location.href).searchParams.get('q') ?? '';
            }
        }

        if (! keep) {
            // The link that was followed, when it is still there (a tag of a row); else the field.
            ((focus === null ? null : document.getElementById(focus)) ?? field).focus();
        }

        announce(slot('pages-found')?.textContent.trim() ?? '');
    }

    /* Closes a window of the search; its ticks show their pages already. */
    function close(popover, focus = false) {
        popover.open = false;

        if (focus) {
            popover.querySelector('summary').focus();
        }
    }

    if (filters !== null && field !== null) {
        filters.addEventListener('change', (event) => {
            if (event.target.matches('input[type="checkbox"]')) {
                window.clearTimeout(typing);
                refresh(formAddress());
            }
        });

        field.addEventListener('input', () => {
            // An answer for an older text never overwrites what the editor typed since.
            window.clearTimeout(typing);
            generation++;
            reading?.abort();
            typing = window.setTimeout(() => refresh(formAddress()), WAIT);
        });

        /* Enter in the field shows its pages at once; Klaar, or Enter on an option, closes its window. */
        filters.addEventListener('submit', (event) => {
            event.preventDefault();

            const inField = document.activeElement === field;
            const popover = inField ? null : (document.activeElement?.closest('[data-filter-popover]') ?? event.submitter?.closest('[data-filter-popover]') ?? null);

            if (popover !== null) {
                close(popover, true);

                return;
            }

            window.clearTimeout(typing);
            refresh(formAddress());
        });

        /* A chip, "Wis filters", a tag of a row or the next round of articles: a plain link, shown in place unless the
         * editor opens it elsewhere. The focus goes to what the link names (data-focus: the first article that came in),
         * else back to the link itself when it is still there. */
        host.addEventListener('click', (event) => {
            const link = event.target.closest('a[data-filter-link]');

            if (link === null || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            event.preventDefault();
            window.clearTimeout(typing);
            refresh(new URL(link.href), { keep: false, focus: link.dataset.focus ?? (link.id === '' ? null : link.id) });
        });

        host.addEventListener('toggle', (event) => {
            const popover = event.target;

            if (popover instanceof HTMLDetailsElement && popover.matches('[data-filter-popover]') && popover.open) {
                popovers().filter((other) => other !== popover && other.open).forEach((other) => close(other));
                pickers().filter((picker) => picker.open).forEach((picker) => shut(picker));
            }
        }, true);

        document.addEventListener('keydown', (event) => {
            const popover = popovers().find((item) => item.open);

            if (event.key === 'Escape' && popover !== undefined) {
                event.preventDefault();
                close(popover, true);
            }
        });

        document.addEventListener('click', (event) => {
            popovers().filter((popover) => popover.open && ! popover.contains(event.target)).forEach((popover) => close(popover));
        });
    }

    /* ---------------------------------------------------------------------------------------------------------------
     * Dragging: the grip takes the page with the pages under it. Up and down choose the gap between two rows, right
     * and left the depth there; a line shows where it lands. Escape or a gap the tree does not offer drops nothing.
     * ------------------------------------------------------------------------------------------------------------ */

    function indent(tree) {
        return parseFloat(getComputedStyle(tree).getPropertyValue('--boom-inspring')) || 26;
    }

    /* How fast the window scrolls along while dragging near its top or bottom: faster the closer the pointer comes. */
    const edgeSpeed = (y) => (y < EDGE
        ? -Math.ceil((EDGE - y) / 4)
        : (y > window.innerHeight - EDGE ? Math.ceil((y - window.innerHeight + EDGE) / 4) : 0));

    /* The gap the pointer is in: before the first row that shows whose middle lies below it. */
    function gapAt(others, y) {
        const index = others.findIndex((item) => {
            const box = item.el.getBoundingClientRect();

            return item.shown && y < box.top + box.height / 2;
        });

        return index === -1 ? others.length : index;
    }

    /* The place in a gap closest to the depth the pointer asks for, among the depths the tree offers there. */
    function nearest(all, row, others, gap, wanted) {
        const { min, max } = range(others, gap);
        const depths = [];

        for (let depth = min; depth <= max; depth++) {
            depths.push(depth);
        }

        depths.sort((a, b) => Math.abs(a - wanted) - Math.abs(b - wanted) || b - a);

        for (const depth of depths) {
            const to = place(all, row, gap, depth);

            if (to.reason === undefined) {
                return to;
            }
        }

        return null;
    }

    function show(tree, line, others, gap, to) {
        if (to === null) {
            line.remove();

            return;
        }

        const label = line.querySelector('.boom-plek-label');
        const next = others[gap] ?? null;
        const previous = shownBefore(others, gap);
        const top = next !== null
            ? next.el.offsetTop
            : previous.el.offsetTop + previous.el.offsetHeight;

        line.style.top = top + 'px';
        line.style.setProperty('--plek-diepte', String(to.depth));
        // A list of one level has no place to name: only the line shows where the page lands.
        label.hidden = levelsOf(tree) < 2;
        label.textContent = label.hidden ? '' : (to.parent === null
            ? texts.place_top
            : format(texts.place_under, { parent: to.parent.title }));

        if (line.parentElement !== tree) {
            tree.append(line);
        }
    }

    function drag(event, grip) {
        if (event.button !== 0 || busy || dragging !== null) {
            return;
        }

        const tree = listOf(grip);
        const all = rows(tree);
        const row = all.find((item) => item.el.contains(grip));

        if (row === undefined || row.home) {
            return;
        }

        event.preventDefault();

        const { own, others } = branch(all, row);
        const line = host.querySelector('template[data-tree-place]').content.firstElementChild.cloneNode(true);
        const unit = indent(tree);
        const start = { x: event.clientX, y: event.clientY };
        let pointer = { x: event.clientX, y: event.clientY };
        let moved = false;
        let to = null;
        let scrolling = 0;

        const update = () => {
            const gap = gapAt(others, pointer.y);

            to = nearest(all, row, others, gap, row.depth + Math.round((pointer.x - start.x) / unit));
            show(tree, line, others, gap, to);
        };

        /* Near the top or the bottom of the window the page scrolls along. */
        const scroll = () => {
            const speed = edgeSpeed(pointer.y);

            if (speed === 0) {
                scrolling = 0;

                return;
            }

            window.scrollBy(0, speed);
            update();
            scrolling = window.requestAnimationFrame(scroll);
        };

        const onMove = (moveEvent) => {
            pointer = { x: moveEvent.clientX, y: moveEvent.clientY };

            if (! moved && Math.hypot(pointer.x - start.x, pointer.y - start.y) < 4) {
                return;
            }

            if (! moved) {
                moved = true;
                document.documentElement.dataset.boomSleept = '';
                own.forEach((item) => item.el.classList.add('sleept'));
            }

            update();

            if (scrolling === 0) {
                scrolling = window.requestAnimationFrame(scroll);
            }
        };

        const stop = (drop) => {
            window.removeEventListener('pointermove', onMove);
            window.removeEventListener('pointerup', onUp);
            window.removeEventListener('pointercancel', onCancel);
            window.removeEventListener('keydown', onKey, true);
            window.cancelAnimationFrame(scrolling);
            delete document.documentElement.dataset.boomSleept;
            own.forEach((item) => item.el.classList.remove('sleept'));
            line.remove();
            dragging = null;

            if (drop && moved && to !== null) {
                move(row, to);
            }
        };

        const onUp = () => stop(true);
        const onCancel = () => stop(false);
        const onKey = (keyEvent) => {
            if (keyEvent.key === 'Escape') {
                keyEvent.preventDefault();
                stop(false);
            }
        };

        dragging = row;
        window.addEventListener('pointermove', onMove);
        window.addEventListener('pointerup', onUp);
        window.addEventListener('pointercancel', onCancel);
        window.addEventListener('keydown', onKey, true);
    }

    host.addEventListener('pointerdown', (event) => {
        const grip = event.target.closest('.greep');

        if (grip !== null && listOf(grip) !== null) {
            drag(event, grip);
        }
    });

    /* ---------------------------------------------------------------------------------------------------------------
     * The categories of the news (screen Categorieën): one flat list in its own order. The grip of a card moves it,
     * dragged or with the arrows up and down: one PUT …/position, then the list read again, as the tree. What a move
     * says shows on the card (template[data-category-moved]) and is told to a screen reader; the focus goes back to the
     * grip, whose hint then shows.
     * ------------------------------------------------------------------------------------------------------------ */

    const categoryList = () => host.querySelector('[data-categories]');
    const categoryCards = () => [...(categoryList()?.querySelectorAll(':scope > [data-category]') ?? [])];

    async function moveCategory(card, position) {
        if (busy) {
            return;
        }

        const id = card.dataset.category;

        busy = true;
        host.setAttribute('aria-busy', 'true');
        notice(null);

        const { status, data } = await request(card.dataset.move, { position }).catch(() => ({ status: 0, data: null }));
        const reloaded = await reload();

        busy = false;
        host.removeAttribute('aria-busy');

        const moved = categoryCards().find((item) => item.dataset.category === id) ?? null;

        moved?.querySelector('[data-category-grip]')?.focus();

        if (status !== 204) {
            notice(problem(status, data));

            return;
        }

        if (! reloaded || moved === null) {
            notice(texts.failed);

            return;
        }

        const all = categoryCards();
        const text = format(categoryList().dataset.moved, { name: moved.dataset.name, n: all.indexOf(moved) + 1, m: all.length });
        const box = host.querySelector('template[data-category-moved]').content.firstElementChild.cloneNode(true);

        box.querySelector('[data-slot="category-moved-text"]').textContent = text;
        moved.append(box);
        moved.classList.add('met-hint');
        announce(text);
    }

    function dragCategory(event, grip) {
        if (event.button !== 0 || busy || dragging !== null) {
            return;
        }

        const list = categoryList();
        const card = grip.closest('[data-category]');
        const from = categoryCards().indexOf(card);
        const others = categoryCards().filter((item) => item !== card).map((el) => ({ el, shown: true }));
        const line = host.querySelector('template[data-tree-place]').content.firstElementChild.cloneNode(true);
        const start = { x: event.clientX, y: event.clientY };
        let pointer = start;
        let moved = false;
        let gap = from;
        let scrolling = 0;

        event.preventDefault();

        /* The line sits in the middle of the space between two cards, or under the last one. */
        const update = () => {
            gap = gapAt(others, pointer.y);

            if (gap === from) {
                line.remove();

                return;
            }

            const next = others[gap]?.el ?? null;
            const previous = others[gap - 1]?.el ?? null;
            const space = parseFloat(getComputedStyle(list).rowGap) || 0;

            line.style.top = (next !== null ? next.offsetTop - space / 2 : previous.offsetTop + previous.offsetHeight + space / 2) + 'px';

            if (line.parentElement !== list) {
                list.append(line);
            }
        };

        const scroll = () => {
            const speed = edgeSpeed(pointer.y);

            if (speed === 0) {
                scrolling = 0;

                return;
            }

            window.scrollBy(0, speed);
            update();
            scrolling = window.requestAnimationFrame(scroll);
        };

        const onMove = (moveEvent) => {
            pointer = { x: moveEvent.clientX, y: moveEvent.clientY };

            if (! moved && Math.hypot(pointer.x - start.x, pointer.y - start.y) < 4) {
                return;
            }

            if (! moved) {
                moved = true;
                document.documentElement.dataset.boomSleept = '';
                card.classList.add('sleept');
            }

            update();

            if (scrolling === 0) {
                scrolling = window.requestAnimationFrame(scroll);
            }
        };

        const stop = (drop) => {
            window.removeEventListener('pointermove', onMove);
            window.removeEventListener('pointerup', onUp);
            window.removeEventListener('pointercancel', onCancel);
            window.removeEventListener('keydown', onKey, true);
            window.cancelAnimationFrame(scrolling);
            delete document.documentElement.dataset.boomSleept;
            card.classList.remove('sleept');
            line.remove();
            dragging = null;

            if (drop && moved && gap !== from) {
                moveCategory(card, gap);
            }
        };

        const onUp = () => stop(true);
        const onCancel = () => stop(false);
        const onKey = (keyEvent) => {
            if (keyEvent.key === 'Escape') {
                keyEvent.preventDefault();
                stop(false);
            }
        };

        dragging = card;
        window.addEventListener('pointermove', onMove);
        window.addEventListener('pointerup', onUp);
        window.addEventListener('pointercancel', onCancel);
        window.addEventListener('keydown', onKey, true);
    }

    host.addEventListener('pointerdown', (event) => {
        const grip = event.target.closest('[data-category-grip]');

        if (grip !== null) {
            dragCategory(event, grip);
        }
    });

    /* The arrows up and down on a grip move its card one place; at the top or the bottom they do nothing. */
    host.addEventListener('keydown', (event) => {
        const grip = event.target.closest?.('[data-category-grip]');

        if (grip === null || grip === undefined || (event.key !== 'ArrowUp' && event.key !== 'ArrowDown')) {
            return;
        }

        event.preventDefault();

        const card = grip.closest('[data-category]');
        const all = categoryCards();
        const to = all.indexOf(card) + (event.key === 'ArrowUp' ? -1 : 1);

        if (to >= 0 && to < all.length) {
            moveCategory(card, to);
        }
    });

    /* ---------------------------------------------------------------------------------------------------------------
     * The window with the tags of a row
     * ------------------------------------------------------------------------------------------------------------ */

    const pickers = () => [...host.querySelectorAll('details[data-tag-picker]')];

    /* Every tag in the window, the ones the page has ticked, once: the server drew only the tags of the page. */
    function fill(picker) {
        const list = picker.querySelector('[data-tag-options]');
        const template = host.querySelector('template[data-tag-options]');

        if (list.dataset.filled !== undefined || template === null) {
            return;
        }

        const ticked = [...list.querySelectorAll('input[name="tags[]"]')].map((box) => box.value);

        list.replaceChildren(...[...template.content.children].map((option) => {
            const copy = option.cloneNode(true);
            const box = copy.querySelector('input');

            box.defaultChecked = ticked.includes(box.value);
            box.checked = box.defaultChecked;

            return copy;
        }));
        list.dataset.filled = '';
    }

    /* Hides the tags that do not hold the typed text, whatever the capitals, and names the tag Maak makes; without a
     * text, or with the name of a tag, there is nothing to make. */
    function narrow(picker) {
        const typed = picker.querySelector('[data-tag-search]').value.trim().replace(/\s+/g, ' ');
        const wanted = typed.toLowerCase();
        const make = picker.querySelector('[data-tag-make]');
        let exact = false;

        for (const option of picker.querySelectorAll('[data-tag-options] [data-tag-name]')) {
            option.hidden = wanted !== '' && ! option.dataset.tagName.includes(wanted);
            exact ||= option.dataset.tagName === wanted;
        }

        make.hidden = wanted === '' || exact;
        make.textContent = format(texts.tag_make, { name: typed });
    }

    /* Puts the ticks and the field of a window back as the server drew them: what was not saved goes. */
    function undo(picker) {
        picker.querySelector('form').reset();
        narrow(picker);
    }

    /* Closes a window without saving, at once: the toggle that follows comes later. */
    function shut(picker, focus = false) {
        picker.open = false;
        undo(picker);

        if (focus) {
            picker.querySelector('summary').focus();
        }
    }

    host.addEventListener('toggle', (event) => {
        const picker = event.target;

        if (! (picker instanceof HTMLDetailsElement) || ! picker.matches('[data-tag-picker]')) {
            return;
        }

        // Closed by its plus too.
        if (! picker.open) {
            undo(picker);

            return;
        }

        pickers().filter((other) => other !== picker && other.open).forEach((other) => shut(other));
        popovers().filter((popover) => popover.open).forEach((popover) => close(popover));
        fill(picker);
        narrow(picker);
        picker.querySelector('[data-tag-search]').focus();
    }, true);

    host.addEventListener('input', (event) => {
        const picker = event.target.closest('details[data-tag-picker]');

        if (picker !== null && event.target.matches('[data-tag-search]')) {
            narrow(picker);
        }
    });

    /* Enter without a name would only save the ticks: Klaar does that. */
    host.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target.matches?.('[data-tag-search]') && event.target.value.trim() === '') {
            event.preventDefault();
        }
    });

    document.addEventListener('keydown', (event) => {
        const picker = pickers().find((item) => item.open);

        if (event.key === 'Escape' && picker !== undefined) {
            event.preventDefault();
            shut(picker, true);
        }
    });

    document.addEventListener('click', (event) => {
        pickers().filter((picker) => picker.open && ! picker.contains(event.target)).forEach((picker) => shut(picker));
    });

    /* A window that came back open with a refusal shows every tag too. */
    pickers().filter((picker) => picker.open).forEach((picker) => {
        fill(picker);
        narrow(picker);
    });

    apply();
    arm();
}
