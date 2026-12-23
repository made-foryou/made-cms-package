/*
 * Made CMS: a form on the site (<x-made-cms::form>). It only counts along under a long text with a limit
 * (data-made-cms-counter, with the id of its text in data-for): "12 van 500 tekens" in place of "Hoogstens 500 tekens.",
 * in the text of the server (data-text, with :count). The form itself needs no script.
 *
 * It listens on the document, so a form that comes into the page later counts too.
 */
(() => {
    const show = (counter) => {
        const text = document.getElementById(counter.dataset.for);

        if (text !== null) {
            // In whole characters, as the server counts: an emoji is one.
            counter.textContent = counter.dataset.text.replace(':count', String([...text.value].length));
        }
    };

    document.addEventListener('input', (event) => {
        const id = event.target instanceof HTMLTextAreaElement ? event.target.id : '';

        if (id !== '') {
            document.querySelectorAll(`[data-made-cms-counter][data-for="${CSS.escape(id)}"]`).forEach(show);
        }
    });

    document.querySelectorAll('[data-made-cms-counter]').forEach(show);
})();
