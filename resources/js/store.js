import {
    academicLabel,
    academicYear,
    ago,
    dateLabel,
    degrees,
    demoPassword,
    entries,
    materials,
    plans,
    profiles,
    relative,
    seedProgress,
    subjectOf,
    subjects,
    threads,
    uid,
    universities,
    yearLabel,
} from './demo.js';
import { isSafeDataUrl, sanitizeText } from './security.js';

const STORAGE_KEY = 'recapp.frontend.v1';
const nowIso = () => new Date().toISOString();

export const planGuideKey = (person) => `onboarding:${person}:editor-pratica`;
export const goalOrder = ['pdf', 'quiz', 'pdf', 'quiz'];

export function hasGuidedOrder(items) {
    if (!items || items[0]?.kind !== 'pdf') {
        return false;
    }
    let matched = 0;
    for (const item of items) {
        if (item.kind === goalOrder[matched]) {
            matched++;
        }
        if (matched === goalOrder.length) {
            return true;
        }
    }
    return false;
}

export const quizModels = [
    {
        title: 'Quiz intermedio',
        description: 'Verifica la comprensione dopo la prima dispensa.',
        question: {
            text: 'Quale esercizio aiuta a verificare di aver capito la prima dispensa?',
            options: [
                'Spiegare un concetto con parole proprie e fare un esempio',
                'Ripetere il titolo a memoria',
                'Passare subito alla prossima dispensa',
            ],
            correct: 0,
            explanation: 'Spiegare e applicare un concetto mette alla prova la comprensione.',
            points: 1,
        },
    },
    {
        title: 'Quiz finale',
        description: 'Ripassa i concetti delle due dispense prima di concludere il percorso.',
        question: {
            text: 'Quale attività aiuta a verificare la preparazione alla fine del percorso?',
            options: [
                'Rileggere soltanto il titolo del piano',
                'Risolvere un esercizio senza appunti e controllare i passaggi',
                'Saltare gli argomenti di cui si è meno sicuri',
            ],
            correct: 1,
            explanation: 'Risolvere un esercizio in autonomia fa emergere i passaggi da ripassare.',
            points: 1,
        },
    },
];

export const modelQuizTitles = quizModels.map((m) => m.title);

export function makeModelQuiz(slot, id) {
    const { title, description, question } = quizModels[slot];
    return {
        id,
        kind: 'quiz',
        title,
        description,
        threshold: 70,
        questions: [{ ...question, options: [...question.options] }],
    };
}

export const planGuideInstructions = [
    {
        emoji: '✍️',
        title: 'Dai un nome al percorso',
        text: 'Scrivi titolo e descrizione, oppure parti dall’esempio modificabile. Scegli la durata e vai ai materiali.',
    },
    {
        emoji: '📎',
        title: 'Inserisci due dispense',
        text: 'Seleziona un PDF dall’archivio della materia e premi Aggiungi PDF. Ripeti con un secondo file. Puoi anche caricare un tuo PDF.',
    },
    {
        emoji: '🧠',
        title: 'Aggiungi due quiz distinti',
        text: 'Inserisci un quiz intermedio e uno finale. Prova i due modelli già compilati oppure scrivili da zero. Puoi cambiare risposte, spiegazione e soglia.',
    },
    {
        emoji: '↕️',
        title: 'Sposta il quiz tra le dispense',
        text: 'Trascina un quiz tra il primo e il secondo PDF, oppure usa la freccia ↑ sulla riga del quiz. Lascia un secondo quiz dopo le dispense.',
    },
    {
        emoji: '🚀',
        title: 'Controlla e pubblica il piano',
        text: 'Verifica materia, durata e ordine dei contenuti. Premi Pubblica piano per aggiungerlo ai piani della materia in questa demo locale.',
    },
];

