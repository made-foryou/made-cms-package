/*
 * Made CMS pages: the menu behind the button in the top-left corner.
 * It peeks open once when a page loads, until the editor clicks the button for the first time; after that
 * it stays as the editor left it. The state lives on <html data-menu>, set before the first paint by the
 * layout; without this script the menu simply stays open. All copy comes from the markup.
 * Timings follow the design "Made CMS — Inloggen" (7.6).
 */

const PEEK_AFTER = 700;
const PEEK_CLOSE_AFTER = 2200;
const MENU_KEY = 'made-cms-menu';
const FOUND_KEY = 'made-cms-menu-found';
const NARROW = '(max-width: 720px)';

const root = document.documentElement;
const button = document.querySelector('.menuknop');
const menu = document.getElementById('made-cms-menu');

/* Storage can be blocked or full; the menu then simply forgets. */
function remember(key, value) {
    try {
        localStorage.setItem(key, value);
    } catch {
        // Nothing to remember it in.
    }
}

function isNarrow() {
    return window.matchMedia(NARROW).matches;
}

function show(state) {
    const open = state === 'open';

    root.dataset.menu = state;
    button.setAttribute('aria-expanded', String(open));
    button.setAttribute('aria-label', open ? button.dataset.labelClose : button.dataset.labelOpen);
    menu.inert = !open;
}

function found() {
    return 'menuFound' in root.dataset;
}

if (button && menu) {
    const timers = [];
    const stopPeeking = () => timers.splice(0).forEach(clearTimeout);

    show(root.dataset.menu === 'open' ? 'open' : 'dicht');

    if (!found() && root.dataset.menu === 'dicht') {
        timers.push(setTimeout(() => root.dataset.menu === 'dicht' && show('kier'), PEEK_AFTER));
        timers.push(setTimeout(() => root.dataset.menu === 'kier' && show('dicht'), PEEK_CLOSE_AFTER));
    }

    const peek = () => {
        if (!found() && root.dataset.menu === 'dicht') {
            show('kier');
        }
    };

    const unpeek = () => {
        if (!found() && root.dataset.menu === 'kier') {
            show('dicht');
        }
    };

    button.addEventListener('mouseenter', peek);
    button.addEventListener('focus', peek);
    button.addEventListener('mouseleave', unpeek);
    button.addEventListener('blur', unpeek);

    button.addEventListener('click', () => {
        stopPeeking();

        root.dataset.menuFound = '';
        remember(FOUND_KEY, '1');

        const next = root.dataset.menu === 'open' ? 'dicht' : 'open';

        show(next);
        remember(MENU_KEY, next);

        if (next === 'open' && isNarrow()) {
            menu.querySelector('a')?.focus();
        }
    });

    /* On a phone the open menu lies over the page: Escape or a tap next to it closes it. */
    const closeOverlay = (focusButton) => {
        if (root.dataset.menu !== 'open' || !isNarrow()) {
            return;
        }

        show('dicht');
        remember(MENU_KEY, 'dicht');

        if (focusButton) {
            button.focus();
        }
    };

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeOverlay(true);
        }
    });

    document.querySelector('.hoofd')?.addEventListener('click', () => closeOverlay(false));
}

/*
 * The header stays at the top of the window, with the menu and the cards that stay in view right under it. The
 * stylesheet decides where it stays; this only hands it the height of the header, which grows when its contents wrap.
 */
const header = document.querySelector('.kopbalk');

const headerMeasured = new Promise((measured) => {
    if (!header) {
        measured();

        return;
    }

    new ResizeObserver(([entry]) => {
        root.style.setProperty('--kopbalk-hoogte', `${entry.borderBoxSize[0].blockSize}px`);
        measured();
    }).observe(header);
});

/*
 * An address with a fragment (a card after saving, the open page in Links) shows its target right under the header.
 * The browser jumps to it before the height of the header is known and while the screen still slides in, so the
 * target would end under the header: once both are done, it goes there once more. Not when the editor scrolled in the
 * meantime, and not after a reload or going back, where the browser puts the page back where the editor left it.
 */
