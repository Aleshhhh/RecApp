// What is typed in a form stays in this tab until the server says it arrived: a session that ended, an error page
// or a lost connection must not throw away an hour of work (ADR-019). Signing out forgets everything.
const PREFIX = 'recapp.draft.';

// Questions, replies, uploads, plans, reviews, quizzes. A form with "_method" edits what the server already has.
const FORMS = 'form[method="post" i]:has(textarea, [type="radio"]):not(:has([name="_method"]))';

const NOT_KEPT = ['hidden', 'file', 'password', 'submit', 'button'];
const fieldsOf = (form) => [...form.elements].filter((field) => field.name && field.name !== 'website_url' && !NOT_KEPT.includes(field.type));
const isTick = (field) => field.type === 'checkbox' || field.type === 'radio';

const keys = () => Object.keys(sessionStorage).filter((key) => key.startsWith(PREFIX));
const forget = (key) => sessionStorage.removeItem(key);

function keep(form, key) {
    const fields = fieldsOf(form);
    const draft = { fields: fields.filter((field) => !isTick(field) || field.checked).map((field) => [field.name, field.value]) };
    // The plan editor makes its fields with a script: here it adds what it needs to make them again.
    form.dispatchEvent(new CustomEvent('recapp-draft-keep', { detail: draft }));

    const isTouched = fields.some((field) => (isTick(field) ? field.checked !== field.defaultChecked : 'defaultValue' in field && field.value !== field.defaultValue));
    if (isTouched || draft.state !== undefined) {
        sessionStorage.setItem(key, JSON.stringify(draft));
    } else {
        forget(key);
    }
}

function giveBack(form, key) {
    const draft = JSON.parse(sessionStorage.getItem(key));
    if (draft === null) {
        return;
    }

    for (const field of fieldsOf(form)) {
        const property = isTick(field) ? 'checked' : 'value';
        const before = field[property];
        const at = draft.fields.findIndex(([name, value]) => name === field.name && (!isTick(field) || value === field.value));
        if (isTick(field)) {
            field.checked = at >= 0;
        } else if (at >= 0) {
            field.value = draft.fields.splice(at, 1)[0][1]; // Fields with the same name take one value each, in order.
        }
        if (field[property] !== before) {
            field.dispatchEvent(new Event('input', { bubbles: true }));
            field.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }
    form.dispatchEvent(new CustomEvent('recapp-draft-back', { detail: draft }));

    const note = document.querySelector('[data-draft-note]').content.cloneNode(true);
    note.querySelector('[data-draft-file]').hidden = form.querySelector('[type="file"]') === null;
    note.querySelector('button').addEventListener('click', () => {
        forget(key);
        form.dataset.sending = ''; // The browser must not ask whether to leave: this click is the answer.
        window.location.reload();
    });
    form.prepend(note);
}

export function initDrafts() {
    const { user, taken } = document.getElementById('main-content').dataset;
    const mine = `${PREFIX}${user}.`;
    const waiting = document.querySelector('[data-draft-waiting]');

    if (user !== undefined) {
        keys().filter((key) => !key.startsWith(mine) || key === mine + taken).forEach(forget);
    }
    if (waiting !== null) {
        waiting.hidden = keys().length === 0;
    }
    if (user === undefined) {
        return;
    }

    document.querySelectorAll(FORMS).forEach((form) => giveBack(form, mine + form.action));

    document.addEventListener('input', ({ target }) => {
        const form = target.closest?.(FORMS);
        if (form) {
            keep(form, mine + form.action);
        }
    });
    document.addEventListener('submit', ({ target }) => {
        if (target.action.endsWith('/logout')) {
            keys().forEach(forget);
        }
    });
}