export const guides = {
    dashboard: {
        emoji: '👋',
        area: 'Dashboard',
        title: 'Benvenuto nel tuo spazio di studio',
        description: 'In ogni sezione, al primo accesso, completerai una piccola missione. Iniziamo scegliendo una materia.',
        action: 'Inizia dalle materie',
    },
    subjects: {
        emoji: '📚',
        area: 'Le mie materie',
        title: 'Scegli la prima materia',
        description: 'Aggiungila alle preferite per ritrovarla in evidenza nella dashboard e in Le mie materie.',
        action: 'Aggiungi e apri la materia',
    },
    subject: {
        emoji: '🧭',
        area: 'Panoramica',
        title: 'Esplora la tua materia',
        description: 'Piani, materiali e discussioni appartengono a questa materia. Scegli la scheda da cui iniziare.',
        action: 'Apri la scheda scelta',
    },
    plans: {
        emoji: '🚀',
        area: 'Piani di studio',
        title: 'Costruisci il tuo primo piano',
        description: 'Apri l’editor e prova ogni passaggio: aggiungi i materiali, crea due quiz, spostali nella sequenza e pubblica.',
        action: 'Avvia la creazione guidata',
    },
    materials: {
        emoji: '📎',
        area: 'Materiale didattico',
        title: 'Aggiungi un materiale di prova',
        description: 'Prova ad aggiungere una dispensa dimostrativa. Comparirà nell’archivio della materia e tra i tuoi materiali.',
        action: 'Aggiungi il PDF di prova',
    },
    community: {
        emoji: '💬',
        area: 'Community',
        title: 'Pubblica una discussione di prova',
        description: 'Personalizza il titolo e invia il messaggio di esempio. La discussione apparirà solo in questa community locale.',
        action: 'Pubblica la discussione di prova',
    },
    leaderboard: {
        emoji: '🏆',
        area: 'Classifiche',
        title: 'Confronta i progressi',
        description: 'Scegli un periodo da visualizzare nella classifica. Guadagni punti completando PDF e quiz.',
        action: 'Mostra la classifica',
    },
    profile: {
        emoji: '🎓',
        area: 'Profilo',
        title: 'Ritrova le tue attività',
        description: 'Apri la cronologia per vedere i punti assegnati ai tuoi progressi e contributi.',
        action: 'Apri la cronologia punti',
    },
    settings: {
        emoji: '⚙️',
        area: 'Impostazioni',
        title: 'Scegli come navigare',
        description: 'Su desktop puoi usare la barra laterale estesa oppure tenerla compatta per dare più spazio ai contenuti.',
        action: 'Applica la preferenza',
    },
    player: {
        emoji: '📖',
        area: 'Lettore del piano',
        title: 'Studia un contenuto alla volta',
        description: 'L’indice del piano si sblocca in sequenza. Completa ogni PDF e supera i quiz per proseguire.',
        action: 'Inizia il percorso',
    },
    editor: {
        emoji: '🧩',
        area: 'Editor del piano',
        title: 'Costruisci il tuo percorso',
        description: 'Parti dal titolo, aggiungi PDF e quiz, poi riordina i passaggi prima di pubblicare. Puoi anche salvare una bozza.',
        action: 'Apri il primo passaggio',
    },
    threadEditor: {
        emoji: '✍️',
        area: 'Nuova discussione',
        title: 'Controlla se la domanda esiste già',
        description: 'Mentre scrivi il titolo, RECAPP cerca discussioni simili nella stessa materia. Puoi partecipare o aprire una nuova discussione.',
        action: 'Scrivi il titolo',
    },
    thread: {
        emoji: '🤝',
        area: 'Discussione',
        title: 'Partecipa alla conversazione',
        description: 'Leggi le risposte, lascia un Mi piace a quelle utili oppure rispondi con un tuo esempio.',
        action: 'Leggi la discussione',
    },
};

export const missionKeyFor = (person, mission) =>
    mission === 'editor' ? planGuideKey(person) : `onboarding:${person}:${mission}`;

export const demoGuideId = (person, kind, subject) => `guida-${kind}-${person}-${subject}`;

