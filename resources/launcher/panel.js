/*
 * The side panel of the edit shell: the fields of the chosen strip, saved as the draft while the editor types.
 *
 * The markup and every fixed text come from the server (the templates in cms/edit.blade.php and lang/); the
 * fields come from the definition of the strip type (GET …/strips/{id}). This file builds the controls, keeps the
 * values and sends every field of the strip to the server (PUT …/strips/{id}), which checks them against the strip
 * type. It talks JSON, so the shell and the site in its frame stay loaded. edit.js tells which strip and field are
 * chosen (made-cms:select). Every change goes to edit.js as the strip renders it (made-cms:input), so the site in the
 * frame follows while the editor types; after a save (made-cms:saved) edit.js reloads the frame only for a change it
 * could not show. The bar (bar.js) waits for the panel before it publishes (made-cms:flush) or throws the draft away
 * (made-cms:discarding), and the opbouw (structure.js) before it removes a strip (made-cms:removing). Choosing no strip
 * closes the fields; a strip that left the page (made-cms:strips) is forgotten, so putting it back loads it again.
 *
 * "Ongedaan maken" lives in the panel only: every strip keeps what the server stored before each save, for as long as
 * the shell is open, and a step back saves that again through the same endpoints.
 *
 * An image is the media element: it uploads a photo through the upload field (upload.js) and makes it the value of
 * the field. An upload runs on while the editor works elsewhere; the line at the foot of the panel tells how it goes.
 */

const SAVE_AFTER = 700;

// The words between asterisks of a field with emphasis, as Content\Strips\Emphasis finds them (and edit.js).
const EMPHASIS = /\*([^\s*](?:[^*]*[^\s*])?)\*/g;

const shell = document.querySelector('[data-edit-shell]');
const config = JSON.parse(document.querySelector('script[data-config]')?.textContent ?? '{}');
const texts = config.texts?.panel ?? {};

const slot = (name, root = shell) => root?.querySelector('[data-slot="' + name + '"]');

const ui = {
    form: slot('form'),
    stripView: slot('strip-view'),
    fields: slot('fields'),
    visible: slot('visible'),
    itemView: slot('item-view'),
    back: slot('back'),
    crumbStrip: slot('crumb-strip'),
    crumbList: slot('crumb-list'),
    crumbItem: slot('crumb-item'),
    itemPosition: slot('item-position'),
    itemError: slot('item-error'),
    itemFields: slot('item-fields'),
    done: slot('done'),
    remove: slot('remove'),
    saveRow: slot('save-row'),
    undo: slot('undo'),
    status: slot('status'),
    announce: slot('announce'),
    addedNote: slot('added-note'),
    addedText: slot('added-text'),
    removeStrip: slot('structure-remove'),
    uploadStatus: slot('upload-status'),
    uploadText: slot('upload-status-text'),
    uploadPercent: slot('upload-status-percent'),
    uploadLine: slot('upload-status-line'),
    uploadOpen: slot('upload-status-open'),
    uploadClose: slot('upload-status-close'),
    uploadUndo: slot('upload-status-undo'),
    expand: shell.querySelector('dialog[data-expand]'),
    expandPlace: slot('expand-place'),
    expandTitle: slot('expand-title'),
    expandBody: slot('expand-body'),
    expandClose: slot('expand-close'),
    expandDone: slot('expand-done'),
};

// Every strip the editor opened keeps its state, so going back to it loses nothing that was not saved yet.
const states = new Map();
let pages = [];
// The files of the media library the panel knows, by id: what it shows of an image and how the site renders it.
const media = new Map();
// The media elements on screen draw themselves again when a file they may show changed (the crop step).
const drawings = new Set();
let current = null;
let opening = 0;
let uid = 0;
// The field that is open in the large window, with what goes back into it once the window closes.
let enlarged = null;
// The place of the large window in the shell, where it waits while no field is open in it.
const expandHome = ui.expand?.previousElementSibling ?? null;

// While the bar throws the draft away nothing is saved, so no late save brings a draft back.
let paused = false;

/* Fills :placeholders like Laravel does: the longest name first, so :id never eats into :identifier. */
function format(text, replace = {}) {
    return Object.keys(replace)
        .sort((a, b) => b.length - a.length)
        .reduce((result, key) => result.replaceAll(':' + key, String(replace[key])), text ?? '');
}

function clone(value) {
    return value === undefined ? null : structuredClone(value);
}

function template(selector) {
    return document.querySelector('template[' + selector + ']').content.firstElementChild.cloneNode(true);
}

function announce(text) {
    ui.announce.textContent = '';
    window.setTimeout(() => {
        ui.announce.textContent = text;
    }, 50);
}

/* ---------------------------------------------------------------------------------------------------------------
 * Talking to the server
 * ------------------------------------------------------------------------------------------------------------ */

function stripUrl(id, suffix = '') {
    return format(config.urls?.strip, { strip: encodeURIComponent(id) }) + suffix;
}

async function request(method, url, body) {
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': config.csrf_token ?? '',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: body === undefined ? undefined : JSON.stringify(body),
    });

    let data = null;

    try {
        data = await response.json();
    } catch {
        data = null;
    }

    return { status: response.status, data };
}

/* ---------------------------------------------------------------------------------------------------------------
 * Opening a strip
 * ------------------------------------------------------------------------------------------------------------ */

async function open(id) {
    if (current?.id === id) {
        return;
    }

    if (current) {
        save(current);
    }

    const ticket = ++opening;
    let state = states.get(id);

    if (! state) {
        ui.form.hidden = true;
        ui.status.textContent = texts.loading ?? '';

        const { status, data } = await request('GET', stripUrl(id)).catch(() => ({ status: 0, data: null }));

        if (ticket !== opening) {
            return;
        }

        if (status !== 200 || ! data?.strip) {
            current = null;
            ui.form.hidden = false;
            ui.fields.replaceChildren();
            ui.stripView.hidden = true;
            ui.itemView.hidden = true;
            ui.status.textContent = status === 401 || status === 419 ? texts.expired : texts.load_failed;

            return;
        }

        pages = data.pages ?? pages;

        for (const file of data.strip.media ?? []) {
            media.set(file.id, file);
        }

        state = {
            id,
            label: data.strip.label,
            fields: data.strip.fields,
            values: data.strip.values,
            visible: data.strip.visible,
            // What the server holds now, and what it held before each save: the steps "Ongedaan maken" goes back.
            stored: { values: clone(data.strip.values), visible: data.strip.visible },
            history: [],
            undoing: false,
            errors: {},
            touched: new Set(),
            showAll: false,
            dirty: false,
            failed: null,
            saved: false,
            saving: null,
            added: null,
            again: false,
            timer: null,
            item: null,
            // Every change the frame is told about counts up; a save tells edit.js up to which change it stored.
            seq: 0,
            savedSeq: 0,
        };
        states.set(id, state);
    }

    current = state;
    render();
}

/* ---------------------------------------------------------------------------------------------------------------
 * Watching along: every change goes to edit.js as the strip renders it (Field::render()), so the site in the frame
 * can show it while the editor types. edit.js decides whether it can; a change it cannot show reloads the frame after
 * the next save.
 * ------------------------------------------------------------------------------------------------------------ */

