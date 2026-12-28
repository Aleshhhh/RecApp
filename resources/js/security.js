// Only real markup is refused: "onda = A sin(wt)", "JavaScript: closure?" and "List<Object>" are legitimate text.
const MALICIOUS_PATTERNS = [
    /<\s*script\b[^>]*>[\s\S]*?<\s*\/\s*script\s*>/gi,
    /<\s*\/?\s*script\b[^>]*>/gi,
    /<\s*\/?\s*(iframe|object|embed|svg|math|style|link|meta|base|form)(?=[\s/>])[^>]*>/g,
    /<[a-z][^<>]*[\s/]on[a-z]+\s*=/gi,
    /\b(javascript|vbscript)\s*:(?=\S)/gi,
    /\bdata\s*:\s*text\/html/gi,
];

const CONTROL_CHARS_SINGLE_LINE = /[\u0000-\u001F\u007F]/g;
const CONTROL_CHARS_MULTILINE = /[\u0000-\u0008\u000B\u000C\u000E-\u001F\u007F]/g;

// Pages where the server keeps the text as it was typed, code included (SanitizeHtmlInput::VERBATIM_ROUTES).
const isRefused = (el) => !el.closest('[data-verbatim]') && hasMaliciousPayload(el.value);

export function hasMaliciousPayload(value) {
    if (typeof value !== 'string' || value.length === 0) {
        return false;
    }
    return MALICIOUS_PATTERNS.some((pattern) => {
        pattern.lastIndex = 0;
        return pattern.test(value);
    });
}

export function sanitizeText(value, { allowNewlines = false } = {}) {
    if (typeof value !== 'string') {
        return '';
    }
    let clean = value.replace(allowNewlines ? CONTROL_CHARS_MULTILINE : CONTROL_CHARS_SINGLE_LINE, '');
    for (const pattern of MALICIOUS_PATTERNS) {
        pattern.lastIndex = 0;
        clean = clean.replace(pattern, '');
    }
    return clean;
}

export function getCsrfToken(form) {
    const input = form?.querySelector('input[name="_token"]');
    if (input && input.value) {
        return input.value;
    }
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

export function validateHoneypot(form) {
    const hp = form?.querySelector('input[name="website_url"]');
    if (hp && String(hp.value ?? '').trim() !== '') {
        return {
            ok: false,
            message: 'Richiesta rifiutata dal controllo anti-spam.',
        };
    }
    return { ok: true, message: '' };
}

export function guardForm(form) {
    if (!form) {
        return { ok: false, message: 'Modulo non valido.' };
    }

    const token = getCsrfToken(form);
    if (!token) {
        return { ok: false, message: 'Token di sicurezza CSRF mancante. Ricarica la pagina.' };
    }

    const hp = validateHoneypot(form);
    if (!hp.ok) {
        return hp;
    }

    const fields = form.querySelectorAll('[data-safe-input]');
    for (const el of fields) {
        if (el.disabled || el.type === 'file' || el.type === 'password') {
            continue;
        }
        if (isRefused(el)) {
            el.setAttribute('aria-invalid', 'true');
            el.setCustomValidity?.('Contenuto non consentito rilevato (possibile codice malevolo).');
            el.focus?.();
            return {
                ok: false,
                message: 'Input bloccato: rilevate sequenze potenzialmente malevole (script o HTML non sicuro).',
            };
        }
        el.removeAttribute('aria-invalid');
        el.setCustomValidity?.('');
    }

    return { ok: true, message: '' };
}

function handleSafeInput(el) {
    if (el.type === 'password' || el.type === 'file') {
        return;
    }
    const allowNewlines = el.tagName === 'TEXTAREA';
    const raw = String(el.value ?? '');
    const strippedControl = raw.replace(allowNewlines ? CONTROL_CHARS_MULTILINE : CONTROL_CHARS_SINGLE_LINE, '');
    if (strippedControl !== raw) {
        el.value = strippedControl;
    }
    if (isRefused(el)) {
        el.setAttribute('aria-invalid', 'true');
        el.setCustomValidity?.('Contenuto non consentito: rimuovi tag HTML o script.');
    } else {
        el.removeAttribute('aria-invalid');
        el.setCustomValidity?.('');
    }
}

// Until the answer arrives a second click is ignored: it would publish everything twice.
// Released after a while because a slow upload can be stopped, and when Back shows the page again.
function waitForAnswer(form, button) {
    const release = () => {
        delete form.dataset.sending;
        button?.removeAttribute('aria-busy');
    };

    form.dataset.sending = '';
    button?.setAttribute('aria-busy', 'true');
    setTimeout(release, 10_000);
    window.addEventListener('pageshow', release, { once: true });
}

let typedForm = null;

/** Something was written or answered and not sent: the browser asks before leaving. */
function askBeforeLeaving(event) {
    if (typedForm.checkVisibility() && !('sending' in typedForm.dataset)) {
        event.preventDefault();
    }
}

let clientSecurityInitialized = false;

export function initClientSecurity() {
    if (clientSecurityInitialized) {
        return;
    }
    clientSecurityInitialized = true;

    // A page the browser had put aside shows forms already sent. Our pages are "no-store", so most browsers never
    // do it: going back asks the server for a new page, and loading that one again would only be slower.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted && document.querySelector('form[method="post" i]')) {
            window.location.reload();
        }
    });

    document.addEventListener('input', (event) => {
        const target = event.target;
        if (target instanceof HTMLElement && target.matches('[data-safe-input]')) {
            handleSafeInput(target);
        }

        const form = target.closest?.('form:has(textarea, [type="radio"])');
        if (form) {
            typedForm = form;
            window.addEventListener('beforeunload', askBeforeLeaving);
        }
    });

    // Say it at once, not after sending a file the server is going to refuse.
    document.addEventListener('change', (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement) || !input.dataset.maxMb) {
            return;
        }
        const tooBig = Array.from(input.files ?? []).some((file) => file.size > Number(input.dataset.maxMb) * 1024 * 1024);
        input.setCustomValidity(tooBig ? `Il file supera il limite di ${input.dataset.maxMb} MB: scegline uno più piccolo.` : '');
        input.reportValidity();
    });

    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) {
            return;
        }
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const confirmMessage = form.dataset.confirm;
        if (confirmMessage && !window.confirm(confirmMessage)) {
            e.preventDefault();
            return;
        }

        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'POST') {
            const check = guardForm(form);
            if (!check.ok || 'sending' in form.dataset) {
                e.preventDefault();
                form.reportValidity?.();
                return;
            }
            waitForAnswer(form, e.submitter);
        }
    });
}

window.RecAppSecurity = {
    hasMaliciousPayload,
    sanitizeText,
    getCsrfToken,
    validateHoneypot,
    guardForm,
    initClientSecurity,
};
