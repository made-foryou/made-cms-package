/*
 * The picker of a link (design 11.4, 11.5, 12.2): a modal <dialog data-link-picker> in the edit shell, where an
 * editor chooses where a Link field, the link of a button or a link in rich text goes.
 *
 * The side panel opens it with made-cms:choose-link on the dialog, {value, field, place, pages, opener, choose(value,
 * described)}: value is the link as the panel holds it ({page}, {url}, {email, subject}, {tel}, {file}, with new_tab and
 * rel where the place differs, {link} for a destination that is gone, or null), pages the pages of the site in the order of the
 * menu with their depth. "Deze link gebruiken" closes it and calls choose with the destination as the server names it,
 * with new_tab and rel where the place differs from the default of the destination; the server decides that again when
 * it stores the link. Escape, "Annuleren", the cross and a click beside it close it without a choice, and the focus goes
 * back to opener: the button that opened it, or {isConnected, focus()} for a place in a text.
 *
 * What a destination is (its title and line, its default, the check, the other places, whether the place differs)
 * comes from the server (urls.link_target), which the side panel asks through made-cms:describe-link {value,
 * done(described)} too, so one place talks to it. The script only mirrors: it never words a destination itself.
 *
 * The documents come from the list of Media (urls.media_files), newest first. A document uploaded in the upload field
 * of the kind (upload.js) is chosen at once; the field goes into the folder the editor opened last in the picker of
 * Media (made-cms:media-folder). Before the picker closes the field is finished (made-cms:upload-finish), so a typed
 * description is stored; one the server refused keeps the picker open. Closing stops a document still on its way.
 */

const config = JSON.parse(document.querySelector('script[data-config]')?.textContent ?? '{}');
const texts = config.texts?.link ?? {};
const urls = config.urls ?? {};

/** How long the editor pauses typing before the picker asks the server, in ms. */
const SEARCH_AFTER = 250;

/** The parts of a destination the server reads, in the order of LinkTargetRequest::TARGET. */
const TARGET = ['page', 'strip', 'url', 'email', 'subject', 'tel', 'file'];
const RELS = ['nofollow', 'sponsored', 'ugc'];

/** The answers of the server per question, for the side panel, which asks again for every strip it opens. */
const answers = new Map();

/* Fills :placeholders like Laravel does: the longest name first, so :id never eats into :identifier. */
function format(text, replace = {}) {
    return Object.keys(replace)
        .sort((a, b) => b.length - a.length)
        .reduce((result, key) => result.replaceAll(':' + key, String(replace[key])), text ?? '');
}

/**
 * The question about a destination: its fields, and how this place opens it where it chose so. An empty rel is sent
 * as one empty value, so the server reads "none" and not "the default".
 */
function question(value) {
    const query = new URLSearchParams();

    for (const key of TARGET) {
        const part = value?.[key];

        if (part !== null && part !== undefined && String(part).trim() !== '') {
            query.append(key, String(part).trim());
        }
    }

    if (typeof value?.new_tab === 'boolean') {
        query.append('new_tab', value.new_tab ? '1' : '0');
    }

    if (Array.isArray(value?.rel)) {
        (value.rel.length === 0 ? [''] : value.rel).forEach((rel) => query.append('rel[]', rel));
    }

    return query.toString();
}

/** What the server says of a destination; null when it is none (yet), undefined when the server could not be asked. */
async function describe(value, { fresh = false } = {}) {
    const query = question(value);

    if (! urls.link_target) {
        return undefined;
    }

    if (! fresh && answers.has(query)) {
        return answers.get(query);
    }

    try {
        const response = await fetch(urls.link_target + '?' + query, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });

        if (! response.ok) {
            return undefined;
        }

        const data = await response.json();
        const described = data?.target ? data : null;

        answers.set(query, described);

        return described;
    } catch {
        return undefined;
    }
}