/* The addresses the validation of a link accepts (LinkTarget::URL_PATTERN), so the frame never gets one the site would not render. */
const ADDRESS = /^(?:https?:\/\/\S+|mailto:\S+|tel:\S+|\/(?![/\\])\S*|#\S*)$/i;

/*
 * A link renders as its address; a page only while it is published, as on the site. The panel gets and sends a link
 * as a page, a file or an address (ExpandLinks); a destination it got as {link} is gone for good. Null when a visitor
 * cannot open it, undefined when only the server knows: an article or a file, until the server said where it is.
 */
function linkUrl(value) {
    const described = knownLinks.get(linkKey(value));

    if (described !== undefined) {
        return described.href;
    }

    // Only the server knows the anchor of a strip and whether a visitor sees it.
    if (isSet(value?.strip)) {
        return undefined;
    }

    if (isSet(value?.page)) {
        const page = pageOf(value.page);

        return page === null ? undefined : (page.status === 'published' ? page.path : null);
    }

    if (isSet(value?.link)) {
        return null;
    }

    return typeof value?.url === 'string' && value.url.length <= 2048 && ADDRESS.test(value.url) ? value.url : undefined;
}

/*
 * The links of rich text as a visitor gets them: their address, or only their words where a visitor cannot open it.
 * Null when the panel does not know the address of one, so the frame waits for the server.
 */
function renderedLinks(html) {
    const body = new DOMParser().parseFromString(html, 'text/html').body;

    for (const anchor of body.querySelectorAll('a')) {
        const link = linkIn(anchor);
        const href = link?.url ?? linkUrl(link);

        if (href === undefined) {
            return null;
        }

        if (href === null) {
            anchor.replaceWith(...anchor.childNodes);
        } else {
            anchor.replaceWith(Object.assign(document.createElement('a'), { href, innerHTML: anchor.innerHTML }));
        }
    }

    return body.innerHTML;
}

function rendered(field, value) {
    switch (field.type) {
        case 'link': {
            // As the site renders it, {href, target, rel}; the frame only changes the href, so how it opens waits for the server.
            const href = linkUrl(value) ?? null;

            return href === null ? null : { href };
        }
        case 'button': {
            const href = linkUrl(value?.link) ?? null;

            return typeof value?.text === 'string' && value.text !== '' && href !== null ? { text: value.text, link: { href } } : null;
        }
        case 'heading':
            return typeof value?.text === 'string' && value.text !== '' ? { ...headingValue(field, value), text: value.text } : null;
        case 'items':
            return null;
        case 'number':
            // Only a whole number reaches the site; anything else waits for the server to refuse it.
            return Number.isInteger(value) ? value : null;
        case 'money':
            // The site writes an amount as it likes, so the frame reloads after the save.
            return null;
        case 'image':
            // The id of a file, rendered as the server described it: {url, alt, width, height, focal, variants, srcset}.
            return media.get(value)?.image ?? null;
        case 'file':
            // Nothing to patch: the view prints the name, size and description of a file, so the frame reloads.
            return null;
        case 'rich_text': {
            // edit.js puts rich text into the site as HTML, so it only ever gets the markup the panel builds itself.
            const html = typeof value === 'string' ? richHtml(new DOMParser().parseFromString(value, 'text/html').body, field) : '';

            return html === '' ? null : renderedLinks(html);
        }
        default:
            return value ?? null;
    }
}

/* The text of a field with emphasis as a visitor reads it, without the asterisks around its emphasis. */
function withoutEmphasis(text) {
    return text.replace(EMPHASIS, '$1');
}

/*
 * One field of the strip changed: "kop", or "knoppen.1.knop" in an item, with the number of items so edit.js knows
 * the site shows the same list. A list itself ("knoppen") changes when an item is added, removed or moved. A text or
 * heading with emphasis says so, so edit.js shows the words between asterisks as an <em>.
 */
function liveInput(state, path, field, value) {
    const [key, , sub] = path.split('.');

    shell.dispatchEvent(new CustomEvent('made-cms:input', {
        detail: {
            id: state.id,
            path,
            type: field.type,
            value: rendered(field, value),
            count: sub === undefined ? null : (state.values[key]?.length ?? 0),
            seq: ++state.seq,
            emphasis: field.emphasis === true,
        },
    }));
}

/* The values changed at once ("Ongedaan maken"): every field that differs goes to the frame, a list as a whole. */
function followChanges(state, before, after) {
    for (const field of state.fields) {
        if (! same(before?.[field.key] ?? null, after?.[field.key] ?? null)) {
            liveInput(state, field.key, field, after?.[field.key] ?? null);
        }
    }
}

/* ---------------------------------------------------------------------------------------------------------------
 * Saving
 * ------------------------------------------------------------------------------------------------------------ */

function changed(state) {
    // Another change of the strip: "Ongedaan maken" on the line would no longer take back what the picker added.
    if (picked?.state === state) {
        picked = null;
        showUploads();
    }

    state.dirty = true;
    state.failed = null;
    window.clearTimeout(state.timer);
    state.timer = window.setTimeout(() => save(state), SAVE_AFTER);
    showStatus(state);
}

/* Leaving a field saves it right away, so the frame shows it without waiting for the pause after typing. */
function leave(state, path) {
    state.touched.add(path);

    if (state.dirty) {
        save(state);
    } else {
        showErrors(state);
    }
}

/* Every list in the values, with the item objects as they are now: new items get their id from the answer. */
function listsOf(state) {
    return state.fields
        .filter((field) => field.type === 'items')
        .map((field) => ({ key: field.key, items: [...(state.values[field.key] ?? [])] }));
}

async function save(state) {
    window.clearTimeout(state.timer);

    if (paused) {
        return null;
    }

    if (state.saving) {
        state.again = state.again || state.dirty;

        return state.saving;
    }

    if (! state.dirty) {
        showErrors(state);

        return null;
    }

    state.dirty = false;
    const undoing = state.undoing;
    const lists = listsOf(state);
    const values = clone(state.values);
    const upTo = state.seq;

    state.undoing = false;

    state.saving = request('PUT', stripUrl(state.id), { values })
        .catch(() => ({ status: 0, data: null }))
        .then(({ status, data }) => {
            // An answer that is no strip (a proxy page, an empty body) did not store anything the panel can trust.
            if (status === 200 && data?.strip) {
                // A new item gets its id here, and so does an item that came back with "Ongedaan maken".
                for (const { key, items } of lists) {
                    (data.strip.values[key] ?? []).forEach((stored, index) => {
                        if (items[index] && items[index].id !== stored.id) {
                            items[index].id = stored.id;
                        }
                    });
                }

                remember(state, { values: clone(data.strip.values), visible: state.stored.visible }, undoing);
                state.errors = {};
                state.failed = null;
                state.saved = true;
                state.savedSeq = Math.max(state.savedSeq, upTo);
                shell.dispatchEvent(new CustomEvent('made-cms:saved', { detail: { id: state.id, seq: upTo } }));
            } else if (status === 422) {
                state.errors = data?.errors ?? {};
                state.failed = 'invalid';
            } else {
                state.failed = status === 401 || status === 419 ? 'expired' : 'failed';
            }
        })
        .finally(() => {
            state.saving = null;

            if (state === current) {
                showErrors(state);
                refreshRows(state);
            }

            showStatus(state);

            if (state.again) {
                state.again = false;
                state.dirty = true;
                save(state);
            }
        });

    showStatus(state);

    return state.saving;
}

function showStatus(state) {
    if (state !== current) {
        return;
    }

    const count = Object.keys(state.errors).length;
    let text = state.saved ? texts.saved : '';

    if (state.saving) {
        text = texts.saving;
    } else if (state.dirty) {
        text = texts.unsaved;
    } else if (state.failed === 'invalid') {
        text = count === 1 ? texts.invalid_one : format(texts.invalid_many, { count });
    } else if (state.failed) {
        text = texts[state.failed];
    }

    ui.status.textContent = text ?? '';
    ui.status.dataset.state = state.saving ? 'saving' : (state.dirty ? 'unsaved' : (state.failed ? 'error' : (state.saved ? 'saved' : '')));
    ui.undo.disabled = ! undoable(state);
}

function unsaved() {
    return [...states.values()].some((state) => state.dirty || state.saving || state.failed);
}

/* ---------------------------------------------------------------------------------------------------------------
 * Errors: the server keys them by the path of a field ("kop", "knoppen.0.knop.text"). A message shows once the
 * editor left that field, finished the item or pressed "Opslaan als concept", never while a new item is still empty.
 * ------------------------------------------------------------------------------------------------------------ */

function errorShown(state, path) {
    if (state.showAll || state.touched.has(path)) {
        return true;
    }

    return [...state.touched].some((touched) => touched.startsWith('item:') && path.startsWith(touched.slice(5) + '.'));
}

function showErrors(state) {
    if (state !== current) {
        return;
    }

    for (const element of ui.form.querySelectorAll('[data-path]')) {
        const path = element.dataset.path;
        const message = state.errors[path]?.[0];
        const shown = message !== undefined && errorShown(state, path);
        const error = element.error;
        const input = element.input;

        element.classList.toggle('fout', shown);
        error.hidden = ! shown;
        error.textContent = shown ? message : '';
        input?.setAttribute('aria-invalid', String(shown));
    }

    if (state.item) {
        const path = state.item.key + '.' + state.item.index;
        const message = state.errors[path]?.[0];

        ui.itemError.hidden = message === undefined;
        ui.itemError.textContent = message ?? '';
    }

    showStatus(state);
}

/* Errors of a list keep pointing at the old places once its items move; the next save tells where they are now. */
function forgetErrorsOf(state, key) {
    for (const path of Object.keys(state.errors)) {
        if (path.startsWith(key + '.')) {
            delete state.errors[path];
        }
    }
}

/* ---------------------------------------------------------------------------------------------------------------
 * Rendering
 * ------------------------------------------------------------------------------------------------------------ */

function render() {
    const state = current;

    // The controls are made again: a field in the large window goes back first, so the window never goes with it.
    shrink();
    drawings.clear();

    ui.form.hidden = false;
    ui.visible.checked = state.visible;

    if (state.item) {
        renderItem(state);
    } else {
        ui.itemView.hidden = true;
        ui.stripView.hidden = false;
        ui.saveRow.hidden = false;
        ui.removeStrip.hidden = false;
        ui.fields.replaceChildren(...state.fields.map((field) => control(state, field, state.values, field.key)));
    }

    showAdded(state);

    showErrors(state);

    applyShown(state);
}

/*
 * The keys of the fields the values show, as ShownFields on the server decides them from show_when: a field without a
 * choice always, one with a choice while that choice above it shows and has one of its values, a missing choice by
 * its default. The panel only mirrors it, to hide what the server would wipe.
 */
function shownKeys(fields, values) {
    const shown = new Set();

    for (const field of fields) {
        const when = field.show_when;

        if (when) {
            const choice = fields.find((candidate) => candidate.key === when.field);
            const value = choice?.type === 'choice' && shown.has(choice.key)
                ? (Object.hasOwn(values ?? {}, choice.key) ? values[choice.key] : choice.default)
                : null;
            const text = typeof value === 'string' || typeof value === 'number' ? String(value) : null;

            if (text === null || ! when.values.includes(text)) {
                continue;
            }
        }

        shown.add(field.key);
    }

    return shown;
}

/*
 * Hides the controls of the fields a choice hides, in the open strip or the open item. Their values stay in the
 * session: choosing the old value again brings them back, while saving wipes them on the server.
 */
function applyShown(state) {
    if (state !== current) {
        return;
    }

    const list = state.item ? state.fields.find((candidate) => candidate.key === state.item.key) : null;
    const fields = list ? list.fields : state.fields;
    const values = list ? state.values[list.key]?.[state.item.index] : state.values;
    const shown = shownKeys(fields, values);

    for (const element of (list ? ui.itemFields : ui.fields).children) {
        if (element.dataset.path) {
            element.hidden = ! shown.has(element.dataset.path.split('.').pop());
        }
    }
}

function describedBy(element, input) {
    const units = element.querySelectorAll(':scope > .getal > [data-slot="prefix"]:not([hidden]), :scope > .getal > [data-slot="suffix"]:not([hidden])');
    const hint = element.querySelector(':scope > [data-slot="hint"]');
    const line = element.querySelector(':scope > [data-slot="link-line"]');
    const emphasis = element.querySelector(':scope > [data-slot="emphasis-hint"]:not([hidden])');
    const error = element.querySelector(':scope > [data-slot="error"]');
    const ids = [];

    for (const part of [...units, line, hint, emphasis, error]) {
        if (part) {
            part.id ||= 'paneel-' + (++uid);
            ids.push(part.id);
        }
    }

    input?.setAttribute('aria-describedby', ids.join(' '));
}

/*
 * One control for one field. The value lives in owner[key]: the values of the strip or an item of a list, so the
 * same controls work at the top of the strip and inside an item. A change goes to the frame as this field, unless
 * the control is part of a field (a part of a button), which then tells the frame itself.
 */
function control(state, field, owner, path, follow = null) {
    const element = template('data-field="' + field.type + '"');
    const label = slot('label', element);
    const hint = slot('hint', element);
    const input = slot('input', element);
    const key = path.split('.').pop();

    element.dataset.path = path;
    element.input = input;
    // Kept, because the large window takes the error along: the panel finds it here, wherever it stands.
    element.error = element.querySelector(':scope > [data-slot="error"]');
    label.textContent = field.label;

    if (hint) {
        hint.textContent = field.hint ?? hint.dataset.default ?? '';
        hint.hidden = hint.textContent === '';
    }

    // How to give a word emphasis, below the hint of the developer. A heading has it below its text, not in it.
    const emphasis = slot('emphasis-hint', element);

    if (emphasis) {
        emphasis.hidden = field.emphasis !== true;
    }

    if (input) {
        input.id = 'paneel-' + (++uid);
        input.setAttribute('aria-required', String(field.required));

        if (label.tagName === 'LABEL') {
            label.htmlFor = input.id;
        } else {
            label.id = 'paneel-' + (++uid);
            input.setAttribute('aria-labelledby', label.id);
        }
    }

    const set = (value) => {
        owner[key] = value;
        (follow ?? (() => liveInput(state, path, field, value)))();
        changed(state);

        if (field.type === 'choice') {
            applyShown(state);
        }
    };

    switch (field.type) {
        case 'text':
        case 'long_text':
            input.value = owner[key] ?? '';
            input.maxLength = field.max_length;
            input.addEventListener('input', () => set(input.value === '' ? null : input.value));
            break;
        case 'rich_text':
            richText(state, element, input, field, path, owner[key], set);
            break;
        case 'link':
            linkControl(state, element, input, field, path, owner[key], set);
            break;
        case 'choice':
            choice(input, field, owner[key], set);
            break;
        case 'number':
        case 'money':
            numberControl(element, input, field, owner[key], set);
            break;
        case 'button':
            button(state, element, field, owner, path);
            break;
        case 'heading':
            heading(state, element, field, owner, path);
            break;
        case 'items':
            items(state, element, field, owner, path);
            break;
        case 'image':
            image(state, element, field, owner, path, set);
            break;
        case 'file':
            file(state, element, field, owner, path, set);
            break;
    }

    describedBy(element, input);
    expandable(state, field, element, label, path);
    element.addEventListener('focusout', (event) => {
        // The picker of an image is part of the field while it is open: its choice saves the field.
        if (event.relatedTarget?.closest?.('[data-media-picker]')) {
            return;
        }

        if (! element.contains(event.relatedTarget) && field.type !== 'items' && field.type !== 'button' && field.type !== 'heading') {
            leave(state, path);
        }
    });

    return element;
}

/*
 * A number or an amount, with its units beside it. A number that matches the pattern of the input goes to the server
 * as a number, anything else as it is typed: the server reads an amount and says what is wrong with the rest.
 */
function numberControl(element, input, field, value, set) {
    for (const [name, text] of [['prefix', field.prefix], ['suffix', field.suffix]]) {
        const unit = slot(name, element);

        unit.textContent = text ?? '';
        unit.hidden = unit.textContent === '';
    }

    // The keyboard of a phone for numbers has no minus sign.
    if (field.min === null || field.min < 0) {
        input.inputMode = 'text';
    }

    input.value = field.type === 'money' ? typedAmount(field, value) : (value ?? '');
    input.addEventListener('input', () => {
        const text = input.value.trim();

        if (text === '') {
            set(null);
        } else {
            set(field.type === 'number' && ! input.validity.patternMismatch ? Number(text) : text);
        }
    });
}

/* A stored amount as an editor types one ("1850,50", or "1850" without cents); a typed one stays as it is. */
function typedAmount(field, value) {
    if (Number.isInteger(value?.cents)) {
        return writtenAmount(field, value.cents, false);
    }

    return typeof value === 'string' ? value : '';
}

/* Cents as the server writes an amount, with the separators it hands the panel: its cents only when it has them. */
function writtenAmount(field, cents, thousands = true) {
    const whole = String(Math.floor(Math.abs(cents) / 100));
    const rest = Math.abs(cents) % 100;

    return (cents < 0 ? '-' : '')
        + (thousands ? whole.replace(/\B(?=(\d{3})+(?!\d))/g, field.thousands_separator) : whole)
        + (rest === 0 ? '' : field.decimal_separator + String(rest).padStart(2, '0'));
}

/* A number or amount with the units of its field, as the lists of the CMS show it. */
function withUnits(field, text) {
    return text === '' ? '' : [field.prefix, text, field.suffix].filter((part) => part).join(' ');
}

function choice(select, field, value, set) {
    if (! field.required) {
        select.append(template('data-part="no-choice"'));
    }

    for (const option of field.options) {
        select.append(new Option(option.label, option.value));
    }

    select.value = value ?? '';
    select.addEventListener('change', () => set(select.value === '' ? null : select.value));
}

/* ---------------------------------------------------------------------------------------------------------------
 * Images: the media element (design 13.2, 13.3). The field holds the id of a file of the media library; the panel
 * shows the photo with its name, size, folder and alt text, that the field holds none, or that its file left Media.
 * "Kiezen uit media" opens the picker (media.js, the dialog [data-media-picker] in the shell) and the photo chosen
 * there is the value of the field. "Uploaden" opens the upload field below it, and the photo it takes is the value of
 * the field at once; its alt text follows once the editor saved it. Cropping (#54) follows.
 *
 * A photo goes into the folder the editor opened last in the picker (config.folder, then made-cms:media-folder), also
 * the photo of an upload field that is open already.
 *
 * An upload runs on while the editor works elsewhere. The panel keeps the field of every upload and hangs it in again
 * when it draws the field anew, so coming back shows how far it is. A photo that comes in goes to its field where it
 * is now; a strip that left the page, or an item "Ongedaan maken" took away, no longer gets it and the photo stays in
 * Media only.
 * ------------------------------------------------------------------------------------------------------------ */

// Every upload field the panel opened, until the editor closes it.
const uploads = new Set();

// The photo or file that came in out of sight, {place, field}, for the line at the foot of the panel until the editor
// chooses a strip or closes the line.
let arrived = null;

// The items the picker added to a list, said on the line at the foot of the panel with "Ongedaan maken" until the
// editor chooses a strip, changes that strip again or closes the line: {state, text}.
let picked = null;

// The items the picker added, marked "Nieuw" in their list until the editor chooses a strip.
let fresh = new WeakSet();

// The upload whose failure the line shows, for "Open dat veld" and its cross.
let shown = null;

// The folder an upload of the panel goes into: {id, name}, or null for "Alle bestanden".
let folder = config.folder ?? null;

/* Sends an upload field of the panel into the folder of the moment. */
function follow(upload) {
    upload.element.querySelector('[data-upload]')?.dispatchEvent(new CustomEvent('made-cms:upload-folder', { detail: { folder } }));
}

/* The strip or item a field is in, as the panel names it: "Hero", "Kaarten › Kaart 2". */
function stripPlace(state, path) {
    const [list, index] = path.split('.');
    const parts = [state.label];

    // A field of an item has the index of the item second; a part of a button (knop.link) is in the strip itself.
    if (/^\d+$/.test(index ?? '')) {
        const items = state.fields.find((candidate) => candidate.key === list);

        parts.push(format(texts.item, { item: items?.item_label ?? '', n: Number(index) + 1 }));
    }

    return parts.join(' › ');
}

/* Where an image or a file is, as the line at the foot of the panel names it: "Hero › Foto", "Kaarten › Kaart 2 › Icoon". */
function placeOf(state, field, path) {
    return stripPlace(state, path) + ' › ' + field.label;
}

/*
 * The values that hold the field of an upload now, with its path: the values of the strip, or its item wherever it
 * went in the list (by its id once "Ongedaan maken" put back a copy). Null once the strip or the item is gone.
 */
function where(upload) {
    const { state, list, key } = upload;

    if (states.get(state.id) !== state) {
        return null;
    }

    if (list === null) {
        return { owner: state.values, path: key };
    }

    const items = Array.isArray(state.values[list]) ? state.values[list] : [];
    let index = items.indexOf(upload.item);

    if (index < 0 && upload.item.id !== null && upload.item.id !== undefined) {
        index = items.findIndex((candidate) => candidate.id === upload.item.id);
    }

    if (index < 0) {
        return null;
    }

    upload.item = items[index];

    return { owner: items[index], path: list + '.' + index + '.' + key };
}

/* A text of the line at the foot of the panel in the words of the upload: a photo, or a file of a file field. */
function said(key, upload) {
    return upload?.field.type === 'file' ? (texts[key + '_file'] ?? texts[key]) : texts[key];
}

function uploadOf(state, owner, key) {
    return [...uploads].find((upload) => upload.state === state && upload.key === key && where(upload)?.owner === owner) ?? null;
}

/*
 * The line at the foot of the panel: the uploads on their way, with how far they are as a line along its top; else an
 * upload that failed out of sight, with a way to its field; else the photo that came in out of sight. The editor
 * closes a result with its cross; a photo still on its way stays.
 */
function showUploads() {
    const busy = [...uploads].filter((upload) => upload.busy);
    const failed = [...uploads].find((upload) => upload.failed && ! upload.seen) ?? null;
    let text = '';
    let state = '';
    let percent = null;

    if (busy.length > 0) {
        percent = Math.round(busy.reduce((sum, upload) => sum + (upload.percent ?? 0), 0) / busy.length);
        text = busy.length === 1
            ? format(said('upload_busy', busy[0]), { place: busy[0].place })
            : format(said('upload_busy_many', busy.find((upload) => upload.field.type !== 'file') ? null : busy[0]), { count: busy.length });
        state = 'busy';
    } else if (failed) {
        text = format(texts.upload_failed, { place: failed.place });
        state = 'failed';
    } else if (arrived) {
        text = format(said('upload_done', arrived), { place: arrived.place });
        state = 'done';
    } else if (picked) {
        text = picked.text;
        state = 'done';
    }

    // The line speaks only when its text changes, not with every percent.
    if (ui.uploadText.textContent !== text) {
        ui.uploadText.textContent = text;
    }

    ui.uploadPercent.textContent = percent === null ? '' : format(texts.upload_percent, { percent });
    ui.uploadLine.style.width = (percent ?? 0) + '%';
    ui.uploadOpen.hidden = state !== 'failed' || where(failed) === null;
    ui.uploadUndo.hidden = busy.length > 0 || failed !== null || arrived !== null || picked === null;
    ui.uploadClose.hidden = state !== 'failed' && state !== 'done';
    ui.uploadStatus.dataset.state = state;
    shown = failed;
}

/* Closes the upload field of an image or a file once nothing is on its way; the files it took stay in Media. */
function closeUpload(upload) {
    if (upload.busy) {
        return;
    }

    const focused = upload.element.contains(document.activeElement);

    uploads.delete(upload);
    upload.element.remove();
    upload.draw?.();

    if (focused) {
        upload.button?.focus();
    }

    showUploads();
}

/*
 * Opens the upload field of an image, or of a file field in its stand (the part "upload-document", "upload-video" or
 * "upload-file"), below it. upload.js starts the field once it is on the page.
 */
function openUpload(state, field, owner, path, part = 'upload') {
    const list = path.includes('.') ? path.split('.')[0] : null;
    const element = template('data-part="' + part + '"');
    const cancel = slot('image-upload-cancel', element);
    const upload = {
        state,
        field,
        list,
        item: list === null ? null : owner,
        key: path.split('.').pop(),
        element,
        busy: false,
        failed: false,
        seen: false,
        // A photo the editor chose in the picker while this one travelled: this one lands in Media only.
        superseded: false,
        percent: null,
        place: placeOf(state, field, path),
        waiting: [],
        draw: null,
        button: null,
    };
    const input = element.querySelector('[data-upload]');
    const busyHint = slot('image-upload-busy', element);

    // "Annuleren" stops a photo whose bytes still travel; one the server is storing lands in Media and stays open.
    cancel.addEventListener('click', () => {
        if (upload.busy) {
            input.dispatchEvent(new CustomEvent('made-cms:upload-stop'));
        }

        closeUpload(upload);
    });

    input.addEventListener('made-cms:upload', (event) => {
        const { busy, done, failed, percent, sending } = event.detail;

        if (busy && ! upload.busy) {
            const spot = where(upload);

            upload.place = spot ? placeOf(upload.state, upload.field, spot.path) : upload.place;
            upload.seen = false;
            upload.superseded = false;
        }

        upload.busy = busy;
        upload.percent = percent;
        upload.failed = ! busy && failed > 0;
        // An error the editor sees in the field needs no line at the foot of the panel.
        upload.seen ||= upload.failed && element.isConnected;
        cancel.hidden = busy ? ! sending : done > 0;
        busyHint.hidden = ! busy;

        if (! busy) {
            upload.waiting.splice(0).forEach((resolve) => resolve());
        }

        showUploads();
    });

    input.addEventListener('made-cms:uploaded', (event) => {
        const file = event.detail.file;
        const spot = where(upload);

        media.set(file.id, file);

        if (spot && ! upload.superseded) {
            spot.owner[upload.key] = file.id;
            liveInput(upload.state, spot.path, upload.field, file.id);
            changed(upload.state);
            leave(upload.state, spot.path);
            // Next to the field the photo shows itself; the line tells only an editor who is elsewhere.
            arrived = element.isConnected ? null : { place: placeOf(upload.state, upload.field, spot.path), field: upload.field };
        }

        upload.draw?.();
        showUploads();
    });

    // The editor left the moment "done": the alt text as it is stored goes to the panel and the frame.
    input.addEventListener('made-cms:upload-closed', (event) => {
        const spot = where(upload);

        for (const file of event.detail.files ?? []) {
            const before = media.get(file.id)?.alt ?? null;

            media.set(file.id, file);

            if (spot && spot.owner[upload.key] === file.id) {
                liveInput(upload.state, spot.path, upload.field, file.id);

                // The site prints the description of a file, which nothing patches: the strip saves again (no step of
                // "Ongedaan maken") and the frame reloads.
                if (upload.field.type === 'file' && (file.alt ?? null) !== before) {
                    changed(upload.state);
                }
            }
        }

        closeUpload(upload);
    });

    uploads.add(upload);

    return upload;
}

/* Waits for every photo on its way, so publishing takes the photo the editor is uploading. */
async function landed() {
    for (let busy = [...uploads].filter((upload) => upload.busy); busy.length > 0; busy = [...uploads].filter((upload) => upload.busy)) {
        await Promise.all(busy.map((upload) => new Promise((resolve) => upload.waiting.push(resolve))));
    }
}

/*
 * "Uploaden" of a media element: opens the upload field of the field below it, or closes one without a file on its way
 * (one that is busy or done keeps its files). An upload of this field that is still open comes back below it when the
 * field is drawn anew; an error in it is in sight then.
 */
function uploadButton(state, field, owner, path, { button, area, draw, part }) {
    const key = path.split('.').pop();
    const open = uploadOf(state, owner, key);

    if (open) {
        open.draw = draw;
        open.button = button;
        open.seen ||= open.failed;
        area.append(open.element);
        showUploads();
    }

    button.addEventListener('click', () => {
        let upload = uploadOf(state, owner, key);

        if (upload && ! slot('image-upload-cancel', upload.element).hidden) {
            closeUpload(upload);

            return;
        }

        if (! upload) {
            upload = openUpload(state, field, owner, path, part);
            area.append(upload.element);
            follow(upload);
        }

        upload.draw = draw;
        upload.button = button;
        draw();
        slot('upload-choose', upload.element)?.focus();
    });
}

/*
 * "Kiezen uit media" of a media element: the picker opens with the file of the field chosen, in the stand of the field
 * (kinds, for a file field); "Deze gebruiken" makes its choice the value of the field, wherever the field is now, and
 * a file of this field that still travels no longer overwrites it. Opened for an item of a list (many), it chooses
 * several photos: the first is the value of this field, every next one a new item right after it, as long as the list
 * takes them.
 */
function openPicker(state, field, owner, path, { opener, file, many, kinds = null, draw }) {
    const key = path.split('.').pop();
    const list = path.includes('.') ? path.split('.')[0] : null;
    const spot = { state, list, item: list === null ? null : owner, key };

    document.querySelector('[data-media-picker]')?.dispatchEvent(new CustomEvent('made-cms:pick', {
        detail: {
            field: field.label,
            place: stripPlace(state, path),
            hint: field.hint ?? null,
            file,
            many,
            kinds,
            opener,
            choose: (files) => {
                const now = where(spot);

                files.forEach((chosen) => media.set(chosen.id, chosen));

                if (! now || files.length === 0) {
                    return;
                }

                const travelling = uploadOf(state, now.owner, key);

                if (travelling?.busy) {
                    travelling.superseded = true;
                }

                now.owner[key] = files[0].id;
                liveInput(state, now.path, field, files[0].id);

                const added = list === null ? [] : addItems(state, list, now.owner, key, files.slice(1));

                changed(state);
                leave(state, now.path);
                draw();

                // Photos the list no longer took (it grew while the picker was open) are said, not dropped silently.
                const left = list === null ? 0 : files.length - 1 - added.length;

                if (added.length > 0 || left > 0) {
                    itemPlace(state);
                    tellPicked(state, list, now.owner, added, left);
                }
            },
        },
    }));
}

function image(state, element, field, owner, path, set) {
    const key = path.split('.').pop();
    const label = slot('label', element);
    const hint = slot('hint', element);
    const card = slot('image-card', element);
    const thumb = slot('image-thumb', element);
    const focal = slot('image-focal', element);
    const alt = slot('image-alt', element);
    const button = slot('image-upload', element);
    const pick = slot('image-pick', element);
    const crop = slot('image-crop', element);
    const remove = slot('image-remove', element);
    const area = slot('image-upload-area', element);

    label.id ||= 'paneel-' + (++uid);
    area.id = 'paneel-' + (++uid);
    element.setAttribute('aria-labelledby', label.id);
    button.setAttribute('aria-controls', area.id);
    remove.setAttribute('aria-label', format(texts.image_remove, { field: field.label }));

    if (! hint.hidden) {
        hint.id ||= 'paneel-' + (++uid);
        element.setAttribute('aria-describedby', hint.id);
    }

    // Clicking the image on the site puts the focus on "Uploaden".
    element.focusTarget = () => button;

    // A thumbnail that does not load makes way for the icon.
    thumb.addEventListener('error', () => {
        thumb.hidden = true;
    });

    const draw = () => {
        const value = owner[key] ?? null;
        const file = value === null ? null : (media.get(value) ?? null);
        const shown = file?.image ? file : null;
        const gone = value !== null && shown === null;
        const text = shown?.alt ?? '';

        card.dataset.state = shown ? 'filled' : (gone ? 'gone' : 'empty');
        slot('image-preview', element).hidden = shown === null;
        slot('image-file', element).hidden = shown === null;
        slot('image-none', element).hidden = value !== null;
        slot('image-empty', element).hidden = value !== null;
        slot('image-empty-text', element).hidden = value !== null;
        slot('image-gone', element).hidden = ! gone;
        slot('image-gone-icon', element).hidden = ! gone;
        remove.hidden = value === null;
        // Only a photo with an original to cut from can be cropped: not an svg, not an animated gif.
        crop.hidden = shown?.croppable !== true;
        button.setAttribute('aria-expanded', String(uploadOf(state, owner, key) !== null));

        if (shown === null) {
            return;
        }

        const position = (shown.image.focal.x * 100) + '% ' + (shown.image.focal.y * 100) + '%';

        if (thumb.getAttribute('src') !== shown.url) {
            thumb.hidden = false;
            thumb.src = shown.url;
        }

        thumb.style.objectPosition = position;
        focal.style.left = (shown.image.focal.x * 100) + '%';
        focal.style.top = (shown.image.focal.y * 100) + '%';
        slot('image-extension', element).textContent = shown.extension ?? '';
        slot('image-name', element).textContent = shown.name;
        slot('image-meta', element).textContent = [shown.meta, shown.folder ? format(texts.image_folder, { folder: shown.folder }) : null]
            .filter(Boolean)
            .join(' · ');
        // A photo left without an alt text on purpose (decorative) is no task: no dot.
        const missing = text === '' && shown.decorative !== true;

        slot('image-no-alt', element).hidden = ! missing;
        alt.textContent = missing ? texts.image_no_alt : (text === '' ? texts.image_decorative : format(texts.image_alt, { alt: text }));
        alt.dataset.alt = missing ? 'missing' : 'set';
    };

    uploadButton(state, field, owner, path, { button, area, draw, part: 'upload' });

    // The picker opens with the photo of the field chosen; "Deze gebruiken" makes its choice the value of the field,
    // wherever the field is now, and a photo of this field that still travels no longer overwrites it. Opened for an
    // item of a list, it chooses several photos: the first is the value of this field, every next one a new item
    // right after it, as long as the list takes them.
    pick.addEventListener('click', () => {
        const value = owner[key] ?? null;
        const file = value === null ? null : (media.get(value) ?? null);
        const list = path.includes('.') ? path.split('.')[0] : null;

        openPicker(state, field, owner, path, { opener: pick, file: file?.image ? file : null, many: manyFor(state, list, owner), draw });
    });

    // The crop step changes the file itself, on every page: the value of the field stays its id.
    crop.addEventListener('click', () => {
        const value = owner[key] ?? null;
        const file = value === null ? null : (media.get(value) ?? null);

        if (file?.croppable) {
            document.querySelector('[data-media-crop]')?.dispatchEvent(new CustomEvent('made-cms:crop', {
                detail: { files: [file], opener: crop },
            }));
        }
    });

    remove.addEventListener('click', () => {
        set(null);
        leave(state, path);
        draw();
        button.focus();
    });

    drawings.add(draw);
    draw();
}

/*
 * A document or a video of the media library, the media element of a file field: the file the field holds with its
 * name, size, folder and description, that it holds none, that its file left Media, or that it is of a kind the field
 * does not take ("past niet"). "Kiezen uit media" opens the picker in the stand of the field (its kinds), "Uploaden"
 * the upload field of those kinds below it; without one (the library takes none of its kinds) the editor only chooses.
 */
function file(state, element, field, owner, path, set) {
    const key = path.split('.').pop();
    const label = slot('label', element);
    const hint = slot('hint', element);
    const card = slot('file-card', element);
    const alt = slot('file-alt', element);
    const button = slot('file-upload', element);
    const pick = slot('file-pick', element);
    const remove = slot('file-remove', element);
    const area = slot('file-upload-area', element);
    const kinds = Array.isArray(field.kinds) && field.kinds.length > 0 ? field.kinds : ['document', 'video'];
    const stand = kinds.length === 1 ? kinds[0] : 'file';
    const part = 'upload-' + stand;

    label.id ||= 'paneel-' + (++uid);
    area.id = 'paneel-' + (++uid);
    element.setAttribute('aria-labelledby', label.id);
    button.setAttribute('aria-controls', area.id);
    button.hidden = document.querySelector('template[data-part="' + part + '"]') === null;
    remove.setAttribute('aria-label', format(texts.image_remove, { field: field.label }));
    slot('file-misfit-text', element).textContent = texts['file_misfit_' + stand] ?? '';

    if (! hint.hidden) {
        hint.id ||= 'paneel-' + (++uid);
        element.setAttribute('aria-describedby', hint.id);
    }

    // Clicking the file on the site puts the focus on "Uploaden", or on "Kiezen uit media" without it.
    element.focusTarget = () => (button.hidden ? pick : button);

    const draw = () => {
        const value = owner[key] ?? null;
        const stored = value === null ? null : (media.get(value) ?? null);
        const shown = stored !== null && kinds.includes(stored.kind) ? stored : null;
        const look = value === null ? 'empty' : (shown ? 'filled' : (stored ? 'misfit' : 'gone'));
        const text = shown?.alt ?? '';

        // A file of another kind looks like a file that is gone, with words of its own.
        card.dataset.state = look === 'misfit' ? 'gone' : look;
        card.dataset.kind = shown?.kind ?? (stand === 'file' ? 'document' : stand);
        slot('file-preview', element).hidden = shown === null;
        slot('file-file', element).hidden = shown === null;
        slot('file-none', element).hidden = value !== null;
        slot('file-empty', element).hidden = value !== null;
        slot('file-empty-text', element).hidden = value !== null;
        slot('file-gone', element).hidden = look !== 'gone';
        slot('file-misfit', element).hidden = look !== 'misfit';
        slot('file-gone-icon', element).hidden = look !== 'gone' && look !== 'misfit';
        remove.hidden = value === null;
        button.setAttribute('aria-expanded', String(uploadOf(state, owner, key) !== null));

        if (shown === null) {
            return;
        }

        slot('file-extension', element).textContent = shown.extension ?? '';
        slot('file-name', element).textContent = shown.name;
        slot('file-meta', element).textContent = [shown.meta, shown.folder ? format(texts.image_folder, { folder: shown.folder }) : null]
            .filter(Boolean)
            .join(' · ');
        // A document without a description is no task: the site then shows the name of the file.
        alt.textContent = text === '' ? texts.file_no_alt : format(texts.file_alt, { alt: text });
        alt.dataset.alt = text === '' ? 'none' : 'set';
    };

    uploadButton(state, field, owner, path, { button, area, draw, part });

    pick.addEventListener('click', () => {
        const value = owner[key] ?? null;
        const chosen = value === null ? null : (media.get(value) ?? null);

        openPicker(state, field, owner, path, { opener: pick, file: chosen !== null && kinds.includes(chosen.kind) ? chosen : null, many: null, kinds, draw });
    });

    remove.addEventListener('click', () => {
        set(null);
        leave(state, path);
        draw();
        (button.hidden ? pick : button).focus();
    });

    drawings.add(draw);
    draw();
}

/*
 * A file changed in the crop step (made-cms:media-changed): its new address, size, focal point, name or alt text. The
 * media elements show it at once. The frame reloads to show it (edit.js); a field of a strip that still holds a change
 * of its own goes to the frame again, so the reloaded page does not get the former address of the file patched in.
 */
function mediaChanged(file) {
    media.set(file.id, file);
    drawings.forEach((draw) => draw());

    for (const state of states.values()) {
        for (const field of state.fields) {
            if ((field.type === 'image' || field.type === 'file') && state.values[field.key] === file.id) {
                liveInput(state, field.key, field, file.id);
            }

            if (field.type === 'items' && Array.isArray(state.values[field.key])) {
                state.values[field.key].forEach((item, index) => {
                    for (const sub of field.fields ?? []) {
                        if ((sub.type === 'image' || sub.type === 'file') && item?.[sub.key] === file.id) {
                            liveInput(state, field.key + '.' + index + '.' + sub.key, sub, file.id);
                        }
                    }
                });
            }
        }
    }
}

/* A button is a text and a link: two parts of one value, {text, link}, or nothing when both are empty. */
function button(state, element, field, owner, path) {
    const parts = slot('parts', element);
    const key = path.split('.').pop();
    const write = (part, value) => {
        const next = { text: owner[key]?.text ?? null, link: owner[key]?.link ?? null, [part]: value };

        owner[key] = next.text === null && next.link === null ? null : next;
    };

    // The parts read and write the button through these, so each part works like a field of its own.
    const holder = {
        get text() { return owner[key]?.text ?? null; },
        set text(value) { write('text', value); },
        get link() { return owner[key]?.link ?? null; },
        set link(value) { write('link', value); },
    };

    // The frame shows a button as a whole: its text and the address it goes to.
    const follow = () => liveInput(state, path, field, owner[key]);

    parts.append(
        control(state, { key: 'text', type: 'text', label: field.parts.text, hint: null, required: field.required, max_length: 255 }, holder, path + '.text', follow),
        control(state, { key: 'link', type: 'link', label: field.parts.link, picker_label: field.label + ' › ' + field.parts.link, hint: null, required: field.required }, holder, path + '.link', follow),
    );
}

/*
 * A heading as the field stores it: {text, tag}, and with styles {text, tag, style}. A part it does not hold yet gets
 * the default of the field, and the changes replace their parts.
 */
function headingValue(field, value, changes = {}) {
    const styled = (field.styles ?? []).length > 0;
    const heading = { text: value?.text ?? null, tag: value?.tag ?? field.tag, ...changes };

    return styled ? { ...heading, style: changes.style ?? value?.style ?? field.style } : heading;
}

/*
 * A heading is a text with its level, {text, tag}. The panel edits its text; the heading keeps its level, or gets the
 * default level of the field when it had none. Whoever opens Meta-overzicht (config.heading_levels) chooses the level
 * next to the name of the field; anyone else sees it as a label, and the server keeps it for them. A heading with
 * styles also has a style, which every editor chooses next to the level.
 */
function heading(state, element, field, owner, path) {
    const parts = slot('parts', element);
    const key = path.split('.').pop();

    // The text reads and writes the heading through this, so it works like a field of its own.
    const holder = {
        get text() { return owner[key]?.text ?? null; },
        set text(value) { owner[key] = headingValue(field, owner[key], { text: value }); },
    };

    // The frame shows a heading as a whole: its text in the element of its level.
    const follow = () => liveInput(state, path, field, owner[key]);

    // The name of the field stands above the text with the level next to it, so the text needs no visible label.
    const text = control(state, { key: 'text', type: 'text', label: field.label, hint: null, required: field.required, max_length: field.max_length }, holder, path + '.text', follow);

    slot('label', text).classList.add('sr-only');
    parts.append(text);
    level(state, element, field, owner, path, follow);
    look(state, element, field, owner, path, follow);

    // The hints below the heading describe its text too.
    const input = slot('input', text);
    const hints = [...element.querySelectorAll(':scope > [data-slot="hint"], :scope > [data-slot="emphasis-hint"], :scope > [data-slot="level-hint"]')].filter((hint) => ! hint.hidden);

    input.setAttribute('aria-describedby', [input.getAttribute('aria-describedby'), ...hints.map((hint) => {
        hint.id ||= 'paneel-' + (++uid);

        return hint.id;
    })].filter(Boolean).join(' '));
}

/*
 * A button with a list of choices that opens below it in the panel (design 11.18–11.19): the level of a heading and
 * the kind of block in rich text. While the list is open it has the focus: the arrows, Home and End mark an option,
 * Enter and Space choose it and Escape closes only the list, not the large window around it, and gives the focus back
 * to the button. Leaving the list closes it. `chosen` gets the value of the option once the list is closed; what the
 * button does when pressed is up to its use, which opens the list at the value it marks.
 */
function listChoice(button, list, choices, { label, description, chosen }) {
    let active = 0;

    const options = choices.map((choice) => {
        const item = template('data-part="level"');

        item.id = 'paneel-' + (++uid);
        slot('level-label', item).textContent = label(choice);
        slot('level-description', item).textContent = description(choice);
        // The list keeps the focus, so choosing with the pointer does not close it before the click.
        item.addEventListener('mousedown', (event) => event.preventDefault());
        item.addEventListener('click', () => pick(choice.value));

        return item;
    });

    list.id = 'paneel-' + (++uid);
    list.replaceChildren(...options);
    button.setAttribute('aria-controls', list.id);

    const mark = (index) => {
        active = index;
        options.forEach((item, position) => item.classList.toggle('actief', position === index));
        list.setAttribute('aria-activedescendant', options[index].id);
        options[index].scrollIntoView({ block: 'nearest' });
    };

    const open = (value) => {
        list.hidden = false;
        button.setAttribute('aria-expanded', 'true');
        mark(Math.max(0, choices.findIndex((choice) => choice.value === value)));
        list.focus();
    };

    const close = () => {
        list.hidden = true;
        button.setAttribute('aria-expanded', 'false');
        list.removeAttribute('aria-activedescendant');
    };

    const pick = (value) => {
        close();
        chosen(value);
    };

    // While the list is open the button does not take the focus, so pressing it closes the list instead of reopening it.
    button.addEventListener('mousedown', (event) => {
        if (! list.hidden) {
            event.preventDefault();
        }
    });
    list.addEventListener('keydown', (event) => {
        const last = options.length - 1;

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            mark(Math.min(last, Math.max(0, active + (event.key === 'ArrowDown' ? 1 : -1))));
        } else if (event.key === 'Home' || event.key === 'End') {
            mark(event.key === 'Home' ? 0 : last);
        } else if (event.key === 'Enter' || event.key === ' ') {
            pick(choices[active].value);
        } else if (event.key === 'Escape') {
            close();
            button.focus();
        } else {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
    });
    list.addEventListener('focusout', (event) => {
        if (! list.hidden && event.relatedTarget !== button && ! list.contains(event.relatedTarget)) {
            close();
        }
    });

    return {
        open,
        close,
        opened: () => ! list.hidden,
        // Marks the option of the value as the chosen one.
        select: (value) => options.forEach((item, index) => item.setAttribute('aria-selected', String(choices[index].value === value))),
    };
}

/*
 * The level of a heading: a button with a list of the levels the field offers, each with what it means (design
 * 11.18–11.19), or a label for an editor who does not choose levels (11.20). Choosing saves at once; the frame reloads
 * after the save when the site printed another element. In an item the level belongs to that item (11.20b).
 */
function level(state, element, field, owner, path, follow) {
    const key = path.split('.').pop();
    const choice = slot('choice', element);
    const label = slot('label', element);
    const button = slot('level', element);
    const fixed = slot('level-fixed', element);
    const list = slot('levels', element);
    const hint = slot('level-hint', element);
    const current = () => owner[key]?.tag ?? field.tag;
    const name = (tag) => field.tags.find((option) => option.value === tag)?.label ?? tag;
    const styled = (field.styles ?? []).length > 0;

    choice.dataset.path = path + '.tag';
    choice.error = choice.querySelector(':scope > [data-slot="error"]');
    label.id ||= 'paneel-' + (++uid);

    if (! config.heading_levels) {
        button.remove();
        list.remove();
        fixed.textContent = name(current());
        fixed.setAttribute('aria-label', format(texts.level_fixed, { level: name(current()) }));
        hint.textContent = format(styled ? texts.level_fixed_style_hint : texts.level_fixed_hint, { level: name(current()) });

        return;
    }

    fixed.remove();
    choice.input = button;
    hint.textContent = path.includes('.') ? (styled ? hint.dataset.itemStyle : hint.dataset.item) : (styled ? hint.dataset.chooseStyle : hint.dataset.choose);

    const show = () => {
        const tag = current();

        slot('level-name', button).textContent = name(tag);
        button.setAttribute('aria-label', format(texts.level_choose, { level: name(tag) }));
        levels.select(tag);
    };

    const levels = listChoice(button, list, field.tags, {
        label: (option) => option.label,
        description: (option) => option.description,
        chosen: (tag) => {
            if (tag !== current()) {
                owner[key] = headingValue(field, owner[key], { tag });
                show();
                follow();
                changed(state);
                leave(state, path + '.tag');
            }

            button.focus();
        },
    });

    list.setAttribute('aria-labelledby', label.id);
    button.addEventListener('click', () => {
        if (levels.opened()) {
            levels.close();
            button.focus();
        } else {
            levels.open(current());
        }
    });

    show();
}

/*
 * The style of a heading with styles: how it looks on the site, apart from its level. A button next to the level with
 * a list of the styles the field offers, each with what it looks like, as the level has (design 11.18–11.19), for every
 * editor: the style does not change what Google reads. Choosing saves at once; the frame reloads after the save. In an
 * item the style belongs to that item. Without styles the button and its list go.
 */
function look(state, element, field, owner, path, follow) {
    const key = path.split('.').pop();
    const button = slot('style', element);
    const list = slot('styles', element);
    const choice = slot('style-choice', element);
    const styles = field.styles ?? [];

    if (styles.length === 0) {
        button.remove();
        choice.remove();

        return;
    }

    const current = () => owner[key]?.style ?? field.style;
    const name = (style) => styles.find((option) => option.value === style)?.label ?? style;

    button.hidden = false;
    choice.dataset.path = path + '.style';
    choice.error = choice.querySelector(':scope > [data-slot="error"]');
    choice.input = button;

    const show = () => {
        const style = current();

        slot('style-name', button).textContent = format(texts.style_name, { style: name(style) });
        button.setAttribute('aria-label', format(texts.style_choose, { style: name(style) }));
        looks.select(style);
    };

    const looks = listChoice(button, list, styles, {
        label: (option) => option.label,
        description: (option) => option.description,
        chosen: (style) => {
            if (style !== current()) {
                owner[key] = headingValue(field, owner[key], { style });
                show();
                follow();
                changed(state);
                leave(state, path + '.style');
            }

            button.focus();
        },
    });

    button.addEventListener('click', () => {
        if (looks.opened()) {
            looks.close();
            button.focus();
        } else {
            looks.open(current());
        }
    });

    show();
}

/* ---------------------------------------------------------------------------------------------------------------
 * Link (design 11.3): a button that says where the link goes and opens the picker of a link (link-picker.js) with
 * made-cms:choose-link. What a destination is, its title, its line and whether this place differs from its default,
 * comes from the server through the picker (made-cms:describe-link), so the panel never words a destination itself.
 * The value is what the picker hands back: {page}, {url}, {email, subject}, {tel} or {file}, with new_tab and rel where
 * the place differs; a destination the panel got as {link} is gone for good.
 * ------------------------------------------------------------------------------------------------------------ */

const linkPicker = document.querySelector('[data-link-picker]');
// What the server said of a destination, by its value: its title, so a summary names an article or an email too, and
// the address a visitor opens (null when they cannot), so the frame can watch along.
const knownLinks = new Map();

function isSet(value) {
    return value !== undefined && value !== null;
}

function pageOf(id) {
    return pages.find((page) => String(page.id) === String(id)) ?? null;
}

function linkKey(value) {
    return JSON.stringify(['page', 'strip', 'url', 'email', 'subject', 'tel', 'file', 'link'].map((key) => value?.[key] ?? null));
}

function hasLink(value) {
    return ['page', 'url', 'email', 'tel', 'file', 'link'].some((key) => isSet(value?.[key]));
}

function linkText(value) {
    if (! hasLink(value) || isSet(value.link)) {
        return '';
    }

    const described = knownLinks.get(linkKey(value));

    if (described !== undefined) {
        return described.title;
    }

    if (isSet(value.page)) {
        return pageOf(value.page)?.title ?? '';
    }

    return value.url ?? value.email ?? value.tel ?? '';
}

/* What the server says of a destination, through the picker; undefined when it could not be asked. */
function describeLink(value) {
    return new Promise((resolve) => {
        if (! linkPicker) {
            resolve(undefined);

            return;
        }

        linkPicker.dispatchEvent(new CustomEvent('made-cms:describe-link', { detail: { value, done: resolve } }));
    });
}

function learnLink(value, described) {
    knownLinks.set(linkKey(value), { title: described.button.title, href: described.href });
}

/* Opens the picker for a link of a field; choose gets the new value and what the server says of it. */
function chooseLink(state, field, path, value, opener, choose) {
    linkPicker?.dispatchEvent(new CustomEvent('made-cms:choose-link', {
        detail: {
            value: clone(value),
            field: field.picker_label ?? field.label,
            place: stripPlace(state, path),
            pages,
            opener,
            choose: (next, described) => {
                learnLink(next, described);
                choose(next, described);
            },
        },
    }));
}

/*
 * Draws what a link is: at once with what the panel knows itself, then with what the server says of it. An answer for
 * a link that was drawn over since is dropped. Show gets the kind, the title, the line below it and how it opens.
 */
function linkDrawer(show) {
    const words = config.texts?.link ?? {};
    let asked = 0;

    const local = (value) => {
        if (! hasLink(value)) {
            show('none', words.nothing ?? '', words.nothing_hint ?? '', '');
        } else if (isSet(value.link)) {
            show('page', words.gone ?? '', words.gone_sub ?? '', '');
        } else if (isSet(value.page)) {
            // Only the server names a strip: until it answers, the button names its page.
            show(isSet(value.strip) ? 'strip' : 'page', linkText(value), pageOf(value.page)?.path ?? '', '');
        } else if (isSet(value.file)) {
            // Only the server names a file: until it answers, the button says what it said of it before, if anything.
            show('file', linkText(value), '', '');
        } else {
            show(isSet(value.url) ? 'address' : (isSet(value.email) ? 'email' : 'phone'), linkText(value), '', '');
        }
    };

    const answered = (described) => show(described.icon ?? described.kind, described.button.title, described.button.sub ?? '', described.button.line ?? '');

    return {
        /* Draws a link of which the server said what it is. */
        described: (described) => {
            asked++;
            answered(described);
        },
        draw: async (value) => {
            const ticket = ++asked;

            local(value);

            if (! hasLink(value) || isSet(value.link)) {
                return;
            }

            const described = await describeLink(value);

            if (described) {
                learnLink(value, described);
            }

            if (ticket === asked && described) {
                answered(described);
            }
        },
    };
}

function showLinkIcon(holder, kind) {
    holder.querySelectorAll('[data-icon]').forEach((svg) => svg.toggleAttribute('hidden', svg.dataset.icon !== kind));
}

function linkControl(state, element, input, field, path, value, set) {
    const words = config.texts?.link ?? {};
    const line = slot('link-line', element);
    const clear = slot('link-clear', element);
    let chosen = value ?? null;

    clear.setAttribute('aria-label', format(words.clear, { field: field.label }));
    clear.title = clear.getAttribute('aria-label');

    const drawer = linkDrawer((kind, title, sub, how) => {
        const action = kind === 'none' ? words.choose : words.change;

        showLinkIcon(slot('link-icon', element), kind);
        slot('link-change', element).textContent = action ?? '';
        slot('link-title', element).textContent = title;
        slot('link-sub', element).textContent = sub;
        line.textContent = how;
        line.hidden = how === '';
        clear.hidden = ! hasLink(chosen);
        input.classList.toggle('weg', isSet(chosen?.link));
        input.setAttribute('aria-label', format(words.label, { field: field.label, title, sub, action }));
    });

    input.addEventListener('click', () => chooseLink(state, field, path, chosen, input, (next, described) => {
        chosen = next;
        set(next);
        drawer.described(described);
    }));

    clear.addEventListener('click', () => {
        chosen = null;
        set(null);
        drawer.draw(null);
        input.focus();
    });

    drawer.draw(chosen);
}

/* ---------------------------------------------------------------------------------------------------------------
 * Rich text: a contenteditable with a fixed toolbar. Before a value leaves the panel it is turned into the markup
 * the field keeps (p, strong, em, a, ul, ol, li, the sub-headings it takes and tables when it takes them); the server
 * cleans it again.
 * ------------------------------------------------------------------------------------------------------------ */

const BLOCKS = new Set(['P', 'DIV', 'BLOCKQUOTE', 'PRE', 'SECTION', 'ARTICLE', 'HEADER', 'FOOTER', 'TABLE', 'TR', 'FIGURE']);
const HEADINGS = 'h1, h2, h3, h4, h5, h6';
// The marks a heading inside keeps only its words, as RichTextParser::HOLDS_WORDS_ONLY.
const MARKS = new Set(['A', 'STRONG', 'EM']);
const DROP = new Set(['SCRIPT', 'STYLE', 'TEMPLATE', 'IFRAME', 'OBJECT', 'EMBED', 'NOSCRIPT']);

// The buttons of the toolbar that format with the browser: their command, and the state that presses them.
const TOOLBAR_COMMANDS = { bold: 'bold', emphasis: 'italic', bullets: 'insertUnorderedList', numbers: 'insertOrderedList' };

function escapeHtml(text) {
    return text.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');
}

/*
 * An address a link in rich text may have: http(s), mailto or tel, or an address on the site. It is read as the
 * browser reads it: without the spaces and control characters around it and the tabs and line breaks in it, and with
 * two slashes (or backslashes) at the start as another site.
 */
function safeHref(href) {
    const value = (href ?? '').replace(/^[\u0000- ]+|[\u0000- ]+$/g, '').replace(/[\t\n\r]/g, '');
    const scheme = value.match(/^([a-z][a-z0-9+.-]*):/i)?.[1]?.toLowerCase();

    if (value === '' || /^[\\/]{2}/.test(value)) {
        return null;
    }

    return scheme === undefined || ['http', 'https', 'mailto', 'tel'].includes(scheme) ? value : null;
}

/* The values a place may give the rel of a link, in their one order (LinkRel). */
const RELS = ['nofollow', 'sponsored', 'ugc'];

/*
 * The link an <a> in rich text holds, read as the server reads it (RichTextLinks): {link} for a destination that is
 * gone for good, {page}, {page, strip}, {file} or {url}, also for an email and a phone number, with new_tab and rel
 * where this place differs. Null for an <a> that goes nowhere a link may go.
 */
function linkIn(anchor) {
    const { cmsLink, cmsPage, cmsStripId, cmsFile, cmsNewTab, cmsRel } = anchor.dataset;
    const id = (text) => /^[0-9]+$/.test(text ?? '');
    const url = safeHref(anchor.getAttribute('href'));
    const target = () => {
        if (id(cmsLink)) {
            return { link: Number(cmsLink) };
        }

        if (id(cmsPage)) {
            return (cmsStripId ?? '') === '' ? { page: Number(cmsPage) } : { page: Number(cmsPage), strip: cmsStripId };
        }

        return id(cmsFile) ? { file: Number(cmsFile) } : { url };
    };

    if (! id(cmsLink) && ! id(cmsPage) && ! id(cmsFile) && url === null) {
        return null;
    }

    return {
        ...target(),
        ...(cmsNewTab === 'true' || cmsNewTab === 'false' ? { new_tab: cmsNewTab === 'true' } : {}),
        ...(cmsRel === undefined ? {} : { rel: RELS.filter((rel) => cmsRel.split(' ').includes(rel)) }),
    };
}

/* The attributes that write a link in rich text, in the order of RichTextLinks, so the same link is the same text. */
function linkAttributes(link) {
    const target = () => {
        if (isSet(link.link)) {
            return { 'data-cms-link': String(link.link) };
        }

        if (isSet(link.page)) {
            return { 'data-cms-page': String(link.page), ...(typeof link.strip === 'string' ? { 'data-cms-strip-id': link.strip } : {}) };
        }

        return isSet(link.file) ? { 'data-cms-file': String(link.file) } : { href: link.url };
    };

    return {
        ...target(),
        ...(typeof link.new_tab === 'boolean' ? { 'data-cms-new-tab': String(link.new_tab) } : {}),
        ...(Array.isArray(link.rel) ? { 'data-cms-rel': link.rel.join(' ') } : {}),
    };
}

function inline(node) {
    if (node.nodeType === Node.TEXT_NODE) {
        return escapeHtml(node.textContent.replaceAll(' ', ' '));
    }

    if (node.nodeType !== Node.ELEMENT_NODE || DROP.has(node.tagName)) {
        return '';
    }

    if (node.tagName === 'BR') {
        return ' ';
    }

    const content = [...node.childNodes].map(inline).join('');

    if (content.trim() === '') {
        return content;
    }

    switch (node.tagName) {
        case 'STRONG':
        case 'B':
            return '<strong>' + content + '</strong>';
        case 'EM':
        case 'I':
            return '<em>' + content + '</em>';
        case 'A': {
            const link = linkIn(node);

            return link === null ? content : '<a' + Object.entries(linkAttributes(link)).map(([name, text]) => ' ' + name + '="' + escapeHtml(text) + '"').join('') + '>' + content + '</a>';
        }
        default:
            return content;
    }
}

/*
 * Elements that end the words before them; in a cell of a table they become spaces (RichTextParser::ENDS_WORDS).
 */
const ENDS_WORDS = ['ADDRESS', 'ARTICLE', 'ASIDE', 'BLOCKQUOTE', 'BR', 'CAPTION', 'DD', 'DIV', 'DL', 'DT', 'FIGCAPTION', 'FIGURE', 'FOOTER', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'HEADER', 'HR', 'LI', 'MAIN', 'NAV', 'OL', 'P', 'PRE', 'SECTION', 'TABLE', 'TBODY', 'TD', 'TFOOT', 'TH', 'THEAD', 'TR', 'UL'];

/*
 * The words of a cell or caption with their bold, italic and links, as RichTextParser keeps them: blocks become
 * spaces, every run of spaces one, without spaces at the start or the end.
 */
function words(element) {
    const copy = element.cloneNode(true);

    for (const block of copy.querySelectorAll(ENDS_WORDS.join(','))) {
        block.replaceWith(' ', ...block.childNodes, ' ');
    }

    for (const dropped of copy.querySelectorAll([...DROP].join(','))) {
        dropped.remove();
    }

    copy.normalize();
    const walker = copy.ownerDocument.createTreeWalker(copy, NodeFilter.SHOW_TEXT);
    const texts = [];

    while (walker.nextNode()) {
        texts.push(walker.currentNode);
    }

    for (const text of texts) {
        text.data = text.data.replaceAll(' ', ' ').replace(/[ \t\n\r\f]+/g, ' ');
    }

    for (const text of texts) {
        text.data = text.data.replace(/^ +/, '');

        if (text.data !== '') {
            break;
        }
    }

    for (const text of texts.toReversed()) {
        text.data = text.data.replace(/ +$/, '');

        if (text.data !== '') {
            break;
        }
    }

    return [...copy.childNodes].map(inline).join('');
}

function rowsIn(group) {
    return [...group.children].filter((child) => child.tagName === 'TR');
}

function cellsIn(row) {
    return [...row.children].filter((child) => child.tagName === 'TD' || child.tagName === 'TH');
}

/*
 * A table in the one shape the server keeps (RichTextParser): a header row in a thead when its first row was one and
 * other rows follow, then the rows in a tbody; a footer becomes its last rows and a caption a paragraph before it. In
 * the panel every row also gets as many cells as the longest, so the editor always edits a whole grid.
 */
function tableHtml(table) {
    const head = [];
    const rows = [];
    const foot = [];
    let before = '';

    // A thead shows at the top and a tfoot at the bottom, wherever they stand in the markup.
    for (const part of table.children) {
        if (part.tagName === 'CAPTION') {
            const caption = words(part);
            before += caption === '' ? '' : '<p>' + caption + '</p>';
        } else if (part.tagName === 'THEAD') {
            head.push(...rowsIn(part));
        } else if (part.tagName === 'TBODY') {
            rows.push(...rowsIn(part));
        } else if (part.tagName === 'TFOOT') {
            foot.push(...rowsIn(part));
        } else if (part.tagName === 'TR') {
            rows.push(part);
        }
    }

    const all = [...head, ...rows, ...foot].filter((row) => cellsIn(row).length > 0);

    if (all.length === 0) {
        return before;
    }

    const width = Math.max(...all.map((row) => cellsIn(row).length));
    const header = all.length > 1 && (head.includes(all[0]) || cellsIn(all[0]).every((cell) => cell.tagName === 'TH'));
    const row = (tr, kind) => {
        const cells = cellsIn(tr).map(words);
        const whole = [...cells, ...Array(width - cells.length).fill('')];

        return '<tr>' + whole.map((html) => '<' + kind + '>' + html + '</' + kind + '>').join('') + '</tr>';
    };

    return before + '<table>'
        + (header ? '<thead>' + row(all[0], 'th') + '</thead>' : '')
        + '<tbody>' + all.slice(header ? 1 : 0).map((tr) => row(tr, 'td')).join('') + '</tbody>'
        + '</table>';
}

/*
 * The markup of rich text as the field keeps it. A heading becomes the element its level maps to (heading_map of the
 * field, from RichText::headingMap()): a sub-heading the field takes or a paragraph, holding its words.
 */
function richHtml(root, field = {}) {
    const tables = field.tables === true;
    const headings = field.heading_map ?? {};
    const blocks = [];
    let paragraph = '';

    const flush = () => {
        if (paragraph.trim() !== '') {
            blocks.push('<p>' + paragraph.trim() + '</p>');
        }

        paragraph = '';
    };

    const walk = (parent) => {
        for (const node of parent.childNodes) {
            if (tables && node.nodeType === Node.ELEMENT_NODE && node.tagName === 'TABLE') {
                flush();
                blocks.push(tableHtml(node));
            } else if (node.nodeType === Node.ELEMENT_NODE && (node.tagName === 'UL' || node.tagName === 'OL')) {
                flush();
                const items = [...node.children]
                    .filter((child) => child.tagName === 'LI')
                    .map((child) => [...child.childNodes].map(inline).join('').trim())
                    .filter((item) => item !== '')
                    .map((item) => '<li>' + item + '</li>');

                if (items.length > 0) {
                    const tag = node.tagName.toLowerCase();
                    blocks.push('<' + tag + '>' + items.join('') + '</' + tag + '>');
                }
            } else if (node.nodeType === Node.ELEMENT_NODE && node.matches(HEADINGS)) {
                flush();
                const tag = headings[node.localName] ?? 'p';
                const content = words(node);

                if (content !== '') {
                    blocks.push('<' + tag + '>' + content + '</' + tag + '>');
                }
            } else if (node.nodeType === Node.ELEMENT_NODE && (BLOCKS.has(node.tagName) || (! DROP.has(node.tagName) && ((tables && node.querySelector('table')) || (! MARKS.has(node.tagName) && node.querySelector(HEADINGS)))))) {
                // A wrapper around a table or a heading (a spreadsheet or Google Docs puts one around what it copies)
                // is a block of its own.
                flush();
                walk(node);
                flush();
            } else if (node.nodeType === Node.ELEMENT_NODE && node.tagName === 'BR') {
                flush();
            } else {
                paragraph += inline(node);
            }
        }
    };

    walk(root);
    flush();

    return blocks.filter((block) => block !== '').join('');
}

/*
 * What a paste with a table or a heading brings into rich text: its tables when the field takes them, its headings as
 * the sub-headings the field makes of them, the rest as plain paragraphs, as a paste without them brings only its text.
 */
function pastedHtml(html, field) {
    const pasted = new DOMParser().parseFromString(richHtml(new DOMParser().parseFromString(html, 'text/html').body, field), 'text/html').body;

    for (const mark of pasted.querySelectorAll('strong, em, a')) {
        if (! mark.closest('table')) {
            mark.replaceWith(...mark.childNodes);
        }
    }

    for (const list of pasted.querySelectorAll(':scope > ul, :scope > ol')) {
        list.replaceWith(...[...list.children].map((item) => Object.assign(document.createElement('p'), { innerHTML: item.innerHTML })));
    }

    return pasted.innerHTML;
}

/*
 * The kind of block the caret is in, for rich text with sub-headings: a button first in the toolbar with a list of the
 * blocks the field offers, "Alinea" and its sub-headings, each with its level (design 11.18–11.19). A list or a table
 * holds plain text only, so there the button is off and says "Alinea". Choosing makes every block of the selection
 * that kind through the browser, so its undo takes it back, and the editor keeps typing where it was. Returns the step
 * that shows the block of the caret.
 */
function blockChoice(element, editor, field, changed) {
    const button = slot('block', element);
    const list = slot('blocks', element);
    const choices = field.blocks ?? [];

    if (choices.length === 0) {
        return () => {};
    }

    button.hidden = false;

    // The selection in the text when the list opened: the list takes the focus, choosing puts it back.
    let saved = null;

    const selected = () => {
        const selection = document.getSelection();
        const range = selection?.rangeCount > 0 ? selection.getRangeAt(0) : null;

        return range !== null && editor.contains(range.commonAncestorContainer) ? range : null;
    };

    // A heading as the field makes it, anything else a paragraph.
    const current = (range) => {
        const node = range?.startContainer ?? null;
        const heading = (node?.nodeType === Node.ELEMENT_NODE ? node : node?.parentElement)?.closest(HEADINGS) ?? null;

        return heading !== null && editor.contains(heading) ? (field.heading_map?.[heading.localName] ?? 'p') : 'p';
    };

    const plainOnly = (range) => range !== null && [...editor.querySelectorAll('ul, ol, table')].some((each) => range.intersectsNode(each));
    const name = (value) => (choices.find((choice) => choice.value === value) ?? choices[0]).label;

    const show = () => {
        const range = selected();
        const off = plainOnly(range);
        const value = off ? 'p' : current(range);

        slot('block-name', button).textContent = name(value);
        button.disabled = off;
        button.title = off ? button.dataset.disabledTitle : '';
        button.setAttribute('aria-label', format(texts.block_choose, { block: name(value) }));
        blocks.select(value);
    };

    // Back in the text, with the selection it had when the list opened.
    const back = () => {
        editor.focus();

        if (saved !== null) {
            const selection = document.getSelection();

            selection.removeAllRanges();
            selection.addRange(saved);
        }
    };

    const blocks = listChoice(button, list, choices, {
        label: (choice) => choice.level ?? '',
        description: (choice) => choice.label,
        chosen: (value) => {
            back();

            if (value !== current(saved)) {
                document.execCommand('formatBlock', false, '<' + value + '>');
                changed();
            }
        },
    });

    // The toolbar keeps the focus in the text on a press, so the button toggles the list without taking the focus.
    button.addEventListener('click', () => {
        if (blocks.opened()) {
            blocks.close();
            back();
        } else {
            saved = selected()?.cloneRange() ?? null;
            blocks.open(current(saved));
        }
    });

    show();

    return show;
}

/*
 * In the editor every link has an address, also one to a page: the browser only treats an <a> with one as a link, so
 * what is typed at its end stays outside it and a screen reader names it. The value leaves that address out.
 */
const NO_ADDRESS = '#';
// The address the browser makes a new link with, so the editor finds it again and gives it its destination.
const NEW_LINK = '#made-cms-new-link';
// How long after a click in the text a second one still makes it a double click, in ms.
const DOUBLE_CLICK = 350;

function richText(state, element, editor, field, path, value, set) {
    const tables = field.tables === true;
    const toolbar = slot('toolbar', element);
    const linkLine = slot('link', element);
    const linkButton = toolbar.querySelector('[data-command="link"]');
    const tableBar = slot('table', element);
    const tableButton = toolbar.querySelector('[data-command="table"]');
    // The selection in the text when the picker of a link opened: the picker takes the focus, closing it puts it back.
    let range = null;
    // The link and the cell the caret was in last: their buttons work on them, also when they have the focus.
    let link = null;
    let cell = null;
    let clicked = null;

    linkLine.setAttribute('aria-labelledby', ['link-title', 'link-sub'].map((name) => (slot(name, element).id = 'paneel-' + (++uid))).join(' '));
    toolbar.querySelector('[data-command="emphasis"]').setAttribute('aria-describedby', slot('emphasis-explained', element).id = 'paneel-' + (++uid));
    tableButton.hidden = ! tables;

    // The value comes from the server already cleaned; it is cleaned once more before it enters the panel.
    editor.innerHTML = richHtml(new DOMParser().parseFromString(value ?? '', 'text/html').body, field);

    const linkDrawn = linkDrawer((kind, title, sub, how) => {
        showLinkIcon(slot('link-icon', element), kind);
        slot('link-title', element).textContent = title;
        slot('link-sub', element).textContent = [sub, how].filter((text) => text !== '').join(' · ');
    });

    const giveAddresses = () => {
        for (const anchor of editor.querySelectorAll('a:not([href])')) {
            anchor.setAttribute('href', NO_ADDRESS);
        }
    };

    const update = () => {
        const html = richHtml(editor, field);

        set(html === '' ? null : html);
    };

    const showBlock = blockChoice(element, editor, field, () => {
        update();
        pressed();
    });

    // The sub-heading the caret is in, or null.
    const headingAt = (node) => {
        const found = (node?.nodeType === Node.ELEMENT_NODE ? node : node?.parentElement)?.closest(HEADINGS) ?? null;

        return found !== null && editor.contains(found) ? found : null;
    };

    // A list in a sub-heading would make it hold blocks: it becomes a paragraph first. A table goes below it.
    const leaveHeading = () => {
        if (headingAt(document.getSelection()?.anchorNode) !== null) {
            document.execCommand('formatBlock', false, '<p>');
        }
    };

    const cellAt = (node) => {
        const found = (node?.nodeType === Node.ELEMENT_NODE ? node : node?.parentElement)?.closest('td, th') ?? null;

        return found !== null && editor.contains(found) ? found : null;
    };

    const pressed = () => {
        window.clearTimeout(clicked);

        const anchor = document.getSelection()?.anchorNode ?? null;
        const inside = editor.contains(anchor);

        for (const [command, state] of Object.entries(TOOLBAR_COMMANDS)) {
            toolbar.querySelector('[data-command="' + command + '"]').setAttribute('aria-pressed', String(inside && document.queryCommandState(state)));
        }

        showBlock();

        if (inside) {
            cell = tables ? cellAt(anchor) : null;
        } else if (cell !== null && ! editor.contains(cell)) {
            cell = null;
        }

        const table = cell?.closest('table') ?? null;

        if (inside || (link !== null && ! editor.contains(link))) {
            showLink(linkOfSelection());
        }

        tableButton.setAttribute('aria-pressed', String(cell !== null));
        tableBar.hidden = cell === null;

        if (table !== null) {
            tableBar.querySelector('[data-command="row-above"]').disabled = cell.parentElement.parentElement.tagName === 'THEAD';
            tableBar.querySelector('[data-command="header"]').setAttribute('aria-pressed', String(table.tHead !== null));
            tableBar.querySelector('[data-command="header"]').disabled = table.tHead === null && table.rows.length < 2;
        }
    };

    const selected = () => {
        const selection = document.getSelection();
        const found = selection?.rangeCount > 0 ? selection.getRangeAt(0) : null;

        return found !== null && editor.contains(found.commonAncestorContainer) ? found : null;
    };

    const select = (found) => {
        const selection = document.getSelection();

        editor.focus();
        selection.removeAllRanges();
        selection.addRange(found);
    };

    /*
     * The link the selection is in, also when it holds exactly the words of one link: the browser may put the ends of
     * a selection just outside it. A selection with more words than a link makes a new one.
     */
    const linkOfSelection = () => {
        const found = selected();

        if (found === null) {
            return null;
        }

        const node = found.commonAncestorContainer;
        const around = (node.nodeType === Node.ELEMENT_NODE ? node : node.parentElement).closest('a');

        if (around !== null && editor.contains(around)) {
            return around;
        }

        const touched = found.collapsed ? [] : [...editor.querySelectorAll('a')].filter((each) => found.intersectsNode(each));

        return touched.length === 1 && touched[0].textContent.trim() === found.toString().trim() ? touched[0] : null;
    };

    const showLink = (found, described = null) => {
        const same = found !== null && found === link;

        link = found;
        linkLine.hidden = link === null;
        linkButton.setAttribute('aria-pressed', String(link !== null));

        if (described !== null) {
            linkDrawn.described(described);
        } else if (link !== null && ! same) {
            linkDrawn.draw(linkIn(link));
        }
    };

    /* The caret at the start or the end of an element, or its whole content selected. */
    const putCaret = (target, where) => {
        const caret = document.createRange();

        caret.selectNodeContents(target);

        if (where !== 'whole') {
            caret.collapse(where === 'start');
        }

        select(caret);
    };

    const emptyCell = (kind) => {
        const fresh = document.createElement(kind);
        // A cell without content gets no caret in every browser.
        fresh.append(document.createElement('br'));

        return fresh;
    };

    /*
     * The editor keeps an empty paragraph before, between and after tables where they touch the edge of the text or
     * each other, so there is always room to type around a table. The value leaves empty paragraphs out.
     */
    const keepParagraphs = () => {
        for (const table of editor.querySelectorAll(':scope > table')) {
            if (table.previousElementSibling === null || table.previousElementSibling.tagName === 'TABLE') {
                table.before(Object.assign(document.createElement('p'), { innerHTML: '<br>' }));
            }

            if (table.nextElementSibling === null || table.nextElementSibling.tagName === 'TABLE') {
                table.after(Object.assign(document.createElement('p'), { innerHTML: '<br>' }));
            }
        }
    };

    /* Rows as long as the longest, also after Backspace or cutting took a cell away. */
    const keepGrids = () => {
        for (const table of editor.querySelectorAll('table')) {
            const rows = [...table.rows];

            if (rows.length === 0) {
                table.remove();
                continue;
            }

            const width = Math.max(...rows.map((row) => row.cells.length));

            for (const row of rows) {
                while (row.cells.length < width) {
                    row.append(emptyCell(row.parentElement.tagName === 'THEAD' ? 'th' : 'td'));
                }
            }
        }
    };

    const changedTable = (target, where) => {
        keepGrids();
        keepParagraphs();

        if (target !== null && editor.contains(target)) {
            putCaret(target, where);
        }

        update();
        pressed();
    };

    const insertTable = () => {
        const before = new Set(editor.querySelectorAll('table'));
        const row = (kind) => '<tr>' + ('<' + kind + '><br></' + kind + '>').repeat(3) + '</tr>';

        editor.focus();
        document.execCommand('insertHTML', false, '<table><thead>' + row('th') + '</thead><tbody>' + row('td').repeat(2) + '</tbody></table>');

        const table = [...editor.querySelectorAll('table')].find((found) => ! before.has(found)) ?? null;

        changedTable(table?.rows[0]?.cells[0] ?? null, 'start');
    };

    /* The kind of cell of a row: a header cell in the header row. */
    const kindOf = (row) => row.parentElement.tagName === 'THEAD' ? 'th' : 'td';

    const addRow = (below) => {
        const table = cell.closest('table');
        const row = cell.parentElement;
        const fresh = document.createElement('tr');
        const width = Math.max(...[...table.rows].map((each) => each.cells.length));

        for (let i = 0; i < width; i++) {
            fresh.append(emptyCell('td'));
        }

        if (row.parentElement.tagName === 'THEAD') {
            // Below the header row is the first row of the table.
            table.tBodies[0].prepend(fresh);
        } else if (below) {
            row.after(fresh);
        } else {
            row.before(fresh);
        }

        changedTable(fresh.cells[Math.min(cell.cellIndex, width - 1)], 'start');
    };

    const addColumn = (right) => {
        const index = cell.cellIndex;
        let target = null;

        for (const row of cell.closest('table').rows) {
            const fresh = emptyCell(kindOf(row));
            const beside = row.cells[index] ?? null;

            if (beside === null) {
                row.append(fresh);
            } else if (right) {
                beside.after(fresh);
            } else {
                beside.before(fresh);
            }

            target = row === cell.parentElement ? fresh : target;
        }

        changedTable(target, 'start');
    };

    const removeTable = () => {
        const table = cell.closest('table');
        const after = table.nextElementSibling;
        const before = table.previousElementSibling;

        table.remove();
        cell = null;
        editor.focus();
        changedTable(after ?? before, after === null ? 'end' : 'start');
    };

    const removeRow = () => {
        const table = cell.closest('table');
        const rows = [...table.rows];
        const row = cell.parentElement;

        if (rows.length === 1) {
            removeTable();

            return;
        }

        const next = rows[rows.indexOf(row) + 1] ?? rows[rows.indexOf(row) - 1];
        const index = cell.cellIndex;

        if (row.parentElement.tagName === 'THEAD') {
            table.deleteTHead();
        } else {
            row.remove();
        }

        // A header row without rows below it is a row itself, as the server keeps it.
        if (table.tHead !== null && table.tBodies[0].rows.length === 0) {
            toBody(table);
        }

        changedTable(next.cells[Math.min(index, next.cells.length - 1)], 'start');
    };

    const removeColumn = () => {
        const table = cell.closest('table');
        const index = cell.cellIndex;
        const row = cell.parentElement;

        if (Math.max(...[...table.rows].map((each) => each.cells.length)) === 1) {
            removeTable();

            return;
        }

        for (const each of table.rows) {
            each.cells[index]?.remove();
        }

        changedTable(row.cells[Math.min(index, row.cells.length - 1)], 'start');
    };

    /* Replaces every cell of the row by one of the kind, with what it held. */
    const recast = (row, kind) => {
        for (const old of [...row.cells]) {
            const fresh = document.createElement(kind);

            fresh.append(...old.childNodes);
            old.replaceWith(fresh);
        }
    };

    const toBody = (table) => {
        const row = table.tHead.rows[0];

        recast(row, 'td');
        table.tBodies[0].prepend(row);
        table.deleteTHead();
    };

    const toggleHeader = () => {
        const table = cell.closest('table');
        const index = cell.cellIndex;
        const first = table.rows[0];

        if (table.tHead !== null) {
            toBody(table);
        } else {
            recast(first, 'th');
            table.createTHead().append(first);
        }

        const row = cell.isConnected ? cell.parentElement : table.rows[0];

        changedTable(row.cells[Math.min(index, row.cells.length - 1)], 'end');
    };

    const command = (name) => {
        editor.focus();
        pressed();
        document.execCommand('defaultParagraphSeparator', false, 'p');

        if (name === 'bullets' || name === 'numbers') {
            leaveHeading();
        }

        if (Object.hasOwn(TOOLBAR_COMMANDS, name)) {
            document.execCommand(TOOLBAR_COMMANDS[name]);
        } else if (name === 'table') {
            // There is no table in a cell: in a table the button only shows where the caret is.
            if (cell === null) {
                insertTable();
            }

            return;
        } else if (name === 'link') {
            pickLink(linkOfSelection());

            return;
        }

        update();
        pressed();
    };

    const tableCommand = (name) => {
        if (cell === null || ! editor.contains(cell)) {
            return;
        }

        ({
            'row-above': () => addRow(false),
            'row-below': () => addRow(true),
            'row-remove': removeRow,
            'column-left': () => addColumn(false),
            'column-right': () => addColumn(true),
            'column-remove': removeColumn,
            header: toggleHeader,
            'table-remove': removeTable,
        })[name]?.();
    };

    /* Puts the link in the text: the selected words become it, or without them the title of where it goes. */
    const makeLink = (title) => {
        if (title === null) {
            document.execCommand('createLink', false, NEW_LINK);
        } else {
            document.execCommand('insertHTML', false, '<a href="' + NEW_LINK + '">' + escapeHtml(title) + '</a>');
        }

        // A selection over several paragraphs or cells makes a link in each.
        return [...editor.querySelectorAll('a[href="' + NEW_LINK + '"]')];
    };

    /*
     * Opens the picker for the link in the text, or for a new one. The browser makes a new link, so its undo takes it
     * back; another destination changes the link itself, which only "Ongedaan maken" takes back.
     */
    const pickLink = (current) => {
        range = selected()?.cloneRange() ?? null;

        const back = () => {
            if (range === null) {
                editor.focus();
            } else {
                select(range);
            }
        };

        chooseLink(state, field, path, current === null ? null : linkIn(current), { isConnected: true, focus: back }, (next, described) => {
            // Rich text writes an email and a phone number as the address a visitor opens.
            const target = isSet(next.page) || isSet(next.file) ? next : { url: described.href, new_tab: next.new_tab, rel: next.rel };
            const caret = range === null || range.collapsed;

            learnLink(target, described);
            back();

            const made = current === null ? makeLink(caret ? described.button.title : null) : [current];

            for (const anchor of made) {
                for (const name of anchor.getAttributeNames()) {
                    anchor.removeAttribute(name);
                }

                for (const [name, text] of Object.entries(linkAttributes(target))) {
                    anchor.setAttribute(name, text);
                }
            }

            giveAddresses();

            if (current === null && caret && made.length > 0) {
                putCaret(made[0], 'end');
            }

            range = selected()?.cloneRange() ?? null;
            update();
            pressed();
            showLink(link, described);
        });
    };

    /* The words of the link stay; the browser takes it away, so its undo puts it back. */
    const removeLink = () => {
        const found = selected();
        const ends = found === null ? null : [found.startContainer, found.startOffset, found.endContainer, found.endOffset];

        putCaret(link, 'whole');
        document.execCommand('unlink');

        if (ends !== null && editor.contains(ends[0]) && editor.contains(ends[2])) {
            document.getSelection().setBaseAndExtent(...ends);
        }

        update();
        pressed();
    };

    for (const bar of [toolbar, tableBar, linkLine]) {
        // A button keeps the selection in the text, so it knows where to work.
        bar.addEventListener('mousedown', (event) => event.preventDefault());
    }

    toolbar.addEventListener('click', (event) => {
        const name = event.target.closest('[data-command]')?.dataset.command;

        if (name) {
            command(name);
        }
    });

    tableBar.addEventListener('click', (event) => {
        const name = event.target.closest('[data-command]:not(:disabled)')?.dataset.command;

        if (name) {
            tableCommand(name);
        }
    });

    linkLine.addEventListener('click', (event) => {
        const name = event.target.closest('[data-command]')?.dataset.command;

        if (link === null || ! editor.contains(link)) {
            return;
        }

        if (name === 'link-change') {
            pickLink(link);
        } else if (name === 'link-remove') {
            removeLink();
        }
    });

    /*
     * In a cell Tab goes to the next cell and Shift+Tab to the one before; from the last and the first cell they leave
     * the table as always, so the keyboard never gets stuck in it. Enter goes to the cell below, from the last row to
     * the paragraph below the table.
     */
    editor.addEventListener('keydown', (event) => {
        const here = tables && ! event.isComposing && ! event.altKey && ! event.ctrlKey && ! event.metaKey ? cellAt(document.getSelection()?.anchorNode) : null;

        if (here === null) {
            return;
        }

        const table = here.closest('table');

        if (event.key === 'Tab') {
            const cells = [...table.querySelectorAll('th, td')];
            const next = cells[cells.indexOf(here) + (event.shiftKey ? -1 : 1)];

            if (next !== undefined) {
                event.preventDefault();
                putCaret(next, 'whole');
                pressed();
            }
        } else if (event.key === 'Enter') {
            event.preventDefault();
            const rows = [...table.rows];
            const below = rows[rows.indexOf(here.parentElement) + 1] ?? null;

            keepParagraphs();
            const target = below === null ? table.nextElementSibling : below.cells[Math.min(here.cellIndex, below.cells.length - 1)];

            if (target) {
                putCaret(target, 'end');
            }

            pressed();
        }
    });

    // Pasting from Word or another site brings only its text; the toolbar adds the markup. A field that takes tables
    // keeps a pasted table, outside a cell: a cell holds no table. A field with sub-headings keeps a pasted heading as
    // the sub-heading it makes of it, outside a list and a cell: they hold plain text only.
    editor.addEventListener('paste', (event) => {
        event.preventDefault();
        const html = event.clipboardData?.getData('text/html') ?? '';
        const anchor = document.getSelection()?.anchorNode;
        const inCell = cellAt(anchor) !== null;
        const inList = (anchor?.nodeType === Node.ELEMENT_NODE ? anchor : anchor?.parentElement)?.closest('li') ?? null;
        const table = tables && ! inCell && /<table[\s>]/i.test(html);
        const heading = (field.blocks ?? []).length > 0 && ! inCell && ! (inList !== null && editor.contains(inList)) && /<h[1-6][\s>]/i.test(html);

        if (table || heading) {
            document.execCommand('insertHTML', false, pastedHtml(html, field));
            giveAddresses();
            changedTable(null, 'start');

            return;
        }

        const text = event.clipboardData?.getData('text/plain') ?? '';

        document.execCommand('insertText', false, inCell ? text.replace(/[ \t\r\n]+/g, ' ').trim() : text);
    });
    editor.addEventListener('input', () => {
        if (tables) {
            keepGrids();
        }

        update();
    });
    editor.addEventListener('keyup', pressed);
    // The lines of a table and a link move the text when they come or go. After a click they wait until it can no longer
    // be the first of a double click, so the second one lands on the same word.
    editor.addEventListener('mousedown', () => window.clearTimeout(clicked));
    editor.addEventListener('mouseup', () => {
        window.clearTimeout(clicked);
        clicked = window.setTimeout(pressed, DOUBLE_CLICK);
    });

    // Koppen opens the text at one of its headings: the caret at its start. A heading that is gone leaves the focus.
    element.toHeading = (nth) => {
        const heading = editor.querySelectorAll(HEADINGS)[nth] ?? null;

        if (heading === null) {
            return false;
        }

        putCaret(heading, 'start');
        heading.scrollIntoView({ block: 'nearest' });
        pressed();

        return true;
    };
    editor.addEventListener('focus', () => document.execCommand('defaultParagraphSeparator', false, 'p'));

    giveAddresses();

    // The address of an article and a file comes from the server, so the frame can show its link once the editor types.
    for (const anchor of editor.querySelectorAll('a')) {
        const found = linkIn(anchor);

        if (linkUrl(found) === undefined) {
            describeLink(found).then((described) => described && learnLink(found, described));
        }
    }

    if (tables) {
        keepParagraphs();
    }
}

/* ---------------------------------------------------------------------------------------------------------------
 * The large window: long and rich text over the whole shell, for a text that is too long for the panel.
 * ------------------------------------------------------------------------------------------------------------ */

/* The button beside the label of a field that opens it in the large window, named by that label for a screen reader. */
function expandable(state, field, element, label, path) {
    const button = slot('expand', element);

    if (! button) {
        return;
    }

    label.id ||= 'paneel-' + (++uid);
    button.setAttribute('aria-describedby', label.id);
    button.addEventListener('click', () => enlarge(state, field, element, path));
}

/*
 * Opens the field in the large window. The window hangs in the field while it is open and the text, its hint and its
 * error move into it, so they never leave the field: it saves when the focus leaves it, an item takes its title from
 * it and the panel shows its refusal there. It is the same text, so it can never differ from the one in the panel.
 */
function enlarge(state, field, element, path) {
    shrink();

    const head = element.querySelector(':scope > .veld-kop');
    const caret = caretIn(element.input);

    enlarged = { state, path, element, head, parts: [...element.children].filter((child) => child !== head), button: slot('expand', head) };
    ui.expandTitle.textContent = field.label;
    ui.expandPlace.textContent = stripPlace(state, path);
    ui.expandBody.replaceChildren(...enlarged.parts);
    element.append(ui.expand);
    ui.expand.showModal();
    element.input.focus();
    caret();
}

/* Closing the window is leaving the field: it saves at once and says what it refuses, as leaving it in the panel does. */
function shrinkAndLeave() {
    const field = enlarged;

    shrink();

    if (field !== null) {
        leave(field.state, field.path);
    }
}

/* Puts the field in the large window back in the panel, with the caret where it stood, and the window in its place. */
function shrink() {
    if (enlarged === null) {
        return;
    }

    const { element, head, parts, button } = enlarged;
    const caret = caretIn(element.input);

    enlarged = null;
    // Closed before it moves: a dialog that leaves the document open comes back as an open dialog in the flow.
    ui.expand.close();
    head.after(...parts);
    expandHome?.after(ui.expand);
    caret();
    button.focus();
}

/* Where the caret or the selection stands in a text control, as a step that puts it there again after a move. */
function caretIn(input) {
    if (input.tagName === 'TEXTAREA') {
        const { selectionStart, selectionEnd, selectionDirection } = input;

        return () => input.setSelectionRange(selectionStart, selectionEnd, selectionDirection);
    }

    const selection = document.getSelection();
    const range = selection?.rangeCount > 0 ? selection.getRangeAt(0) : null;

    if (! range || ! input.contains(range.startContainer) || ! input.contains(range.endContainer)) {
        return () => {};
    }

    const start = [stepsTo(input, range.startContainer), range.startOffset];
    const end = [stepsTo(input, range.endContainer), range.endOffset];

    return () => {
        const again = document.createRange();

        again.setStart(nodeAlong(input, start[0]), start[1]);
        again.setEnd(nodeAlong(input, end[0]), end[1]);
        selection.removeAllRanges();
        selection.addRange(again);
    };
}

/* The positions of the children that lead from root down to node. */
function stepsTo(root, node) {
    const steps = [];

    for (let at = node; at !== root; at = at.parentNode) {
        steps.unshift([...at.parentNode.childNodes].indexOf(at));
    }

    return steps;
}

function nodeAlong(root, steps) {
    return steps.reduce((node, step) => node.childNodes[step], root);
}

/* ---------------------------------------------------------------------------------------------------------------
 * Lists: rows with a grip, a title and "Bewerken". The grip drags with a pointer and moves with the arrow keys.
 * ------------------------------------------------------------------------------------------------------------ */

function summary(field, value) {
    switch (field.type) {
        case 'text':
            return field.emphasis === true ? withoutEmphasis(value ?? '') : (value ?? '');
        case 'long_text':
            return value ?? '';
        case 'rich_text': {
            // A table is no running text, as the summary of the server says.
            const body = new DOMParser().parseFromString(value ?? '', 'text/html').body;

            for (const table of field.tables === true ? body.querySelectorAll('table') : []) {
                table.remove();
            }

            return body.textContent.trim();
        }
        case 'button':
            return value?.text ?? '';
        case 'heading':
            return field.emphasis === true ? withoutEmphasis(value?.text ?? '') : (value?.text ?? '');
        case 'choice':
            return field.options.find((option) => option.value === value)?.label ?? '';
        case 'link':
            return linkText(value);
        case 'number':
            return withUnits(field, typeof value === 'number' ? String(value) : (typeof value === 'string' ? value.trim() : ''));
        case 'money':
            return withUnits(field, Number.isInteger(value?.cents) ? writtenAmount(field, value.cents) : (typeof value === 'string' ? value.trim() : ''));
        default:
            return '';
    }
}

function itemTitle(field, item, index) {
    const shown = shownKeys(field.fields, item);
    const parts = field.fields.filter((sub) => shown.has(sub.key)).map((sub) => summary(sub, item[sub.key])).filter((part) => part !== '');

    return {
        title: parts[0] ?? format(texts.item, { item: field.item_label, n: index + 1 }),
        sub: parts.slice(1).join(' · '),
    };
}

function newItem(field) {
    return Object.fromEntries([['id', null], ...field.fields.map((sub) => [sub.key, clone(sub.default)])]);
}

/* How many photos a list takes from one of its items on: that item and the places left; null without a limit. */
function roomIn(field, items) {
    return field.max === null ? null : 1 + Math.max(0, field.max - items.length);
}

/*
 * What the picker knows of the list of an image in one of its items, so it chooses several photos:
 * {room, max, count, list, items, item}, with the name of the strip, the label of the list and the name of the item
 * ("Fotogalerij", "Foto's", "Foto 2"). A room of 1 is a full list: the picker then chooses one photo. Null outside a
 * list.
 */
function manyFor(state, key, owner) {
    const field = key === null ? null : state.fields.find((candidate) => candidate.key === key);
    const items = field ? state.values[key] : null;

    if (! field || ! Array.isArray(items)) {
        return null;
    }

    return {
        room: roomIn(field, items),
        max: field.max,
        count: items.length,
        list: state.label,
        items: field.label,
        item: format(texts.item, { item: field.item_label, n: items.indexOf(owner) + 1 }),
    };
}

/*
 * A new item for every photo, right after the item that holds the field, with the other fields at their default, as
 * many as the list still takes. The items below move a place, so the errors of the list go (the next save gives them
 * again), and the new items count as finished: a refusal shows on their rows.
 */
function addItems(state, key, item, fieldKey, files) {
    const field = state.fields.find((candidate) => candidate.key === key);
    const list = state.values[key];
    const at = list.indexOf(item);
    const room = roomIn(field, list);
    const fitting = room === null ? files : files.slice(0, room - 1);

    if (at < 0 || fitting.length === 0) {
        return [];
    }

    const items = fitting.map((file) => ({ ...newItem(field), [fieldKey]: file.id }));

    list.splice(at + 1, 0, ...items);
    forgetErrorsOf(state, key);
    state.touched.add(key);
    for (let place = at + 1; place <= at + items.length; place++) {
        state.touched.add('item:' + key + '.' + place);
    }
    liveInput(state, key, field, null);

    return items;
}

/*
 * Says on the line at the foot of the panel what the picker added (design 13.4n): "2 foto's toegevoegd na Foto 2.",
 * the item in the words of the list (its label, the label of an item), with "Ongedaan maken"; marks the items new.
 */
function tellPicked(state, key, item, items, left = 0) {
    const field = state.fields.find((candidate) => candidate.key === key);
    const after = format(texts.item, { item: field.item_label, n: state.values[key].indexOf(item) + 1 });
    const lower = (text) => String(text ?? '').toLocaleLowerCase();
    const parts = [];

    if (items.length > 0) {
        parts.push(items.length === 1
            ? format(texts.picked_one, { item: lower(field.item_label), after })
            : format(texts.picked_many, { count: items.length, items: lower(field.label), after }));
    }

    if (left > 0) {
        parts.push(format(left === 1 ? texts.picked_over_one : texts.picked_over_many, { count: left, list: state.label }));
    }

    items.forEach((added) => fresh.add(added));
    picked = { state, text: parts.join(' ') };
    showUploads();
}

function items(state, element, field, owner, path) {
    const rows = slot('rows', element);
    const add = slot('add', element);
    const count = slot('count', element);
    const key = field.key;

    if (! Array.isArray(owner[key])) {
        owner[key] = [];
    }

    const list = owner[key];

    const draw = (focus = null) => {
        // A redraw after a save keeps the focus where it was, e.g. on a grip the editor moves with the keyboard.
        const focused = rows.contains(document.activeElement) ? document.activeElement : null;
        const keep = focused ? { index: [...rows.children].indexOf(focused.closest('li')), slot: focused.dataset.slot } : null;

        rows.replaceChildren(...list.map((item, index) => row(state, field, list, index, draw)));

        const limits = field.max !== null
            ? format(texts.count_max, { n: list.length, max: field.max })
            : (field.min !== null ? format(texts.count_min, { n: list.length, min: field.min }) : '');

        count.textContent = limits;
        add.textContent = '+ ' + format(texts.add, { item: field.item_label });
        add.disabled = field.max !== null && list.length >= field.max;

        if (focus !== null) {
            rows.children[focus]?.querySelector('[data-slot="grip"]')?.focus();
        } else if (keep) {
            rows.children[keep.index]?.querySelector('[data-slot="' + keep.slot + '"]')?.focus();
        }
    };

    element.refreshRows = () => draw();

    add.addEventListener('click', () => {
        list.push(newItem(field));
        state.touched.add(path);
        liveInput(state, path, field, null);
        changed(state);
        announce(format(texts.added, { item: field.item_label }));
        openItem(state, key, list.length - 1);
    });

    draw();
}

function row(state, field, list, index, draw) {
    const element = template('data-part="row"');
    const grip = slot('grip', element);
    const edit = slot('edit', element);
    const { title, sub } = itemTitle(field, list[index], index);
    const prefix = field.key + '.' + index;
    const failing = Object.keys(state.errors).some((path) => (path === prefix || path.startsWith(prefix + '.')) && errorShown(state, path));

    slot('title', element).textContent = title;
    slot('fresh', element).hidden = ! fresh.has(list[index]);
    element.classList.toggle('nieuw', fresh.has(list[index]));
    slot('sub', element).textContent = sub;
    slot('sub', element).hidden = sub === '';
    slot('error', element).hidden = ! failing;
    element.classList.toggle('fout', failing);
    grip.setAttribute('aria-label', format(texts.move, { item: title }));
    edit.setAttribute('aria-label', edit.textContent.trim() + ': ' + title);

    const move = (to) => {
        if (to < 0 || to >= list.length || to === index) {
            return;
        }

        const [item] = list.splice(index, 1);
        list.splice(to, 0, item);
        forgetErrorsOf(state, field.key);
        state.touched.add(field.key);
        liveInput(state, field.key, field, null);
        changed(state);
        draw(to);
        announce(format(texts.moved, { item: title, n: to + 1, m: list.length }));
    };

    grip.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
            event.preventDefault();
            move(index + (event.key === 'ArrowUp' ? -1 : 1));
        }
    });
    grip.addEventListener('pointerdown', (event) => drag(event, element, list.length, move));
    edit.addEventListener('click', () => openItem(state, field.key, index));

    return element;
}