const fragment = location.hash.length > 1 ? document.getElementById(decodeURIComponent(location.hash.slice(1))) : null;

if (fragment && performance.getEntriesByType('navigation')[0]?.type === 'navigate') {
    let scrolledByEditor = false;
    const editorScrolls = () => {
        scrolledByEditor = true;
    };

    ['wheel', 'touchstart', 'keydown'].forEach((type) => window.addEventListener(type, editorScrolls, { once: true, passive: true }));

    const slides = document.querySelector('.inhoud')?.getAnimations().map((animation) => animation.finished) ?? [];

    Promise.allSettled([headerMeasured, ...slides]).then(() => {
        if (!scrolledByEditor) {
            fragment.scrollIntoView({ block: 'start' });
        }
    });
}

/*
 * The wizards of a new page (design 15.3–15.5), a new article (Nieuws 5.1–5.4) and a new form (Formulieren 9.1–9.4):
 * one form in steps, one question per step. Without this script every step shows and the form works the same. Where
 * the form asks an address, its preview follows the name; the server makes the real address. A name the steps repeat
 * ([data-title-echo], with the name of its field when that is not the title) follows what the editor types. All copy
 * comes from the markup.
 */

const wizard = document.querySelector('form[data-wizard]');

/* Roughly what the server does with a name: lowercase ascii, words joined by dashes. */
function slugify(text) {
    return text
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

if (wizard) {
    const steps = [...wizard.querySelectorAll('[data-stap]')];
    const title = wizard.elements.namedItem('title');
    const slug = wizard.elements.namedItem('slug');
    const slugField = wizard.querySelector('[data-slug-veld]');
    const slugEdit = wizard.querySelector('[data-slug-edit]');
    const previews = wizard.querySelectorAll('[data-slug-preview]');
    const echoes = [...wizard.querySelectorAll('[data-title-echo]')].map((element) => ({
        element,
        field: wizard.elements.namedItem(element.dataset.titleEcho || 'title'),
        untitled: element.textContent,
    }));
    const note = wizard.querySelector('[data-stapnoot]');
    let custom = slug !== null && slug.value !== '';
    let current = 1;

    const sync = () => {
        const value = slugify((custom ? slug : title)?.value ?? '');

        previews.forEach((preview) => {
            preview.textContent = value;
        });

        echoes.forEach(({ element, field, untitled }) => {
            element.textContent = field?.value.trim() || untitled;
        });
    };

    const show = (step, focus) => {
        current = step;

        steps.forEach((fieldset) => {
            fieldset.hidden = fieldset.dataset.stap !== String(step);
        });

        wizard.querySelectorAll('[data-balk]').forEach((bar) => {
            bar.classList.toggle('actief', bar.dataset.balk === String(step));
            bar.classList.toggle('gedaan', Number(bar.dataset.balk) < step);
        });

        if (note) {
            note.textContent = note.getAttribute(`data-tekst-${step}`) ?? note.textContent;
        }

        /* The chosen card of a step of cards, else its first field, else its heading: never the file input of an upload field. */
        if (focus) {
            const fieldset = steps[step - 1];
            const field = fieldset?.querySelector('input:checked, input:not([type="hidden"]):not([type="radio"]):not([type="file"]):not([tabindex="-1"]), textarea');

            (field ?? fieldset?.querySelector('.stapkop [tabindex="-1"]'))?.focus();
        }
    };

    /* On to the next step once the fields of this one are right, such as the name. */
    const next = () => {
        const fields = [...(steps[current - 1]?.querySelectorAll('input') ?? [])];

        if (fields.every((field) => field.reportValidity())) {
            show(current + 1, true);
        }
    };

    wizard.querySelectorAll('[data-stappen], [data-next], [data-back]').forEach((element) => {
        element.hidden = false;
    });

    if (slugField && slugEdit && !slugField.hasAttribute('data-open')) {
        slugField.hidden = true;
        slugEdit.hidden = false;
    }

    slugEdit?.addEventListener('click', () => {
        slugField.hidden = false;
        slugEdit.hidden = true;
        custom = true;
        slug.value = slug.value || slugify(title.value);
        slug.focus();
        sync();
    });

    new Set([title, ...echoes.map(({ field }) => field)]).forEach((field) => field?.addEventListener('input', sync));
    slug?.addEventListener('input', () => {
        custom = slug.value !== '';
        sync();
    });

    wizard.querySelectorAll('[data-next]').forEach((button) => button.addEventListener('click', next));
    wizard.querySelectorAll('[data-back]').forEach((button) => button.addEventListener('click', () => show(current - 1, true)));

    /* Enter before the last step goes on to the next one, instead of creating the page with the first place. */
    steps.slice(0, -1).forEach((fieldset) => {
        fieldset.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && event.target instanceof HTMLInputElement) {
                event.preventDefault();
                next();
            }
        });
    });

    /* After a refusal the form opens on the step with the error, also one that stands as a notice (the photo). */
    const failed = wizard.querySelector('.veld.fout, .veld-fout, [data-stap] [role="alert"]');

    sync();
    show(Number(failed?.closest('[data-stap]')?.dataset.stap ?? 1), false);
}

