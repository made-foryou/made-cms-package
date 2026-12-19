/*
 * Made CMS: adding a passkey in its window of Je account (design 9.2 to 9.9).
 *
 * The button hands the browser the options the server made (PublicKeyCredential.parseCreationOptionsFromJSON) and
 * sends back what the browser made (toJSON). While the device asks for a finger, a face or a pin, the view shows the
 * template waiting; a closed window of the device, a refusal or a limit shows the template it names, with Opnieuw
 * proberen where trying again can help. The server answers with an address to follow (the window of the name, or
 * confirming it is you again) or the name of a failure: the script holds no text and decides nothing the browser
 * does not tell it. A browser without these functions gets the template that it cannot make a passkey.
 */

const dialog = document.querySelector('dialog[data-passkey]');

if (dialog !== null) {
    const config = JSON.parse(dialog.dataset.passkey ?? '{}');
    const view = dialog.querySelector('[data-passkey-view]');

    // The browsers that read the options from JSON also write the passkey as JSON (toJSON).
    const canMake = () => typeof window.PublicKeyCredential?.parseCreationOptionsFromJSON === 'function';

    const template = (name) => dialog.querySelector(`template[data-passkey-template="${CSS.escape(name)}"]`);

    // A template in place of the view, with the focus where it says (data-focus) and a message of the server in its slot.
    const show = (name, message = '') => {
        view.replaceChildren((template(name) ?? template('invalid')).content.cloneNode(true));

        const slot = view.querySelector('[data-passkey-message]');

        if (slot !== null) {
            slot.textContent = message;
        }

        view.querySelector('[data-focus]')?.focus();
    };

    const post = async (url, body) => {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': dialog.querySelector('input[name="_token"]')?.value ?? '',
            },
            body: JSON.stringify(body),
        });

        return { ok: response.ok, status: response.status, data: await response.json().catch(() => ({})) };
    };

    // An answer that is no success: an address to follow, the wait of a limit, or the template of a failure.
    const refused = ({ status, data }) => {
        if (typeof data.redirect === 'string') {
            window.location.assign(data.redirect);
        } else if (status === 429) {
            show('throttled', typeof data.message === 'string' ? data.message : '');
        } else {
            show(typeof data.failure === 'string' ? data.failure : 'invalid');
        }
    };

    const add = async () => {
        if (! canMake()) {
            show('unsupported');

            return;
        }

        show('waiting');

        try {
            const options = await post(config.options, {});

            if (! options.ok) {
                refused(options);

                return;
            }

            let credential;

            try {
                credential = await navigator.credentials.create({ publicKey: PublicKeyCredential.parseCreationOptionsFromJSON(options.data.options) });
            } catch (error) {
                // The device holds a passkey of this account already (excludeCredentials), or its window closed.
                show(error?.name === 'InvalidStateError' ? 'exists' : 'cancelled');

                return;
            }

            if (credential === null) {
                show('cancelled');

                return;
            }

            const added = await post(config.add, { credential: JSON.stringify(credential.toJSON()) });

            added.ok && typeof added.data.redirect === 'string' ? window.location.assign(added.data.redirect) : refused(added);
        } catch {
            show('invalid');
        }
    };

    dialog.addEventListener('click', (event) => {
        if (event.target.closest('[data-passkey-add]') !== null) {
            event.preventDefault();
            add();
        }
    });
}
