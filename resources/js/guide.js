const GUIDE_STORAGE_PREFIX = 'recapp.ui.guide.v1.user.';
const PLAN_GUIDE_STORAGE_PREFIX = 'recapp.ui.planGuide.v1.user.';

export const SITE_GUIDES = {
    dashboard: {
        emoji: '👋',
        area: 'Dashboard',
        title: 'Benvenuto nel tuo spazio di studio',
        description: 'Qui trovi a colpo d’occhio i tuoi corsi, i piani di studio attivi, le scadenze di Spaced Retrieval e le missioni giornaliere.',
        action: 'Esplora le materie',
        steps: ['Materie', 'Piani attivi', 'Ripassi'],
    },
    subjects: {
        emoji: '📚',
        area: 'Le mie materie',
        title: 'Gestisci i tuoi insegnamenti',
        description: 'I corsi obbligatori del tuo Corso di Laurea sono già attivi. Qui puoi aprire la scheda di ogni materia o iscriverti agli esami a scelta.',
        action: 'Inizia dai corsi',
        steps: ['Corsi CdL', 'Esami a scelta', 'Scheda corso'],
    },
    subject: {
        emoji: '🧭',
        area: 'Panoramica materia',
        title: 'Esplora la tua materia',
        description: 'Piani di studio, materiale didattico, discussioni e classifica appartengono a questo insegnamento. Scegli la scheda da cui partire.',
        action: 'Apri la scheda scelta',
        steps: ['Piani', 'Materiali', 'Community'],
    },
    'subject-plans': {
        emoji: '🚀',
        area: 'Piani di studio',
        title: 'Segui o crea un percorso',
        description: 'Importa un piano pubblico condiviso dai colleghi oppure apri l’editor per costruire il tuo percorso sequenziale con PDF, quiz e ripasso distribuito.',
        action: 'Crea un piano di studio',
        steps: ['Dispense', 'Quiz', 'Spaced Retrieval'],
    },
    materials: {
        emoji: '📎',
        area: 'Materiale didattico',
        title: 'Carica, filtra e valuta i materiali',
        description: 'Cerca dispense, appunti, slide ed esercizi per corso, tipologia o anno accademico, scarica i file verificati e lascia una valutazione utile ai colleghi.',
        action: 'Esplora i materiali',
        steps: ['Upload sicuro', 'Filtri', 'Recensioni'],
    },
    community: {
        emoji: '💬',
        area: 'Community Q&A',
        title: 'Chiedi aiuto e aiuta i colleghi',
        description: 'Consulta i quesiti irrisolti dei tuoi corsi, rispondi con spiegazioni o allegati e segna la soluzione corretta per aiutare gli altri studenti.',
        action: 'Esplora la Community',
        steps: ['Domande', 'Risposte', 'Soluzione'],
    },
    'thread-create': {
        emoji: '✍️',
        area: 'Nuova discussione',
        title: 'Formula una domanda chiara',
        description: 'Scegli l’insegnamento, inserisci un titolo preciso e aggiungi eventuale contesto o un allegato per ricevere risposte rapide e mirate.',
        action: 'Inizia a scrivere',
        steps: ['Insegnamento', 'Domanda', 'Pubblica'],
    },
    thread: {
        emoji: '🤝',
        area: 'Discussione',
        title: 'Partecipa alla conversazione',
        description: 'Leggi gli interventi, aggiungi una risposta con eventuali allegati e, se sei l’autore del quesito, chiudi la discussione fissando la soluzione migliore.',
        action: 'Leggi la discussione',
        steps: ['Leggi', 'Rispondi', 'Soluzione'],
    },
    'plan-editor': {
        emoji: '🧩',
        area: 'Editor del piano',
        title: 'Costruisci il tuo percorso',
        description: 'Scegli l’insegnamento, seleziona i materiali nell’ordine di studio, aggiungi quiz manuali o assistiti da AI e attiva lo Spaced Retrieval.',
        action: 'Inizia a creare il piano',
        steps: ['Corso e titolo', 'Materiali', 'Quiz e AI'],
    },
    'plan-player': {
        emoji: '📖',
        area: 'Lettore del piano',
        title: 'Studia un passaggio alla volta',
        description: 'L’indice del piano si sblocca in sequenza lato server: completa ogni documento nel viewer PDF e supera gli eventuali quiz per proseguire.',
        action: 'Inizia il percorso',
        steps: ['PDF', 'Quiz', 'Progresso'],
    },
    leaderboard: {
        emoji: '🏆',
        area: 'Classifiche',
        title: 'Confronta i progressi',
        description: 'Guadagni punti e mantieni la streak completando documenti, superando quiz e contribuendo alla Community. Consulta la classifica generale o per piano.',
        action: 'Mostra la classifica',
        steps: ['Punti', 'Streak', 'Classifica'],
    },
    badges: {
        emoji: '🏅',
        area: 'Badge e traguardi',
        title: 'Colleziona traguardi di studio',
        description: 'Ogni attività verificata dal server contribuisce allo sblocco dei badge di costanza, studio attivo e partecipazione nella Community.',
        action: 'Scopri i badge',
        steps: ['Costanza', 'Studio attivo', 'Community'],
    },
    profile: {
        emoji: '🎓',
        area: 'Profilo studente',
        title: 'Ritrova i tuoi dati e progressi',
        description: 'Aggiorna Corso di Laurea e anno di studio, monitora punti e streak raggiunti oppure gestisci l’eliminazione dell’account nel rispetto del GDPR.',
        action: 'Esplora il profilo',
        steps: ['Dati CdL', 'Progressi', 'Privacy'],
    },
    settings: {
        emoji: '⚙️',
        area: 'Impostazioni',
        title: 'Personalizza l’area di studio',
        description: 'Scegli come visualizzare la barra laterale su desktop e se studiare con il tema chiaro o con il tema scuro anti-affaticamento.',
        action: 'Applica le preferenze',
        steps: ['Barra laterale', 'Tema studio', 'Salva'],
    },
    admin: {
        emoji: '🛡️',
        area: 'Pannello Admin',
        title: 'Configurazione e monitoraggio',
        description: 'Gestisci i parametri di sistema con cache Redis, l’archiviazione storica dei corsi e il registro degli eventi di piattaforma.',
        action: 'Apri il pannello',
        steps: ['Parametri', 'Corsi', 'Audit log'],
    },
};