export function getMission(path, params, state, me) {
    if (!me) {
        return undefined;
    }
    const [, area, id, section] = path.replace(/\/+$/, '').split('/');
    if (area === 'dashboard' || area === 'profile' || area === 'settings' || area === 'leaderboard') {
        return { mission: area };
    }
    if (area === 'materials') {
        const pinnedSubject = subjects.find((s) => !!state.preferences[`materia-preferita:${me.id}:${s.id}`]);
        const degreeSubject = subjects.find((s) => s.degrees.includes(degrees.indexOf(me.degree)));
        return { mission: 'materials', subject: pinnedSubject ?? degreeSubject ?? subjects[0] };
    }
    if (area === 'subjects') {
        if (!id) {
            return { mission: 'subjects' };
        }
        const subject = subjectOf(id);
        if (!subject) {
            return undefined;
        }
        if (!section) {
            return { mission: 'subject', subject };
        }
        if (['plans', 'materials', 'leaderboard', 'community'].includes(section)) {
            return { mission: section, subject };
        }
    }
    if (area === 'plans' && id && id !== 'create') {
        const plan = state.plans.find((p) => p.id === id && !p.draft);
        if (plan) {
            return { mission: 'player', subject: subjectOf(plan.subject), planId: plan.id };
        }
    }
    if (area === 'threads' && id) {
        const targetSubject = id === 'create'
            ? params.get('subject')
            : state.threads.find((t) => t.id === id)?.subject;
        const subject = subjectOf(targetSubject ?? '');
        if (subject) {
            return { mission: id === 'create' ? 'threadEditor' : 'thread', subject };
        }
    }
    return undefined;
}

function createInitialState() {
    return {
        people: structuredClone(profiles),
        passwords: { u0: demoPassword },
        active: 'u0',
        remember: true,
        plans: structuredClone(plans),
        materials: structuredClone(materials),
        threads: structuredClone(threads),
        progress: structuredClone(seedProgress),
        entries: structuredClone(entries),
        likes: [],
        reports: [],
        compact: false,
        preferences: {},
        notices: [
            { id: 'n1', person: 'u0', text: 'Hai superato un quiz di Analisi Matematica. +20 punti!', date: ago(0, 2) },
            { id: 'n2', person: 'u0', text: 'Ci sono nuove risposte alla tua discussione sui limiti.', date: ago(2) },
        ],
    };
}

function loadState() {
    try {
        const raw = localStorage.getItem(STORAGE_KEY);
        if (raw) {
            const data = JSON.parse(raw);
            return {
                ...data,
                active: data.remember ? data.active : sessionStorage.getItem(STORAGE_KEY),
            };
        }
    } catch {
        // Fallback to initial demo state
    }
    return createInitialState();
}

export async function readFile(file, pdf = false) {
    if (pdf && (!file.name.toLowerCase().endsWith('.pdf') || (file.type && file.type !== 'application/pdf'))) {
        throw new Error('Seleziona un file in formato PDF.');
    }
    if (file.size > 1024 * 1024) {
        throw new Error('Il file supera il limite locale di 1 MB.');
    }
    if (!pdf && !/\.(pdf|png|jpe?g|gif|webp|txt)$/i.test(file.name)) {
        throw new Error('Usa un PDF, un’immagine o un file di testo.');
    }
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onerror = () => reject(new Error('Lettura del file non riuscita.'));
        reader.onload = () => resolve(String(reader.result));
        reader.readAsDataURL(file);
    });
}

export async function prepareMaterial(file, subject, author, title, description) {
    const data = await readFile(file, true);
    const content = new TextDecoder('latin1').decode(await file.arrayBuffer());
    if (!content.startsWith('%PDF-')) {
        throw new Error('Il contenuto del file non è un PDF valido.');
    }
    return {
        id: uid(),
        subject,
        author,
        title: sanitizeText(title).trim() || sanitizeText(file.name.replace(/\.pdf$/i, '')),
        description: sanitizeText(description, { allowNewlines: true }).trim(),
        file: sanitizeText(file.name),
        date: nowIso(),
        size: file.size,
        pages: (content.match(/\/Type\s*\/Page\b/g) ?? []).length,
        data,
    };
}