/* Dragging moves the row along with the pointer; the item takes its new place when the pointer lets go. */
function drag(event, element, length, move) {
    if (event.button !== 0) {
        return;
    }

    event.preventDefault();
    const rows = [...element.parentElement.children];
    const from = rows.indexOf(element);
    const startY = event.clientY;
    let to = from;

    element.classList.add('sleept');

    const onMove = (moveEvent) => {
        const shift = moveEvent.clientY - startY;
        element.style.transform = 'translateY(' + shift + 'px)';

        const middle = element.getBoundingClientRect().top + element.offsetHeight / 2;
        to = rows.filter((other) => other !== element && other.getBoundingClientRect().top + other.offsetHeight / 2 < middle).length;
        to = Math.max(0, Math.min(length - 1, to));
    };

    const onUp = () => {
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        window.removeEventListener('pointercancel', onUp);
        element.classList.remove('sleept');
        element.style.transform = '';
        move(to);
    };

    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);
    window.addEventListener('pointercancel', onUp);
}

function refreshRows(state) {
    if (state.item) {
        return;
    }

    for (const element of ui.fields.children) {
        element.refreshRows?.();
    }
}

/* ---------------------------------------------------------------------------------------------------------------
 * One item of a list, with the breadcrumb "← Hero / Knoppen / Lid worden" above its fields.
 * ------------------------------------------------------------------------------------------------------------ */