export function guideKeysForRole(isAdmin) {
    return Object.keys(SITE_GUIDES).filter((key) => isAdmin || key !== 'admin');
}

export function resolveSiteSection(pathname, isAdmin = false) {
    const cleanPath = String(pathname || '/').replace(/\/+$/, '') || '/';
    const [, area = '', id = '', sub = ''] = cleanPath.split('/');

    if (area === 'dashboard') {
        return { key: 'dashboard', courseId: null };
    }
    if (area === 'subjects') {
        if (!id) {
            return { key: 'subjects', courseId: null };
        }
        if (/^\d+$/.test(id)) {
            if (!sub) {
                return { key: 'subject', courseId: id };
            }
            if (sub === 'plans') {
                return { key: 'subject-plans', courseId: id };
            }
            if (sub === 'materials') {
                return { key: 'materials', courseId: id };
            }
            if (sub === 'community') {
                return { key: 'community', courseId: id };
            }
            if (sub === 'leaderboard') {
                return { key: 'leaderboard', courseId: id };
            }
        }
    }
    if (area === 'materials') {
        return { key: 'materials', courseId: null };
    }
    if (area === 'community') {
        return { key: 'community', courseId: null };
    }
    if (area === 'threads') {
        if (id === 'create') {
            return { key: 'thread-create', courseId: null };
        }
        if (/^\d+$/.test(id)) {
            return { key: 'thread', courseId: null };
        }
    }
    if (area === 'plans') {
        if (id === 'create') {
            return { key: 'plan-editor', courseId: null };
        }
        if (/^\d+$/.test(id)) {
            return { key: 'plan-player', courseId: null };
        }
    }
    if (area === 'leaderboard') {
        return { key: 'leaderboard', courseId: null };
    }
    if (area === 'badges') {
        return { key: 'badges', courseId: null };
    }
    if (area === 'profile') {
        return { key: 'profile', courseId: null };
    }
    if (area === 'settings') {
        return { key: 'settings', courseId: null };
    }
    if (area === 'admin' && isAdmin) {
        return { key: 'admin', courseId: null };
    }

    return null;
}

export function loadSeenGuideSections(userId) {
    if (!userId) {
        return [];
    }

    try {
        const raw = localStorage.getItem(`${GUIDE_STORAGE_PREFIX}${userId}`);
        if (!raw) {
            return [];
        }
        const parsed = JSON.parse(raw);
        if (!Array.isArray(parsed)) {
            return [];
        }

        return parsed.filter((key) => typeof key === 'string' && Object.prototype.hasOwnProperty.call(SITE_GUIDES, key));
    } catch {
        return [];
    }
}