/*
 * A counter under a field ([data-teller], the summary of an article in Nieuw bericht and in "In de lijst"): the length
 * of the text on one line, as the server counts it, against the limit of the server, in the words of the markup.
 */

document.querySelectorAll('[data-teller]').forEach((counter) => {
    const field = counter.closest('form')?.elements.namedItem(counter.dataset.teller);
    const limit = Number(counter.dataset.limit);

    field?.addEventListener('input', () => {
        const length = [...field.value.replace(/\s+/g, ' ').trim()].length;
        const text = length === 0 ? counter.dataset.tekstLeeg : (length > limit ? counter.dataset.tekstLang : counter.dataset.tekst);

        counter.textContent = (text ?? '').replace(':count', String(length)).replace(':limit', String(limit));
        counter.classList.toggle('te-lang', length > limit);
    });
});

/* What a form would send, to see whether the editor changed it: without the token and the method. */
function sentBy(form) {
    return JSON.stringify([...new FormData(form)].filter(([name, value]) => typeof value === 'string' && name !== '_token' && name !== '_method'));
}

/*
 * A form that is lost when the editor leaves (form[data-leave-warning], Nieuw formulier): the browser asks first, while
 * the form differs from how it came. After a refusal ("refused") what was filled in is not stored either, so then it
 * always asks. Sending the form never asks.
 */

document.querySelectorAll('form[data-leave-warning]').forEach((form) => {
    const refused = form.dataset.leaveWarning === 'refused';
    const held = sentBy(form);
    let sending = false;

    form.addEventListener('submit', () => {
        sending = true;
    });

    window.addEventListener('beforeunload', (event) => {
        if (!sending && (refused || sentBy(form) !== held)) {
            event.preventDefault();
        }
    });
});

/*
 * "Niet opgeslagen" on a card that saves on its own (form[data-unsaved], the partial card-foot): it shows while what the
 * form sends differs from what it held when the screen came, and goes again when the editor types it back; "Opgeslagen"
 * goes at the first change. A script that sets a field itself (the photo field) tells the form with a change event.
 * After a refusal the server shows "Niet opgeslagen" itself, and it stays until the form is sent. Without this script
 * the form is a plain form.
 */

document.querySelectorAll('form[data-unsaved]').forEach((form) => {
    const stand = form.querySelector('[data-unsaved-stand]');
    const refused = stand !== null && ! stand.hidden;
    const held = sentBy(form);

    const follow = () => {
        const changed = refused || sentBy(form) !== held;

        if (stand) {
            stand.hidden = ! changed;
        }

        if (changed) {
            form.querySelectorAll('[data-saved-stand]').forEach((element) => element.remove());
        }
    };

    form.addEventListener('input', follow);
    form.addEventListener('change', follow);
});

