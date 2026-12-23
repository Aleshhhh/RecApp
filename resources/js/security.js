const MALICIOUS_PATTERNS = [
    /<\s*script\b[^>]*>[\s\S]*?<\s*\/\s*script\s*>/gi,
    /<\s*\/?\s*script\b[^>]*>/gi,
    /<\s*\/?\s*(iframe|object|embed|svg|math|style|link|meta|base|form)\b[^>]*>/gi,
    /\bon[a-z]+\s*=\s*(['"]).*?\1/gi,
    /\bon[a-z]+\s*=\s*[^\s>]+/gi,
    /\b(javascript|vbscript)\s*:/gi,
    /\bdata\s*:\s*text\/html/gi,
];

const CONTROL_CHARS_SINGLE_LINE = /[\u0000-\u001F\u007F]/g;
const CONTROL_CHARS_MULTILINE = /[\u0000-\u0008\u000B\u000C\u000E-\u001F\u007F]/g;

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

export function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

export function formatSafeMarkdown(text) {
    const escaped = escapeHtml(sanitizeText(text, { allowNewlines: true }));
    return escaped.replace(/(\*\*[^*\n]+\*\*|\*[^*\n]+\*)/g, (part) => {
        if (part.startsWith('**') && part.endsWith('**') && part.length > 4) {
            return `<strong>${part.slice(2, -2)}</strong>`;
        }
        if (part.startsWith('*') && part.endsWith('*') && part.length > 2) {
            return `<em>${part.slice(1, -1)}</em>`;
        }
        return part;
    });
}

export function isSafeDataUrl(url) {
    if (typeof url !== 'string' || url.trim() === '') {
        return false;
    }
    const trimmed = url.trim();
    if (trimmed.startsWith('/')) {
        return true;
    }
    if (/^data:image\/(png|jpeg|gif|webp);base64,[A-Za-z0-9+/=\s]+$/i.test(trimmed)) {
        return true;
    }
    if (/^data:application\/pdf;base64,[A-Za-z0-9+/=\s]+$/i.test(trimmed)) {
        return true;
    }
    return false;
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
        const val = String(el.value ?? '');
        if (hasMaliciousPayload(val)) {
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

function bindSafeInput(el) {
    if (el.dataset.safeBound === '1') {
        return;
    }
    el.dataset.safeBound = '1';

    el.addEventListener('input', () => {
        if (el.type === 'password' || el.type === 'file') {
            return;
        }
        const allowNewlines = el.tagName === 'TEXTAREA';
        const raw = String(el.value ?? '');
        const strippedControl = raw.replace(allowNewlines ? CONTROL_CHARS_MULTILINE : CONTROL_CHARS_SINGLE_LINE, '');
        if (strippedControl !== raw) {
            el.value = strippedControl;
        }
        if (hasMaliciousPayload(el.value)) {
            el.setAttribute('aria-invalid', 'true');
            el.setCustomValidity?.('Contenuto non consentito: rimuovi tag HTML o script.');
        } else {
            el.removeAttribute('aria-invalid');
            el.setCustomValidity?.('');
        }
    });
}

export function initClientSecurity() {
    document.querySelectorAll('[data-safe-input]').forEach(bindSafeInput);

    if (typeof MutationObserver !== 'undefined') {
        const observer = new MutationObserver((mutations) => {
            for (const mutation of mutations) {
                for (const node of mutation.addedNodes) {
                    if (!(node instanceof Element)) {
                        continue;
                    }
                    if (node.matches('[data-safe-input]')) {
                        bindSafeInput(node);
                    }
                    node.querySelectorAll?.('[data-safe-input]').forEach(bindSafeInput);
                }
            }
        });
        observer.observe(document.documentElement, { childList: true, subtree: true });
    }
}

window.RecAppSecurity = {
    hasMaliciousPayload,
    sanitizeText,
    escapeHtml,
    formatSafeMarkdown,
    isSafeDataUrl,
    getCsrfToken,
    validateHoneypot,
    guardForm,
    initClientSecurity,
};