/** Shows the icon of a kind in a holder of every icon (partials/link-icons); an svg has no hidden property. */
function showIcon(holder, kind) {
    holder?.querySelectorAll('[data-icon]').forEach((icon) => icon.toggleAttribute('hidden', icon.dataset.icon !== kind));
}

function picker(dialog) {
    const slot = (name) => dialog.querySelector('[data-slot="link-picker-' + name + '"]');
    const ui = {
        for: slot('for'),
        close: slot('close'),
        kinds: [...dialog.querySelectorAll('[data-kind]')],
        parts: [...dialog.querySelectorAll('[data-part-of]')],
        pageSearch: slot('page-search'),
        pages: slot('pages'),
        noPages: slot('no-pages'),
        articleSearch: slot('article-search'),
        articles: slot('articles'),
        articlesStatus: slot('articles-status'),
        fileSearch: slot('file-search'),
        files: slot('files'),
        filesStatus: slot('files-status'),
        fileUpload: slot('file-upload'),
        upload: slot('upload'),
        url: slot('url'),
        urlError: slot('url-error'),
        check: slot('check'),
        checkText: slot('check-text'),
        email: slot('email'),
        emailError: slot('email-error'),
        subject: slot('subject'),
        tel: slot('tel'),
        telError: slot('tel-error'),
        strips: slot('strips'),
        stripsTitle: slot('strips-title'),
        stripList: slot('strip-list'),
        elsewhere: slot('elsewhere'),
        elsewhereTitle: slot('elsewhere-title'),
        places: slot('places'),
        more: slot('more'),
        links: slot('links'),
        linksOnce: slot('links-once'),
        linksDefault: slot('links-default'),
        place: slot('place'),
        chip: slot('chip'),
        options: [...dialog.querySelectorAll('[data-option]')],
        defaultText: slot('default-text'),
        back: slot('back'),
        icon: slot('icon'),
        name: slot('name'),
        sub: slot('sub'),
        cancel: slot('cancel'),
        use: slot('use'),
    };

    // The input of each kind that is typed, and where it says what is wrong with it.
    const typed = {
        address: { input: ui.url, error: ui.urlError, wrong: texts.wrong_address },
        email: { input: ui.email, error: ui.emailError, wrong: texts.wrong_email },
        phone: { input: ui.tel, error: ui.telError, wrong: texts.wrong_phone },
    };

    let request = null;
    let kind = 'page';
    let chosenPage = null;
    let chosenArticle = null;
    // A strip on the chosen page or article; null is the top of it.
    let chosenStrip = null;
    let chosenFile = null;
    // How this place opens the link where the editor chose so: {new_tab?, rel?}; a missing key follows the default.
    let options = {};
    let described = null;
    let asked = 0;
    let typing = null;
    let searching = null;
    let articlesAsked = 0;
    let articlesFor = null;
    let filesAsked = 0;
    let filesFor = null;
    let downOutside = false;

    /** The destination as the current kind holds it, or null while it holds none. */
    function target() {
        switch (kind) {
            case 'page':
                return chosenPage === null ? null : onPage(chosenPage);
            case 'article':
                return chosenArticle === null ? null : onPage(chosenArticle);
            case 'address':
                return ui.url.value.trim() === '' ? null : { url: ui.url.value.trim() };
            case 'email':
                return ui.email.value.trim() === '' ? null : { email: ui.email.value.trim(), subject: ui.subject.value.trim() };
            case 'phone':
                return ui.tel.value.trim() === '' ? null : { tel: ui.tel.value.trim() };
            case 'file':
                return chosenFile === null ? null : { file: chosenFile };
            default:
                return null;
        }
    }

    function onPage(page) {
        return chosenStrip === null ? { page } : { page, strip: chosenStrip };
    }

    /** Asks the server about the destination as it stands now; loud says what is wrong with a typed one. */
    async function ask({ loud = false } = {}) {
        window.clearTimeout(typing);

        const ticket = ++asked;
        const value = target();

        if (value === null) {
            described = null;
            draw();

            return;
        }

        const answer = await describe({ ...value, ...options }, { fresh: true });

        if (ticket !== asked) {
            return;
        }

        described = answer ?? null;
        draw();

        if (loud) {
            wrong();
        }
    }

    /** Says under the typed field of the current kind that it is no destination, while it holds something. */
    function wrong() {
        const field = typed[kind];

        if (field) {
            const refused = described === null && field.input.value.trim() !== '';

            field.error.textContent = refused ? field.wrong ?? '' : '';
            field.error.hidden = ! refused;
            field.input.setAttribute('aria-invalid', String(refused));
        }
    }

    function quiet() {
        for (const field of Object.values(typed)) {
            field.error.hidden = true;
            field.input.removeAttribute('aria-invalid');
        }
    }

    /* ------------------------------------------------------------------------------------------------------------
     * The rows of the pages and the articles: one tab stop per list, the arrows go from row to row.
     * --------------------------------------------------------------------------------------------------------- */

    function row({ title, path, pill = null, date = null, depth = 0, chosen = false }) {
        const element = dialog.querySelector('template[data-link-picker-row]').content.firstElementChild.cloneNode(true);
        const part = (name) => element.querySelector('[data-slot="link-picker-row-' + name + '"]');

        element.setAttribute('aria-pressed', String(chosen));
        element.dataset.diepte = String(Math.min(depth, 4));
        part('title').textContent = title;
        part('path').textContent = path ?? '';
        part('pill').textContent = pill ?? '';
        part('pill').hidden = pill === null;
        part('date').textContent = date ?? '';

        return element;
    }

    /** One tab stop per list: the chosen row, else the first. */
    function stops(list) {
        const rows = [...list.querySelectorAll('.linkrij')];
        const stop = rows.find((candidate) => candidate.getAttribute('aria-pressed') === 'true') ?? rows[0];

        rows.forEach((candidate) => {
            candidate.tabIndex = candidate === stop ? 0 : -1;
        });
    }

    function rove(list, search) {
        list.addEventListener('keydown', (event) => {
            const rows = [...list.querySelectorAll('.linkrij')];
            const index = rows.indexOf(document.activeElement);

            if (index < 0 || ! ['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
                return;
            }

            event.preventDefault();

            if (event.key === 'ArrowUp' && index === 0) {
                search.focus();

                return;
            }

            const next = { Home: 0, End: rows.length - 1, ArrowDown: Math.min(index + 1, rows.length - 1), ArrowUp: index - 1 }[event.key];

            rows.forEach((candidate, position) => {
                candidate.tabIndex = position === next ? 0 : -1;
            });
            rows[next].focus();
        });

        search.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown') {
                const first = list.querySelector('.linkrij');

                if (first) {
                    event.preventDefault();
                    stops(list);
                    first.focus();
                }
            }
        });
    }

    function drawPages() {
        const text = ui.pageSearch.value.trim().toLowerCase();
        const pages = (request?.pages ?? []).filter((page) => text === ''
            || page.title.toLowerCase().includes(text)
            || (page.path ?? '').toLowerCase().includes(text));

        ui.pages.replaceChildren(...pages.map((page) => {
            const element = row({
                title: page.title,
                path: page.path,
                pill: page.status === 'published' ? null : texts.draft,
                // A search shows the pages that match, without the tree they hang in.
                depth: text === '' ? page.depth ?? 0 : 0,
                chosen: String(page.id) === String(chosenPage),
            });

            element.addEventListener('click', () => {
                chosenStrip = String(page.id) === String(chosenPage) ? chosenStrip : null;
                chosenPage = page.id;
                markRows(ui.pages, element);
                ask();
            });

            return element;
        }));

        ui.noPages.textContent = pages.length === 0 ? texts.no_pages ?? '' : '';
        ui.noPages.hidden = pages.length > 0;
        stops(ui.pages);
    }

    function markRows(list, chosen) {
        list.querySelectorAll('.linkrij').forEach((candidate) => candidate.setAttribute('aria-pressed', String(candidate === chosen)));
        stops(list);
    }

    /** The JSON of a list the picker asks for; null when the server could not answer. */
    async function list(address, query) {
        try {
            const response = await fetch(address + '?' + query, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });

            return response.ok ? await response.json() : null;
        } catch {
            return null;
        }
    }

    /** The articles of the site, newest first, or those a search finds; asked when the kind shows. */
    async function loadArticles() {
        if (! ui.articles || ! urls.link_articles) {
            return;
        }

        const text = ui.articleSearch.value.trim();

        if (articlesFor === text) {
            return;
        }

        const ticket = ++articlesAsked;

        ui.articles.setAttribute('aria-busy', 'true');
        ui.articlesStatus.textContent = texts.loading ?? '';

        const data = await list(urls.link_articles, new URLSearchParams({ q: text }));

        if (ticket !== articlesAsked) {
            return;
        }

        ui.articles.setAttribute('aria-busy', 'false');

        if (data === null) {
            ui.articlesStatus.textContent = texts.failed ?? '';

            return;
        }

        articlesFor = text;
        ui.articles.replaceChildren(...(data.articles ?? []).map((article) => {
            const element = row({
                title: article.title,
                path: article.path,
                pill: article.state === 'live' ? null : article.state_text,
                date: article.date,
                chosen: String(article.id) === String(chosenArticle),
            });

            element.addEventListener('click', () => {
                chosenStrip = String(article.id) === String(chosenArticle) ? chosenStrip : null;
                chosenArticle = article.id;
                markRows(ui.articles, element);
                ask();
            });

            return element;
        }));
        ui.articlesStatus.textContent = (data.articles ?? []).length === 0 ? texts.no_articles ?? '' : (text === '' ? texts.articles_more ?? '' : '');
        stops(ui.articles);
    }

    function fileRow(file) {
        const element = dialog.querySelector('template[data-link-picker-file]').content.firstElementChild.cloneNode(true);

        element.setAttribute('aria-pressed', String(String(file.id) === String(chosenFile)));
        element.querySelector('[data-slot="link-picker-file-name"]').textContent = file.name + '.' + file.extension;
        element.querySelector('[data-slot="link-picker-file-meta"]').textContent = [
            file.extension,
            file.meta,
            file.folder ? format(texts.file_folder, { folder: file.folder }) : null,
        ].filter(Boolean).join(' · ');
        element.addEventListener('click', () => {
            chosenFile = file.id;
            markRows(ui.files, element);
            ask();
        });

        return element;
    }

    /** The documents of Media, newest first, or those a search finds; asked when the kind shows and after an upload. */
    async function loadFiles() {
        if (! ui.files || ! urls.media_files) {
            return;
        }

        const text = ui.fileSearch.value.trim();

        if (filesFor === text) {
            return;
        }

        const ticket = ++filesAsked;

        ui.files.setAttribute('aria-busy', 'true');
        ui.filesStatus.textContent = texts.loading ?? '';

        const data = await list(urls.media_files, new URLSearchParams([['kinds[]', 'document'], ['q', text]]));

        if (ticket !== filesAsked) {
            return;
        }

        ui.files.setAttribute('aria-busy', 'false');

        if (data === null) {
            ui.filesStatus.textContent = texts.failed ?? '';

            return;
        }

        const files = data.files ?? [];

        filesFor = text;
        ui.files.replaceChildren(...files.map(fileRow));

        if (files.length === 0) {
            ui.filesStatus.textContent = text === '' ? texts.no_files_yet ?? '' : texts.no_files ?? '';
        } else {
            ui.filesStatus.textContent = data.more ? texts.files_more ?? '' : '';
        }

        stops(ui.files);
    }

    /* ------------------------------------------------------------------------------------------------------------
     * Drawing what the server said.
     * --------------------------------------------------------------------------------------------------------- */

    function chosenOption(option) {
        return option === 'new_tab' ? described?.chosen?.new_tab === true : (described?.chosen?.rel ?? []).includes(option);
    }

    function defaultOption(option) {
        return option === 'new_tab' ? described?.defaults?.new_tab === true : (described?.defaults?.rel ?? []).includes(option);
    }

    function leadTo(link, url) {
        link.hidden = ! url;

        if (url) {
            link.href = url;
        } else {
            link.removeAttribute('href');
        }
    }

    function draw() {
        ui.kinds.forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.kind === kind)));
        ui.parts.forEach((part) => {
            part.hidden = part.dataset.partOf !== kind;
        });

        const offered = described?.options ?? [];

        ui.place.hidden = offered.length === 0;
        ui.options.forEach((option) => {
            const name = option.dataset.option;
            const button = option.querySelector('[data-switch]');
            const fallback = option.querySelector('[data-slot="link-picker-default"]');

            option.hidden = ! offered.includes(name);
            button.setAttribute('aria-checked', String(chosenOption(name)));
            fallback.textContent = defaultOption(name) ? fallback.dataset.on : fallback.dataset.off;
        });
        ui.chip.textContent = described?.differs ? ui.chip.dataset.differs : ui.chip.dataset.follows;
        ui.chip.classList.toggle('afwijking', described?.differs === true);
        ui.defaultText.textContent = described?.default_text ?? '';
        ui.back.hidden = described?.differs !== true;

        const check = kind === 'address' ? described?.check ?? null : null;

        ui.check.hidden = check === null;
        ui.check.dataset.state = check?.state ?? '';
        ui.checkText.textContent = check?.text ?? '';

        const elsewhere = ['address', 'email', 'phone', 'file'].includes(kind) ? described?.elsewhere ?? null : null;

        ui.elsewhere.hidden = elsewhere === null;
        ui.elsewhereTitle.textContent = elsewhere?.text ?? '';
        ui.places.replaceChildren(...(elsewhere?.places ?? []).map((place) => {
            const item = dialog.querySelector('template[data-link-picker-place]').content.firstElementChild.cloneNode(true);

            item.querySelector('[data-slot="link-picker-place-title"]').textContent = place.title;
            item.querySelector('[data-slot="link-picker-place-text"]').textContent = place.text ?? '';

            return item;
        }));
        ui.more.textContent = elsewhere?.more ?? '';
        ui.more.hidden = ! elsewhere?.more;

        // The panel of the destination in Links; the default is changed there only where this place follows it.
        leadTo(ui.links, elsewhere === null ? null : described.links_url);
        ui.linksOnce.hidden = ui.links.hidden;
        leadTo(ui.linksDefault, described?.differs ? null : described?.links_url);

        drawStrips();
        showIcon(ui.icon, described ? described.icon ?? described.kind : 'none');
        ui.name.textContent = described ? described.button.title : ui.name.dataset.nothing;
        ui.sub.textContent = described ? [described.button.sub, described.button.line].filter(Boolean).join(' · ') : ui.sub.dataset.nothing;
        ui.use.setAttribute('aria-disabled', String(described === null));
    }

    /* ------------------------------------------------------------------------------------------------------------
     * A place on the chosen page or article: "Bovenaan de pagina" or one of its strips, as the server named them. One
     * tab stop for the group, the arrows go from pill to pill.
     * --------------------------------------------------------------------------------------------------------- */

    let stripsDrawn = null;

    function drawStrips() {
        const page = kind === 'page' ? chosenPage : (kind === 'article' ? chosenArticle : null);
        // An answer about another page than the chosen one is still on its way back: its strips are not this page's.
        const strips = page !== null && String(described?.target?.page) === String(page) ? described.strips ?? [] : [];
        const drawn = JSON.stringify(strips);

        ui.strips.hidden = strips.length === 0;
        ui.stripsTitle.textContent = described?.strips_title ?? '';

        // The same pills stay, so the focus stays on the one the editor chose.
        if (drawn !== stripsDrawn) {
            stripsDrawn = drawn;
            ui.stripList.replaceChildren(ui.stripList.querySelector('[data-strip=""]'), ...strips.map((strip) => {
                const pill = dialog.querySelector('template[data-link-picker-strip]').content.firstElementChild.cloneNode(true);

                pill.dataset.strip = strip.id;
                pill.textContent = strip.label;

                return pill;
            }));
        }

        const pills = [...ui.stripList.querySelectorAll('[data-strip]')];
        const chosen = pills.find((pill) => pill.dataset.strip === (chosenStrip ?? ''));

        pills.forEach((pill) => {
            pill.setAttribute('aria-pressed', String(pill === chosen));
            pill.tabIndex = pill === (chosen ?? pills[0]) ? 0 : -1;
        });
    }

    ui.stripList.addEventListener('click', (event) => {
        const pill = event.target.closest('[data-strip]');

        if (pill) {
            chosenStrip = pill.dataset.strip === '' ? null : pill.dataset.strip;
            drawStrips();
            ask();
        }
    });

    ui.stripList.addEventListener('keydown', (event) => {
        const pills = [...ui.stripList.querySelectorAll('[data-strip]')];
        const index = pills.indexOf(document.activeElement);
        const step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[event.key];

        if (index < 0 || (step === undefined && ! ['Home', 'End'].includes(event.key))) {
            return;
        }

        event.preventDefault();

        const next = { Home: 0, End: pills.length - 1 }[event.key] ?? Math.min(Math.max(index + step, 0), pills.length - 1);

        pills.forEach((pill, position) => {
            pill.tabIndex = position === next ? 0 : -1;
        });
        pills[next].focus();
    });

    /** Shows a kind and puts the focus where it starts. */
    function show(next, { focus = true } = {}) {
        if (next !== kind) {
            options = {};
            chosenStrip = null;
        }

        kind = next;
        quiet();
        draw();

        if (kind === 'article') {
            loadArticles();
        }

        if (kind === 'file') {
            loadFiles();
        }

        ask();

        if (focus) {
            ({ page: ui.pageSearch, article: ui.articleSearch, address: ui.url, email: ui.email, phone: ui.tel, file: ui.fileSearch })[kind]?.focus();
        }
    }

    /** The kind a link opens with when the server could not say: a page the tree does not hold is an article. */
    function kindOf(value) {
        if (value?.url !== undefined) {
            return 'address';
        }

        if (value?.email !== undefined) {
            return 'email';
        }

        if (value?.tel !== undefined) {
            return 'phone';
        }

        if (value?.file !== undefined) {
            return 'file';
        }

        return 'page';
    }

    /* ------------------------------------------------------------------------------------------------------------
     * Opening, choosing and leaving.
     * --------------------------------------------------------------------------------------------------------- */

    dialog.addEventListener('made-cms:choose-link', async (event) => {
        const mine = event.detail ?? {};

        request = mine;

        const value = request.value ?? null;

        // The server names what the link is, so an address it reads as an e-mail opens as one. The panel asked for the
        // same link already, so the answer is usually there; without one the form of the value decides.
        const known = value === null ? null : await describe(value);

        if (request !== mine) {
            return;
        }

        const target = known?.target ?? value;

        ui.for.textContent = format(texts.for, { field: request.field ?? '', place: request.place ?? '' });
        ui.pageSearch.value = '';
        ui.url.value = target?.url ?? '';
        ui.email.value = target?.email ?? '';
        ui.subject.value = target?.subject ?? '';
        ui.tel.value = target?.tel ?? '';

        if (ui.articleSearch) {
            ui.articleSearch.value = '';
            ui.articles.replaceChildren();
            articlesFor = null;
        }

        ui.fileSearch.value = '';
        ui.files.replaceChildren();
        filesFor = null;
        chosenFile = target?.file ?? null;

        if (ui.upload) {
            showUpload(false);
        }

        const page = target?.page ?? null;
        const inTree = page !== null && (request.pages ?? []).some((candidate) => String(candidate.id) === String(page));
        const article = known ? known.kind === 'article' : page !== null && ! inTree;

        kind = known?.kind === 'article' ? 'page' : (known?.kind ?? kindOf(value));
        chosenPage = page !== null && ! article ? page : null;
        chosenArticle = page !== null && article ? page : null;
        chosenStrip = page !== null ? target?.strip ?? null : null;
        options = {
            ...(typeof value?.new_tab === 'boolean' ? { new_tab: value.new_tab } : {}),
            ...(Array.isArray(value?.rel) ? { rel: [...value.rel] } : {}),
        };
        described = null;
        drawPages();

        if (! dialog.open) {
            dialog.showModal();
        }

        // A page outside the tree is an article, when the site has them; the server says what it is.
        if (chosenArticle !== null && ui.articles) {
            kind = 'article';
        } else if (chosenArticle !== null) {
            chosenPage = chosenArticle;
            chosenArticle = null;
        }

        show(kind);
    });

    ui.kinds.forEach((button) => button.addEventListener('click', () => show(button.dataset.kind)));

    ui.pageSearch.addEventListener('input', drawPages);
    rove(ui.pages, ui.pageSearch);

    if (ui.articleSearch) {
        ui.articleSearch.addEventListener('input', () => {
            window.clearTimeout(searching);
            searching = window.setTimeout(loadArticles, SEARCH_AFTER);
        });
        rove(ui.articles, ui.articleSearch);
    }

    ui.fileSearch.addEventListener('input', () => {
        window.clearTimeout(searching);
        searching = window.setTimeout(loadFiles, SEARCH_AFTER);
    });
    rove(ui.files, ui.fileSearch);

    /* ------------------------------------------------------------------------------------------------------------
     * Uploading a document: "Uploaden" shows the upload field of the kind, and a document it takes is the choice.
     * --------------------------------------------------------------------------------------------------------- */

    const uploadField = ui.upload?.querySelector('[data-upload]') ?? null;

    function showUpload(open) {
        ui.upload.hidden = ! open;
        ui.fileUpload.setAttribute('aria-expanded', String(open));
    }

    ui.fileUpload?.addEventListener('click', () => {
        const open = ui.upload.hidden;

        showUpload(open);

        if (open) {
            uploadField?.querySelector('button, input')?.focus();
        }
    });

    uploadField?.addEventListener('made-cms:uploaded', (event) => {
        const file = event.detail?.file ?? null;

        // The list holds the new document from now on, also when it comes in after the picker closed.
        filesFor = null;

        if (file?.kind !== 'document' || ! request || kind !== 'file') {
            return;
        }

        chosenFile = file.id;
        ui.fileSearch.value = '';
        loadFiles();
        ask();
    });

    dialog.closest('[data-edit-shell]')?.addEventListener('made-cms:media-folder', (event) => {
        uploadField?.dispatchEvent(new CustomEvent('made-cms:upload-folder', { detail: { folder: event.detail?.folder ?? null } }));
    });

    for (const input of [ui.url, ui.email, ui.subject, ui.tel]) {
        input.addEventListener('input', () => {
            quiet();
            window.clearTimeout(typing);
            typing = window.setTimeout(ask, SEARCH_AFTER);
        });
        input.addEventListener('change', () => ask({ loud: true }));
    }

    ui.options.forEach((option) => {
        const name = option.dataset.option;

        option.querySelector('[data-switch]').addEventListener('click', () => {
            if (! described) {
                return;
            }

            if (name === 'new_tab') {
                options = { ...options, new_tab: ! chosenOption('new_tab') };
            } else {
                const rel = new Set(described.chosen?.rel ?? []);

                rel.has(name) ? rel.delete(name) : rel.add(name);
                options = { ...options, rel: RELS.filter((candidate) => rel.has(candidate)) };
            }

            option.querySelector('[data-switch]').setAttribute('aria-checked', String(! chosenOption(name)));
            ask();
        });
    });

    // Back to the default: the focus goes to the first switch, because the button itself hides.
    ui.back.addEventListener('click', () => {
        options = {};
        ui.options.find((option) => ! option.hidden)?.querySelector('[data-switch]')?.focus();
        ask();
    });

    /** Finishes the upload field before the picker closes; true unless it kept a description the server refused. */
    async function finished() {
        if (! uploadField) {
            return true;
        }

        const waits = [];

        uploadField.dispatchEvent(new CustomEvent('made-cms:upload-finish', { detail: { wait: (promise) => waits.push(promise) } }));

        return (await Promise.all(waits)).every((result) => result !== false);
    }

    /** Closes without a choice, once the upload field is finished. */
    async function leave() {
        if (await finished() && dialog.open) {
            dialog.close();
        }
    }

    async function use() {
        if (! request || ! await finished() || ! request) {
            return;
        }

        // A typed destination is asked for again, so what the editor typed last counts.
        if (typed[kind]) {
            await ask({ loud: true });
        }

        if (described === null) {
            typed[kind]?.input.focus();

            return;
        }

        const choose = request.choose;
        const value = {
            ...described.target,
            ...(described.differs ? { new_tab: described.chosen.new_tab, rel: [...described.chosen.rel] } : {}),
        };
        const answer = described;

        answers.set(question(value), answer);
        dialog.close();
        choose?.(value, answer);
    }

    ui.use.addEventListener('click', use);
    ui.cancel.addEventListener('click', leave);
    ui.close.addEventListener('click', leave);

    // Escape leaves like "Annuleren", after the upload field finished.
    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        leave();
    });

    // Enter in a typed field uses the link, as a form would.
    for (const input of [ui.url, ui.email, ui.subject, ui.tel]) {
        input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                use();
            }
        });
    }

    const outside = (event) => {
        const box = dialog.getBoundingClientRect();

        return event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom;
    };

    // A click on the dimmed page beside the dialog closes it, like "Annuleren".
    dialog.addEventListener('pointerdown', (event) => {
        downOutside = outside(event);
    });
    dialog.addEventListener('click', (event) => {
        if (downOutside && outside(event)) {
            leave();
        }

        downOutside = false;
    });

    /** Tab goes round inside the dialog, never out to the browser. */
    dialog.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') {
            return;
        }

        const focusable = [...dialog.querySelectorAll('button, input, select, textarea, a[href], [tabindex]')]
            .filter((element) => ! element.disabled && element.tabIndex >= 0 && element.checkVisibility());
        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last?.focus();
        } else if (! event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first?.focus();
        }
    });

    dialog.addEventListener('close', () => {
        window.clearTimeout(typing);
        window.clearTimeout(searching);
        asked++;

        // However it closed (the browser may close it on a second Escape without asking): a document whose bytes still
        // travel stops, one the server is storing lands in Media, and a typed description is stored.
        uploadField?.dispatchEvent(new CustomEvent('made-cms:upload-stop'));
        uploadField?.dispatchEvent(new CustomEvent('made-cms:upload-finish', { detail: { wait: () => {} } }));

        const opener = request?.opener ?? null;

        request = null;

        if (opener?.isConnected) {
            opener.focus();
        }
    });

    // The side panel asks what a link is for its button, through the same answers.
    dialog.addEventListener('made-cms:describe-link', async (event) => {
        const { value, done } = event.detail ?? {};

        done?.(await describe(value));
    });
}

document.querySelectorAll('[data-link-picker]').forEach(picker);