/*
 * The card "Hoe Google hem ziet" on the screen of a page (design 15.2) and the panel of the Meta-overzicht (design
 * 9.1): the counters under the title and the description, the result in Google and the hint of the sitemap switch
 * follow what the editor types. The server counts the same way (MeasureMeta): the text on one line, in characters,
 * missing before too long before near the limit (config.warn, from MetaField::warnAbove()) before the default title,
 * and an empty description shows what Google gets without one (config.descriptionFallback, the summary of an article).
 * The panel also has a bar per field ([data-meta-bar], its fill an attribute of the svg) with its words
 * ([data-meta-said]), and a proposed description that "Gebruik dit voorstel" puts in the field. Without this script
 * the form shows what is stored and saves the same. The texts come from data-config. Every change is told as
 * made-cms:meta {title, description} on the document, so the card "Hoe je link gedeeld wordt" (share.js) shows the
 * same title and description in its shared link.
 */

const metaForm = document.querySelector('form[data-meta]');

if (metaForm) {
    const config = JSON.parse(metaForm.dataset.config ?? '{}');
    const texts = config.texts ?? {};
    const title = metaForm.querySelector('[data-meta-field="title"]');
    const description = metaForm.querySelector('[data-meta-field="description"]');
    const titlePreview = metaForm.querySelector('[data-meta-preview="title"]');
    const descriptionPreview = metaForm.querySelector('[data-meta-preview="description"]');
    const indexable = metaForm.querySelector('input[type="checkbox"][name="indexable"]');
    const sitemapHint = metaForm.querySelector('#made-cms-in_sitemap-hint');

    const oneLine = (text) => text.replace(/\s+/g, ' ').trim();

    const fill = (template, replace) => Object.entries(replace)
        .reduce((text, [key, value]) => text.replace(`:${key}`, String(value)), template ?? '');

    const count = (name, text, fallback) => {
        const counter = metaForm.querySelector(`[data-meta-count="${name}"]`);
        const limit = config.limits?.[name] ?? 0;
        const length = [...text].length;
        const missing = length === 0;
        const tooLong = length > limit;
        const near = !tooLong && config.warn?.[name] !== undefined && length > config.warn[name];
        const followed = name === 'description' ? texts.description_fallback : texts.fallback;
        const template = (missing && texts.missing) || (tooLong && texts.long) || (fallback && followed) || texts.count || '';

        counter.textContent = fill(template, { count: length, limit });
        counter.classList.toggle('ontbreekt', missing);
        counter.classList.toggle('te-lang', tooLong);
        bar(name, length, limit, missing ? 'missing' : tooLong ? 'long' : near ? 'near' : 'fits');
    };

    const tones = { missing: 'ontbreekt', long: 'te-lang', near: 'krap', fits: 'past' };

    const bar = (name, length, limit, state) => {
        const element = metaForm.querySelector(`[data-meta-bar="${name}"]`);
        const said = metaForm.querySelector(`[data-meta-said="${name}"]`);

        if (!element) {
            return;
        }

        element.classList.remove(...Object.values(tones));
        element.classList.add(tones[state]);
        element.querySelector('.metabalk-vulling')?.setAttribute('width', String(state === 'missing' || state === 'long' ? 100 : Math.round(length / limit * 100)));

        if (said) {
            said.textContent = fill(texts.said?.[state], { field: texts.fields?.[name] ?? '', count: length, limit });
        }
    };

    const sync = () => {
        const own = oneLine(title.value);
        const shown = own || config.fallback || '';
        const ownAbout = oneLine(description.value);
        const about = ownAbout || config.descriptionFallback || '';

        count('title', shown, own === '');
        count('description', about, ownAbout === '' && about !== '');

        titlePreview.textContent = shown;
        descriptionPreview.textContent = about || texts.empty || '';
        descriptionPreview.classList.toggle('leeg', about === '');

        if (indexable && sitemapHint) {
            sitemapHint.textContent = indexable.checked ? texts.sitemap : texts.sitemap_noindex;
        }

        document.dispatchEvent(new CustomEvent('made-cms:meta', { detail: { title: shown, description: about } }));
    };

    metaForm.addEventListener('input', sync);
    metaForm.addEventListener('change', sync);

    const suggestion = metaForm.querySelector('[data-meta-suggestion]');
    const suggest = metaForm.querySelector('[data-meta-suggest]');

    if (suggestion && suggest) {
        suggest.hidden = false;
        suggest.addEventListener('click', () => {
            description.value = suggestion.textContent.trim();
            description.dispatchEvent(new Event('input', { bubbles: true }));
            description.focus();
        });
    }

    sync();
}