function openItem(state, key, index) {
    state.item = { key, index };
    render();
    ui.itemFields.querySelector(':scope > :not([hidden]) :is(input:not([type="file"]), textarea, select, [contenteditable])')?.focus();
}

function renderItem(state) {
    const field = state.fields.find((candidate) => candidate.key === state.item.key);
    const list = state.values[field.key];
    const index = state.item.index;
    const item = list[index];
    const prefix = field.key + '.' + index;

    ui.stripView.hidden = true;
    ui.saveRow.hidden = true;
    ui.removeStrip.hidden = true;
    ui.itemView.hidden = false;
    ui.crumbStrip.textContent = state.label;
    ui.crumbList.textContent = field.label;
    ui.crumbItem.textContent = itemTitle(field, item, index).title;
    itemPlace(state);
    ui.itemFields.replaceChildren(...field.fields.map((sub) => control(state, sub, item, prefix + '.' + sub.key)));
}

/* The place of the open item in its list ("Item 2 van 5") and whether it can go, also after items were added. */
function itemPlace(state) {
    if (state !== current || ! state.item) {
        return;
    }

    const field = state.fields.find((candidate) => candidate.key === state.item.key);
    const list = state.values[field.key];

    ui.itemPosition.textContent = format(texts.position, { n: state.item.index + 1, m: list.length });
    ui.remove.disabled = field.min !== null && list.length <= field.min;
}