export function saveSeenGuideSections(userId, keys) {
    if (!userId) {
        return;
    }

    const unique = Array.from(new Set(keys.filter((key) => Object.prototype.hasOwnProperty.call(SITE_GUIDES, key))));

    try {
        localStorage.setItem(`${GUIDE_STORAGE_PREFIX}${userId}`, JSON.stringify(unique));
    } catch {
        // Ignore storage quota / privacy mode restrictions
    }
}

export function loadPlanGuideDismissed(userId) {
    if (!userId) {
        return false;
    }

    try {
        return localStorage.getItem(`${PLAN_GUIDE_STORAGE_PREFIX}${userId}`) === '1';
    } catch {
        return false;
    }
}

export function savePlanGuideDismissed(userId, dismissed) {
    if (!userId) {
        return;
    }

    try {
        if (dismissed) {
            localStorage.setItem(`${PLAN_GUIDE_STORAGE_PREFIX}${userId}`, '1');
        } else {
            localStorage.removeItem(`${PLAN_GUIDE_STORAGE_PREFIX}${userId}`);
        }
    } catch {
        // Ignore storage quota / privacy mode restrictions
    }
}

export function registerRecAppGuide(Alpine) {
    Alpine.data('recappSiteGuide', ({ userId, isAdmin = false, subjectsUrl = '/subjects', createPlanUrl = '/plans/create' }) => ({
        userId: userId ? String(userId) : null,
        isAdmin: Boolean(isAdmin),
        subjectsUrl,
        createPlanUrl,
        section: null,
        guide: null,
        subjectTab: 'plans',
        preferredCompact: false,
        preferredDarkMode: false,
        subjectTabs: [
            ['plans', 'Piani di studio', '📚'],
            ['materials', 'Materiali', '📎'],
            ['community', 'Community', '💬'],
            ['leaderboard', 'Classifica', '🏆'],
        ],

        init() {
            const store = this.$store.recapp;
            store.initGuide(this.userId, this.isAdmin);
            this.section = resolveSiteSection(window.location.pathname, this.isAdmin);
            this.guide = this.section ? SITE_GUIDES[this.section.key] ?? null : null;
            this.preferredCompact = Boolean(store.compact);
            this.preferredDarkMode = Boolean(store.darkMode);

            this.$watch('$store.recapp.guideOpen', (isOpen) => {
                if (isOpen) {
                    this.preferredCompact = Boolean(this.$store.recapp.compact);
                    this.preferredDarkMode = Boolean(this.$store.recapp.darkMode);
                    this.$nextTick(() => {
                        if (this.$refs.dialog && !this.$refs.dialog.open) {
                            this.$refs.dialog.showModal();
                        }
                    });
                } else if (this.$refs.dialog?.open) {
                    this.$refs.dialog.close();
                }
            });

            if (this.guide && this.section && !store.isGuideSectionSeen(this.section.key)) {
                store.guideOpen = true;
            }
        },

        get sectionKey() {
            return this.section?.key ?? null;
        },

        get completedCount() {
            return this.$store.recapp.guideCompletedCount();
        },

        get totalCount() {
            return this.$store.recapp.guideTotalCount();
        },

        get isFirstVisit() {
            return this.sectionKey ? !this.$store.recapp.isGuideSectionSeen(this.sectionKey) : false;
        },

        get steps() {
            return this.guide?.steps ?? ['Materie', 'Materiali', 'Studio'];
        },

        closeDialog() {
            if (this.sectionKey) {
                this.$store.recapp.markGuideSectionSeen(this.sectionKey);
            }
            this.$store.recapp.guideOpen = false;
        },

        dismissAll() {
            this.$store.recapp.dismissAllGuideSections();
            this.$store.recapp.guideOpen = false;
        },

        confirmAction() {
            const store = this.$store.recapp;
            const key = this.sectionKey;
            let destination = null;

            if (key === 'dashboard') {
                destination = this.subjectsUrl;
            } else if (key === 'subject' && this.section?.courseId) {
                destination = `/subjects/${this.section.courseId}/${this.subjectTab}`;
            } else if (key === 'subject-plans' && this.section?.courseId) {
                destination = `${this.createPlanUrl}?course_id=${encodeURIComponent(this.section.courseId)}`;
            } else if (key === 'settings') {
                store.setCompact(this.preferredCompact);
                store.setDarkMode(this.preferredDarkMode);
            }

            if (key) {
                store.markGuideSectionSeen(key);
            }

            store.guideOpen = false;

            if (destination) {
                window.location.href = destination;
            }
        },
    }));
}