// The alt text of an image on the screen Alt-teksten: the meter follows the typing against the advised length (amber
// above it, red above what an alt text holds), the proposal can be taken over, and the choice that the image is
// decorative switches the field off (the server lets the choice win, also without this script).
const altForm = document.querySelector('form[data-alt]');

if (altForm) {
    const config = JSON.parse(altForm.dataset.config ?? '{}');
    const texts = config.texts ?? {};
    const field = altForm.querySelector('[data-alt-field]');
    const decorative = altForm.querySelector('[data-alt-decorative]');
    const bar = altForm.querySelector('[data-alt-bar]');
    const said = altForm.querySelector('[data-alt-said]');
    const counter = altForm.querySelector('[data-alt-count]');
    const advised = config.advised ?? 125;
    const max = config.max ?? 255;

    const fill = (template, replace) => Object.entries(replace)
        .reduce((text, [key, value]) => text.replaceAll(`:${key}`, String(value)), template ?? '');

    const sync = () => {
        const length = [...field.value.trim()].length;
        const off = decorative?.checked === true;
        const state = off ? 'decorative' : length === 0 ? 'empty' : length > max ? 'too_long' : length > advised ? 'long' : 'fits';
        const tone = { too_long: 'te-lang', long: 'krap', fits: 'past' }[state] ?? '';
        const replace = { count: length, limit: advised, max };

        field.disabled = off;
        counter.textContent = fill(texts.count, replace);
        counter.classList.toggle('te-lang', state === 'too_long');
        bar.classList.remove('te-lang', 'krap', 'past');

        if (tone !== '') {
            bar.classList.add(tone);
        }

        bar.querySelector('.metabalk-vulling')?.setAttribute('width', String(
            state === 'too_long' ? 100 : (state === 'fits' || state === 'long' ? Math.min(100, Math.round(length / advised * 100)) : 0),
        ));
        said.textContent = fill(texts[state], replace);
    };

    field.addEventListener('input', sync);
    decorative?.addEventListener('change', () => {
        sync();

        if (! decorative.checked) {
            field.focus();
        }
    });

    const suggestion = altForm.querySelector('[data-alt-suggestion]');
    const suggest = altForm.querySelector('[data-alt-suggest]');

    if (suggestion && suggest) {
        suggest.hidden = false;
        suggest.addEventListener('click', () => {
            if (decorative?.checked) {
                decorative.checked = false;
            }

            field.value = suggestion.textContent.trim();
            sync();
            field.focus();
        });
    }

    sync();
}

// A form that saves as soon as its switch changes (the list of the sitemap). requestSubmit sends it as a click on its
// button would; the screen comes back at the same row. Without a script the form shows a button of its own.
for (const form of document.querySelectorAll('form[data-autosave]')) {
    form.addEventListener('change', () => form.requestSubmit());
}