function closeItem(state) {
    const { key, index } = state.item;

    state.touched.add('item:' + key + '.' + index);
    state.item = null;
    render();

    if (state.dirty) {
        save(state);
    }

    const element = ui.fields.querySelector('[data-path="' + key + '"]');
    element?.querySelector('[data-slot="rows"]')?.children[index]?.querySelector('[data-slot="edit"]')?.focus();
}

function removeItem(state) {
    const { key, index } = state.item;
    const field = state.fields.find((candidate) => candidate.key === key);
    const list = state.values[key];
    const { title } = itemTitle(field, list[index], index);

    list.splice(index, 1);
    forgetErrorsOf(state, key);
    state.touched.add(key);
    state.item = null;
    liveInput(state, key, field, null);
    changed(state);
    render();
    announce(format(texts.removed, { item: title }));
    ui.fields.querySelector('[data-path="' + key + '"] [data-slot="add"]')?.focus();
}

/* ---------------------------------------------------------------------------------------------------------------
 * "Ongedaan maken": one step back per click, through the same endpoints as every other change.
 * ------------------------------------------------------------------------------------------------------------ */

function same(a, b) {
    return JSON.stringify(a) === JSON.stringify(b);
}

/* The server stored a change: what it held before becomes a step back, unless this was a step back itself. */
function remember(state, stored, undoing) {
    if (! undoing && ! same(state.stored, stored)) {
        state.history.push(state.stored);
    }

    state.stored = stored;
}