export function registerRecAppStore(Alpine) {
    Alpine.store('recapp', {
        state: loadState(),
        message: '',
        toastTimer: null,
        storageError: false,
        mobileOpen: false,
        searchOpen: false,
        notesOpen: false,
        helpOpen: false,
        globalQuery: '',
        initialized: false,

        init() {
            if (this.initialized) {
                return;
            }
            this.initialized = true;

            window.addEventListener('keydown', (e) => {
                if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    if (!document.querySelector('dialog[data-onboarding][open]')) {
                        this.globalQuery = '';
                        this.searchOpen = true;
                    }
                }
            });

            this.persist();
        },

        persist() {
            try {
                localStorage.setItem(
                    STORAGE_KEY,
                    JSON.stringify({
                        ...this.state,
                        active: this.state.remember ? this.state.active : null,
                    })
                );
                if (!this.state.remember && this.state.active) {
                    sessionStorage.setItem(STORAGE_KEY, this.state.active);
                } else {
                    sessionStorage.removeItem(STORAGE_KEY);
                }
                this.storageError = false;
            } catch {
                this.storageError = true;
            }
        },

        mutate(fn) {
            this.state = fn(this.state);
            this.persist();
        },

        get me() {
            return this.state.people.find((p) => p.id === this.state.active) ?? null;
        },

        get compact() {
            return !!this.state.compact;
        },

        get subjects() {
            return subjects;
        },

        get degrees() {
            return degrees;
        },

        get universities() {
            return universities;
        },

        fullName(p) {
            return p ? `${p.first} ${p.last}` : 'Studente RECAPP';
        },

        personById(id) {
            return this.state.people.find((p) => p.id === id) ?? null;
        },

        initials(p) {
            return p ? `${p.first?.[0] || ''}${p.last?.[0] || ''}` : 'R';
        },

        avatarTone(p) {
            if (p?.id === 'u0') {
                return 'violet';
            }
            return ['blue', 'teal', 'orange', 'pink'][(p?.first?.charCodeAt(0) || 0) % 4];
        },

        toneClass(tone) {
            const map = {
                violet: 'bg-[#eeebff] text-[#4e3cc0]',
                blue: 'bg-[#e8f1ff] text-[#2459a6]',
                teal: 'bg-[#dff6ef] text-[#146b56]',
                orange: 'bg-[#fff0db] text-[#8e4c13]',
                pink: 'bg-[#fde9f3] text-[#9b3967]',
            };
            return map[tone] ?? map.violet;
        },

        subjectOf(id) {
            return subjectOf(id);
        },

        subjectName(id) {
            return subjectOf(id)?.name ?? 'Materia';
        },

        universityName(id) {
            return universities.find((u) => u.id === id)?.name ?? '';
        },

        academicLabel(n) {
            return academicLabel(n);
        },

        yearLabel(p) {
            return p ? yearLabel(p) : '';
        },

        dateLabel(d) {
            return d ? dateLabel(d) : '';
        },

        relative(d) {
            return d ? relative(d) : '';
        },

        isSafeUrl(url) {
            return isSafeDataUrl(url);
        },

        progressKey(person, planId) {
            return `${person}:${planId}`;
        },

        pinKey(person, subjectId) {
            return `materia-preferita:${person}:${subjectId}`;
        },

        isPinned(person, subjectId) {
            return !!this.state.preferences[this.pinKey(person, subjectId)];
        },

        percent(plan, progress) {
            if (!plan || !plan.items?.length) {
                return 0;
            }
            return Math.round((100 * plan.items.filter((x) => progress?.done?.includes(x.id)).length) / plan.items.length);
        },

        level(points) {
            return 1 + Math.floor((points || 0) / 250);
        },

        planCounts(plan) {
            const items = plan?.items ?? [];
            return {
                pdf: items.filter((x) => x.kind === 'pdf').length,
                quiz: items.filter((x) => x.kind === 'quiz').length,
            };
        },

        followers(plan) {
            if (!plan) {
                return 0;
            }
            return plan.followers + Object.keys(this.state.progress).filter((k) => k.endsWith(`:${plan.id}`)).length;
        },

        ranking(subject = '', days = Infinity) {
            const cutoff = Date.now() - days * 86400000;
            const records = this.state.entries.filter(
                (e) => (!subject || e.subject === subject) && new Date(e.date).getTime() >= cutoff
            );
            return this.state.people
                .map((p) => {
                    const es = records.filter((e) => e.person === p.id);
                    const completed = Object.entries(this.state.progress)
                        .filter(([k]) => k.startsWith(`${p.id}:`))
                        .flatMap(([k, pr]) => {
                            const plan = this.state.plans.find((x) => x.id === k.slice(p.id.length + 1));
                            if (!plan || (subject && subject !== plan.subject)) {
                                return [];
                            }
                            return plan.items.filter(
                                (x) =>
                                    pr.done.includes(x.id) &&
                                    (!Number.isFinite(days) ||
                                        es.some(
                                            (e) =>
                                                e.key === `${k}:${x.id}` ||
                                                (p.id === 'u0' && pr.date >= new Date(cutoff).toISOString())
                                        ))
                            );
                        });
                    const history = es.filter((e) => e.key.startsWith('history-') && e.points > 0);
                    return {
                        p,
                        points: es.reduce((sum, e) => sum + e.points, 0),
                        pdf:
                            completed.filter((i) => i.kind === 'pdf').length +
                            history.reduce((n, e) => n + Math.floor(e.points / 90), 0),
                        quiz:
                            completed.filter((i) => i.kind === 'quiz').length +
                            history.reduce((n, e) => n + Math.floor(e.points / 140), 0),
                    };
                })
                .sort((a, b) => b.points - a.points || this.fullName(a.p).localeCompare(this.fullName(b.p)));
        },

        notifyInState(s, person, text) {
            return {
                ...s,
                notices: [{ id: uid(), person, text, date: nowIso() }, ...s.notices],
            };
        },

        awardInState(s, entry) {
            if (s.entries.some((e) => e.key === entry.key)) {
                return s;
            }
            return {
                ...s,
                entries: [{ ...entry, date: nowIso() }, ...s.entries],
            };
        },

        addMaterialInState(s, m) {
            return this.notifyInState(
                this.awardInState(
                    { ...s, materials: [m, ...s.materials] },
                    {
                        key: `upload:${m.id}`,
                        person: m.author,
                        subject: m.subject,
                        text: `Materiale pubblicato: ${m.title}`,
                        kind: 'upload',
                        points: 15,
                    }
                ),
                m.author,
                `Materiale pubblicato: ${m.title} · +15 punti`
            );
        },

        completeItem(person, plan, itemId) {
            this.mutate((s) => {
                const key = this.progressKey(person, plan.id);
                const pr = s.progress[key];
                const index = plan.items.findIndex((i) => i.id === itemId);
                if (!pr || index < 0 || pr.done.includes(itemId) || !plan.items.slice(0, index).every((i) => pr.done.includes(i.id))) {
                    return s;
                }
                const item = plan.items[index];
                const points = item.kind === 'pdf' ? 10 : 20;
                const done = [...pr.done, itemId];
                const next = plan.items.find((i) => !done.includes(i.id));
                let updated = this.awardInState(
                    {
                        ...s,
                        progress: {
                            ...s.progress,
                            [key]: { done, current: next?.id, date: nowIso() },
                        },
                    },
                    {
                        key: `${key}:${itemId}`,
                        person,
                        subject: plan.subject,
                        points,
                        kind: item.kind,
                        text: item.kind === 'pdf' ? 'PDF completato' : 'Quiz superato',
                    }
                );
                updated = this.notifyInState(
                    updated,
                    person,
                    `${item.kind === 'pdf' ? 'PDF completato' : 'Quiz superato'} · ${plan.title} · +${points} punti${next ? '. Contenuto successivo sbloccato!' : ''}`
                );
                if (done.length === plan.items.length) {
                    updated = this.notifyInState(
                        this.awardInState(updated, {
                            key: `${key}:complete`,
                            person,
                            subject: plan.subject,
                            points: 100,
                            kind: 'plan',
                            text: `Piano completato: ${plan.title}`,
                        }),
                        person,
                        `Piano completato: ${plan.title} · +100 punti`
                    );
                }
                return updated;
            });
        },

        toast(message) {
            this.message = message;
            if (this.toastTimer) {
                clearTimeout(this.toastTimer);
            }
            this.toastTimer = setTimeout(() => {
                this.message = '';
            }, 4200);
        },

        toggleCompact() {
            this.mutate((s) => ({ ...s, compact: !s.compact }));
        },

        setCompact(val) {
            this.mutate((s) => ({ ...s, compact: !!val }));
        },

        setRemember(val) {
            this.mutate((s) => ({ ...s, remember: !!val }));
            this.toast('Preferenza di accesso salvata.');
        },

        togglePin(subjectId) {
            const me = this.me;
            if (!me) {
                return;
            }
            const key = this.pinKey(me.id, subjectId);
            const pinned = !!this.state.preferences[key];
            this.mutate((s) => ({
                ...s,
                preferences: { ...s.preferences, [key]: !pinned },
            }));
            this.toast(pinned ? 'Materia rimossa dalle preferite.' : 'Materia aggiunta alle preferite.');
        },

        get userNotices() {
            const me = this.me;
            return me ? this.state.notices.filter((n) => n.person === me.id) : [];
        },

        get unreadNoticesCount() {
            return this.userNotices.filter((n) => !n.read).length;
        },

        markNoticeRead(id) {
            this.mutate((s) => ({
                ...s,
                notices: s.notices.map((n) => (n.id === id ? { ...n, read: true } : n)),
            }));
        },

        markAllNoticesRead() {
            const me = this.me;
            if (!me) {
                return;
            }
            this.mutate((s) => ({
                ...s,
                notices: s.notices.map((n) => (n.person === me.id ? { ...n, read: true } : n)),
            }));
        },

        get globalSearchResults() {
            const q = this.globalQuery.trim().toLowerCase();
            if (!q) {
                return [];
            }
            const me = this.me;
            return [
                ...subjects.map((x) => ({ title: x.name, to: `/subjects/${x.id}`, type: 'Materia' })),
                ...(me
                    ? this.state.materials
                        .filter((x) => x.author === me.id)
                        .map((x) => ({ title: x.title, to: `/materials?document=${encodeURIComponent(x.id)}`, type: 'Il mio PDF' }))
                    : []),
            ]
                .filter((x) => x.title.toLowerCase().includes(q))
                .slice(0, 9);
        },

        login(id, remember = true) {
            this.mutate((s) => ({ ...s, active: id, remember }));
            this.toast('Accesso dimostrativo effettuato.');
        },

        logout() {
            this.mutate((s) => ({ ...s, active: null }));
            window.location.href = '/login';
        },

        resetOnboardingMissions() {
            const me = this.me;
            if (!me) {
                return;
            }
            this.mutate((s) => ({
                ...s,
                preferences: Object.fromEntries(
                    Object.entries(s.preferences).filter(([key]) => !key.startsWith(`onboarding:${me.id}:`))
                ),
            }));
            this.helpOpen = false;
            window.location.href = '/dashboard';
        },

        readFile,
        prepareMaterial,
    });
}

window.RecAppHelpers = {
    planGuideKey,
    goalOrder,
    hasGuidedOrder,
    quizModels,
    modelQuizTitles,
    makeModelQuiz,
    planGuideInstructions,
    guides,
    missionKeyFor,
    demoGuideId,
    getMission,
    readFile,
    prepareMaterial,
    uid,
    academicYear,
    academicLabel,
    yearLabel,
};