// "Of kies:" beside a field (Redirects, design 9.5): a choice fills the field it names. Without a script the choices
// stay hidden and the field is typed.
for (const group of document.querySelectorAll('[data-fill-group]')) {
    const choices = [...group.querySelectorAll('[data-fill]')];
    const field = choices.length > 0 ? document.getElementById(choices[0].dataset.fill) : null;

    if (!field) {
        continue;
    }

    const press = () => {
        for (const choice of choices) {
            choice.setAttribute('aria-pressed', String(choice.dataset.value === field.value));
        }
    };

    for (const choice of choices) {
        choice.addEventListener('click', () => {
            field.value = choice.dataset.value;
            press();
            field.focus();
        });
    }

    field.addEventListener('input', press);
    group.hidden = false;
}

// The switch that was just saved gets the focus back, where the screen came back to. Only after the load: going to the
// fragment of the address takes the focus to the page, which is also why a browser leaves autofocus out there.
const refocus = document.querySelector('[data-refocus]');

if (refocus) {
    window.addEventListener('load', () => setTimeout(() => refocus.focus({ preventScroll: true }), 0), { once: true });
}

// A form whose work takes a moment (making the sitemap again): its button says it is busy, and a second click sends
// nothing more.
for (const form of document.querySelectorAll('form[data-busy]')) {
    form.addEventListener('submit', (event) => {
        if (form.dataset.sending === 'true') {
            event.preventDefault();

            return;
        }

        form.dataset.sending = 'true';
        const button = form.querySelector('button[type="submit"]');

        if (button) {
            button.textContent = form.dataset.busy;
            button.setAttribute('aria-busy', 'true');
            button.setAttribute('aria-disabled', 'true');
        }
    });
}

// Copying (the instruction for the developer, the key of two factor, the recovery codes): puts the text of its frame on
// the clipboard and says so. Where the browser refuses, the text is selected, so the editor copies it by hand. The
// button shows only with a script.
for (const button of document.querySelectorAll('button[data-copy]')) {
    const frame = button.closest('[data-copy-frame]');
    const source = frame?.querySelector('[data-copy-source]');
    const status = frame?.querySelector('[data-copy-status]');

    if (!source || !status) {
        continue;
    }

    button.hidden = false;
    button.addEventListener('click', async () => {
        try {
            // The server may hand the text to copy as it should land, such as one recovery code a line.
            await navigator.clipboard.writeText(source.dataset.copyText ?? source.textContent.trim());
            status.classList.remove('let');
            status.textContent = button.dataset.copied ?? '';
        } catch {
            window.getSelection()?.selectAllChildren(source);
            status.classList.add('let');
            status.textContent = button.dataset.refused ?? '';
        }
    });
}

// Printing the recovery codes: the print styles leave out everything but them. The button shows only with a script.
for (const button of document.querySelectorAll('button[data-print]')) {
    button.hidden = false;
    button.addEventListener('click', () => window.print());
}

// "Voor wie" of a rule of robots.txt: the field of a name of its own shows only when that is chosen. Without a script
// it is always there.
for (const choice of document.querySelectorAll('select[data-robots-bot]')) {
    const field = choice.form?.querySelector('[data-robots-name]');

    if (!field) {
        continue;
    }

    const follow = () => {
        field.hidden = choice.value !== choice.dataset.robotsBot;
    };

    choice.addEventListener('change', follow);
    follow();
}

// A dialog the server opened in the page (removing a page): modal once the script runs, so the screen behind it waits
// and the focus stays in it. Escape goes where "Toch niet" goes; without a script it stands open in the page.
for (const dialog of document.querySelectorAll('dialog[data-dialog][open]')) {
    dialog.close();
    dialog.showModal();

    // Going to the fragment of the address after the load takes the focus to the dialog itself.
    window.addEventListener('load', () => setTimeout(() => dialog.querySelector('[autofocus]')?.focus(), 0), { once: true });

    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        window.location.assign(dialog.dataset.close ?? window.location.pathname);
    });
}

// "Een andere pagina": choosing a page in its list chooses that card too.
for (const list of document.querySelectorAll('form[data-weghalen-keuze] select')) {
    list.addEventListener('change', () => {
        const radio = list.closest('label')?.querySelector('input[type="radio"]');

        if (radio) {
            radio.checked = true;
        }
    });
}