/* Something typed and not stored yet, or a step the server stored before. */
function undoable(state) {
    return state.dirty || state.failed !== null || state.history.length > 0;
}

async function setVisibility(state, visible, undoing = false) {
    // Another step of the strip: "Ongedaan maken" on the line would take back this one, not what the picker added.
    if (! undoing && picked?.state === state) {
        picked = null;
        showUploads();
    }

    const { status, data } = await request('PUT', stripUrl(state.id, '/visibility'), { visible })
        .catch(() => ({ status: 0, data: null }));

    if (status !== 200) {
        if (state === current) {
            ui.visible.checked = state.visible;
        }

        state.failed = status === 401 || status === 419 ? 'expired' : 'failed';
        showStatus(state);

        return false;
    }

    state.visible = data.strip.visible;
    remember(state, { values: state.stored.values, visible: state.visible }, undoing);

    if (state === current) {
        ui.visible.checked = state.visible;
    }

    // Showing or hiding stores no values: the save covers the changes up to the last save of the fields.
    shell.dispatchEvent(new CustomEvent('made-cms:visibility', { detail: { id: state.id, visible: state.visible } }));
    shell.dispatchEvent(new CustomEvent('made-cms:saved', { detail: { id: state.id, seq: state.savedSeq } }));
    showStatus(state);

    return true;
}

async function undo(state) {
    window.clearTimeout(state.timer);
    await state.saving;

    state.item = null;

    // What the editor typed since the last save never reached the server: the fields go back to what it holds.
    if (state.dirty || state.failed !== null) {
        const before = state.values;

        state.values = clone(state.stored.values);
        followChanges(state, before, state.values);
        state.dirty = false;
        state.failed = null;
        state.errors = {};
        render();
        announce(texts.undone);
        // Nothing is stored for this step, so the bar hears that what the strip was refused for is gone.
        shell.dispatchEvent(new CustomEvent('made-cms:reverted', { detail: { id: state.id } }));

        return;
    }

    const step = state.history.pop();

    if (! step) {
        return;
    }

    if (step.visible !== state.stored.visible && ! await setVisibility(state, step.visible, true)) {
        state.history.push(step);

        return;
    }

    if (! same(step.values, state.stored.values)) {
        const before = state.values;

        state.values = clone(step.values);
        followChanges(state, before, state.values);
        state.dirty = true;
        state.undoing = true;
        render();
        await save(state);

        // A step the server refused stays a step: the next click puts the fields back to what it holds.
        if (state.failed !== null) {
            state.history.push(step);

            return;
        }
    }

    if (state === current) {
        render();
    }

    announce(texts.undone);
}

/* ---------------------------------------------------------------------------------------------------------------
 * Publishing and discarding: the bar asks the panel first.
 * ------------------------------------------------------------------------------------------------------------ */

function pending() {
    return [...states.values()].filter((state) => state.dirty || state.saving);
}

/*
 * What the editor left open in the upload fields: an alt text typed for a photo that came in is stored first, as when
 * the editor leaves the field (made-cms:upload-finish). The uploads whose alt text the server refused.
 */
async function finishUploads() {
    const refused = [];

    await Promise.all([...uploads].filter((upload) => ! upload.busy && upload.element.isConnected).map(async (upload) => {
        const field = upload.element.querySelector('[data-upload]');
        const waits = [];

        field?.dispatchEvent(new CustomEvent('made-cms:upload-finish', { detail: { wait: (promise) => waits.push(promise) } }));

        if ((await Promise.all(waits)).includes(false)) {
            refused.push(upload);
        }
    }));

    return refused;
}

/*
 * Saves what is still open in every strip; true once everything the panel holds is stored. The bar can pass report():
 * it hears at once that a photo or a file is still on its way ({uploading: true, media: 'image' | 'file'}) and, when
 * something could not be stored, what failed first ({failed: {id, kind, errors, media}}): a strip that was refused
 * ('invalid', with the errors of its fields) or could not be reached ('failed', 'expired'), a photo or file that did
 * not upload ('upload') or an alt text or description the server refused ('alt'), so the bar can name that strip in
 * the words of what it was (media: 'file' for a file field).
 */
async function flush(report = null) {
    const travelling = [...uploads].filter((upload) => upload.busy);

    if (travelling.length > 0) {
        report?.({ uploading: true, media: travelling.every((upload) => upload.field.type === 'file') ? 'file' : 'image' });
    }

    await landed();

    const refusedAlt = await finishUploads();

    // A strip that could not be reached (no connection, a failing server) is tried again: its values are still the
    // editor's, and without this "try again" would send nothing. A strip the server refused waits for a change.
    for (const state of states.values()) {
        if (state.failed === 'failed' && ! state.dirty && ! state.saving) {
            state.dirty = true;
        }
    }

    for (let waiting = pending(); waiting.length > 0; waiting = pending()) {
        for (const state of waiting) {
            state.showAll = true;
        }

        await Promise.all(waiting.map((state) => save(state)));
    }

    // A photo that did not upload is lost when the editor leaves: it stays in the field with its error until the
    // editor tries again or leaves it out. One the picker superseded landed in Media only and counts for nothing.
    const lost = [...uploads].find((upload) => upload.failed && ! upload.superseded);
    const failed = [...states.values()].find((state) => state.failed);
    const stored = ! unsaved() && ! lost && refusedAlt.length === 0;

    if (! stored) {
        const reason = failed
            ? { id: failed.id, kind: failed.failed, errors: failed.errors ?? {} }
            : (lost
                ? { id: lost.state.id, kind: 'upload', errors: {}, media: lost.field.type }
                : { id: refusedAlt[0].state.id, kind: 'alt', errors: {}, media: refusedAlt[0].field.type });

        report?.({ failed: reason });
    }

    return stored;
}

/*
 * Stops saving and waits for the saves on their way. Once the draft is gone the shell reloads, so the panel forgets
 * what it held and does not warn about it; when throwing it away failed, the panel saves what is still open.
 */
async function discarding(done) {
    paused = true;
    ui.form.inert = true;

    for (const state of states.values()) {
        window.clearTimeout(state.timer);
    }

    await Promise.all([...states.values()].map((state) => state.saving).filter(Boolean));

    done.then((discarded) => {
        if (discarded) {
            states.clear();
            current = null;

            return;
        }

        paused = false;
        ui.form.inert = false;

        for (const state of states.values()) {
            if (state.dirty) {
                changed(state);
            }
        }
    });

    return true;
}

/* ---------------------------------------------------------------------------------------------------------------
 * The opbouw: a strip just added, a strip about to be removed, strips that left the page.
 * ------------------------------------------------------------------------------------------------------------ */

function emptyValue(value) {
    return value === null || value === undefined || value === '' || (Array.isArray(value) && value.length === 0);
}

/*
 * A strip the opbouw just added says where it went and which required fields are still empty: that is no error yet,
 * but publishing waits for them. The note stays until the editor chooses another strip.
 */
function showAdded(state) {
    if (! state.added) {
        ui.addedNote.hidden = true;

        return;
    }

    const shown = shownKeys(state.fields, state.values);
    const required = state.fields.filter((field) => field.required
        && shown.has(field.key)
        && emptyValue(field.type === 'heading' ? state.values[field.key]?.text : state.values[field.key]));
    const names = new Intl.ListFormat(document.documentElement.lang || 'nl', { type: 'conjunction' })
        .format(required.map((field) => field.label));
    const parts = [state.added.after ? format(texts.new_after, { strip: state.added.after }) : texts.new_top];

    if (required.length === 1) {
        parts.push(format(texts.new_required_one, { fields: names }));
    } else if (required.length > 1) {
        parts.push(format(texts.new_required_many, { count: required.length, fields: names }));
    }

    ui.addedText.textContent = parts.join(' ');
    ui.addedNote.hidden = false;
}

/* Before a strip is removed, what the editor typed in it is saved, so putting it back brings that back too. */
async function settle(id) {
    const state = states.get(id);

    if (! state) {
        return true;
    }

    window.clearTimeout(state.timer);

    if (state.dirty) {
        await save(state);
    }

    await state.saving;

    return true;
}

/* The strips of the page changed: a strip that is gone is forgotten, and when it was open the fields close. */
function forgetGone(list) {
    const ids = new Set(list.map((strip) => strip.id));

    for (const id of states.keys()) {
        if (! ids.has(id)) {
            states.delete(id);
        }
    }

    if (current && ! ids.has(current.id)) {
        close();
    }
}

/* No strip chosen: the panel shows the opbouw instead of fields. */
function close() {
    if (current) {
        current.added = null;
        save(current);
    }

    shrink();
    current = null;
    opening++;
    ui.form.hidden = true;
}

/*
 * edit.js chooses a strip, and the field the editor clicked on the site when there is one. The bar chooses a strip
 * that stopped the publication and hands its errors along; the fields show them. The opbouw chooses a strip it just
 * added, with where it went (added), or no strip at all.
 */
async function select(id, errors, field, count, added = null, heading = null) {
    // The photo that came in and the items the picker added were told about; choosing a strip moves on.
    if (arrived !== null || picked !== null) {
        arrived = null;
        picked = null;
        showUploads();
    }

    fresh = new WeakSet();

    if (id === null) {
        close();

        return;
    }

    if (current && current.id !== id) {
        current.added = null;
    }

    await open(id);

    if (current?.id !== id) {
        return;
    }

    if (added) {
        current.added = added;
        showAdded(current);
    }

    if (errors) {
        current.errors = errors;
        current.showAll = true;
        current.item = null;
        render();
    } else if (field) {
        focusField(current, field, count, heading);
    }
}

/*
 * The first control of a field, so a rich text gets its text before the buttons of its toolbar; with heading, rich text
 * gets the caret at the start of that heading of its text (the first is 0).
 */
function focusIn(element, heading = null) {
    if (! element || element.hidden) {
        return;
    }

    element.scrollIntoView({ block: 'nearest' });

    if (heading !== null && element.toHeading?.(heading)) {
        return;
    }

    (element.focusTarget?.() ?? element.querySelector('input:not([type="file"]), textarea, select, [contenteditable]') ?? element.querySelector('button'))?.focus();
}

/*
 * The editor clicked a field on the site: "kop", a field in an item ("knoppen.1.knop", with the number of items the
 * site shows) or a list ("knoppen"). A field in an item opens that item; when the site shows another number of items
 * than the panel holds, its place in the list says nothing and the list gets the focus. Koppen opens rich text at one
 * of its headings (heading).
 */
function focusField(state, path, count, heading = null) {
    const [key, index, sub] = path.split('.');
    const field = state.fields.find((candidate) => candidate.key === key);

    if (! field) {
        return;
    }

    const list = state.values[key];
    const position = Number(index);
    const inItem = sub !== undefined
        && field.type === 'items'
        && Number.isInteger(position)
        && list?.[position] !== undefined
        && (count === null || count === list.length)
        && field.fields.some((candidate) => candidate.key === sub);

    if (inItem) {
        if (state.item?.key !== key || state.item?.index !== position) {
            if (state.item) {
                closeItem(state);
            }

            openItem(state, key, position);
        }

        focusIn(ui.itemFields.querySelector('[data-path="' + key + '.' + position + '.' + sub + '"]'), heading);

        return;
    }

    if (state.item) {
        closeItem(state);
    }

    focusIn(ui.fields.querySelector('[data-path="' + key + '"]'), heading);
}

/* ---------------------------------------------------------------------------------------------------------------
 * Wiring
 * ------------------------------------------------------------------------------------------------------------ */

if (shell && ui.form) {
    shell.addEventListener('made-cms:select', (event) => select(event.detail.id, event.detail.errors ?? null, event.detail.field ?? null, event.detail.count ?? null, event.detail.added ?? null, event.detail.heading ?? null));
    shell.addEventListener('made-cms:removing', (event) => event.detail.wait(settle(event.detail.id)));
    shell.addEventListener('made-cms:strips', (event) => forgetGone(event.detail.strips ?? []));
    shell.addEventListener('made-cms:flush', (event) => event.detail.wait(flush(event.detail.report)));
    shell.addEventListener('made-cms:discarding', (event) => event.detail.wait(discarding(event.detail.done)));
    shell.addEventListener('made-cms:media-changed', (event) => {
        if (event.detail?.file) {
            mediaChanged(event.detail.file);
        }
    });
    // The editor opened another folder in the picker: the uploads of the panel go there from now on.
    shell.addEventListener('made-cms:media-folder', (event) => {
        folder = event.detail?.folder ?? null;
        uploads.forEach(follow);
    });

    ui.form.addEventListener('submit', (event) => {
        event.preventDefault();

        if (current) {
            current.showAll = true;
            save(current);
            showErrors(current);
            refreshRows(current);
        }
    });

    // While an item is open, the title in the breadcrumb follows what the editor types.
    ui.itemFields.addEventListener('input', () => {
        if (current?.item) {
            const field = current.fields.find((candidate) => candidate.key === current.item.key);
            ui.crumbItem.textContent = itemTitle(field, current.values[field.key][current.item.index], current.item.index).title;
        }
    });

    // Klaar, the cross, Escape and a click beside the window close it; a selection that ends beside it does not.
    let pressedBeside = false;
    const beside = (event) => {
        const box = ui.expand.getBoundingClientRect();

        return event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom;
    };

    ui.expandDone.addEventListener('click', () => ui.expand.close());
    ui.expandClose.addEventListener('click', () => ui.expand.close());
    ui.expand.addEventListener('close', shrinkAndLeave);
    ui.expand.addEventListener('pointerdown', (event) => {
        pressedBeside = beside(event);
    });
    ui.expand.addEventListener('click', (event) => {
        if (pressedBeside && beside(event)) {
            ui.expand.close();
        }
    });

    ui.back.addEventListener('click', () => current?.item && closeItem(current));
    ui.done.addEventListener('click', () => current?.item && closeItem(current));
    ui.remove.addEventListener('click', () => current?.item && removeItem(current));

    ui.visible.addEventListener('change', () => current && setVisibility(current, ui.visible.checked));

    // The line at the foot of the panel: its cross puts a result away, "Open dat veld" goes to a failed upload.
    ui.uploadClose.addEventListener('click', () => {
        if (shown) {
            shown.seen = true;
        } else if (arrived !== null) {
            arrived = null;
        } else {
            picked = null;
        }

        showUploads();
    });
    ui.uploadUndo.addEventListener('click', () => {
        const state = picked?.state;

        picked = null;
        showUploads();

        if (state && states.get(state.id) === state) {
            undo(state);
        }
    });
    ui.uploadOpen.addEventListener('click', () => {
        const spot = shown ? where(shown) : null;

        if (spot) {
            const count = shown.list === null ? null : shown.state.values[shown.list].length;

            shell.dispatchEvent(new CustomEvent('made-cms:choose', { detail: { id: shown.state.id, field: spot.path, count } }));
        }
    });
    ui.undo.addEventListener('click', () => current && undo(current));

    window.addEventListener('beforeunload', (event) => {
        if (unsaved()) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
}
