const TUTORIAL_STORAGE_PREFIX = 'recapp.ui.tutorial.v1.user.';
const PLAN_GUIDE_STORAGE_PREFIX = 'recapp.ui.planGuide.v1.user.';

export const TUTORIAL_TOUR_ORDER = [
    'dashboard',
    'subjects',
    'subject',
    'subject-plans',
    'plan-editor',
    'materials',
    'community',
    'leaderboard',
    'badges',
    'profile',
    'settings',
];

export const SITE_GUIDES = {
    dashboard: {
        icon: 'house',
        area: 'Dashboard',
        title: 'Benvenuto su RecApp!',
        description: 'Questo tutorial ti guida passo dopo passo in tutte le funzionalità della piattaforma: corsi, piani di studio, materiali, community, gamification e impostazioni. In ogni pagina trovi anche un breve video.',
        action: 'Inizia dalle materie',
        steps: ['Materie', 'Piani e quiz', 'Materiali e Community'],
    },
    subjects: {
        icon: 'book-open',
        area: 'Le mie materie',
        title: 'Scegli una materia da esplorare',
        description: 'I corsi obbligatori del tuo Corso di Laurea sono già attivi qui. Seleziona un insegnamento per aprirne la scheda e scoprire cosa contiene.',
        action: 'Apri la materia scelta',
        fallbackAction: 'Prosegui a Materiali',
        steps: ['Corsi CdL', 'Esami a scelta', 'Scheda corso'],
    },
    subject: {
        icon: 'graduation-cap',
        area: 'Panoramica materia',
        title: 'Esplora le schede dell’insegnamento',
        description: 'Ogni materia raccoglie i propri piani di studio, il materiale didattico, la community Q&A e la classifica dedicata. Scegli la scheda da aprire.',
        action: 'Apri la scheda scelta',
        steps: ['Piani', 'Materiali', 'Community'],
    },
    'subject-plans': {
        icon: 'layers-3',
        area: 'Piani di studio',
        title: 'Segui o crea il tuo primo piano',
        description: 'Puoi importare un piano pubblico di un collega oppure costruire il tuo percorso sequenziale con PDF, quiz di verifica e Spaced Retrieval.',
        action: 'Apri l’editor del piano',
        steps: ['Dispense', 'Quiz', 'Spaced Retrieval'],
    },
    'plan-editor': {
        icon: 'pencil',
        area: 'Editor del piano',
        title: 'Costruisci un percorso sequenziale',
        description: 'Seleziona insegnamento e materiali nell’ordine di studio, aggiungi un quiz di verifica dove serve e attiva lo Spaced Retrieval. La guida in cima all’editor ti assiste in tempo reale.',
        action: 'Prosegui a Materiale didattico',
        steps: ['Corso e titolo', 'Materiali', 'Quiz'],
    },
    materials: {
        icon: 'folder-open',
        area: 'Materiale didattico',
        title: 'Carica, filtra e valuta le risorse',
        description: 'Qui trovi dispense, appunti, slide ed esercizi svolti. Puoi filtrare per corso, anno o tipologia, caricare nuovi file e lasciare valutazioni utili.',
        action: 'Prosegui alla Community',
        steps: ['Caricamento', 'Filtri', 'Recensioni'],
    },
    community: {
        icon: 'messages-square',
        area: 'Community Q&A',
        title: 'Fai domande e aiuta i colleghi',
        description: 'Consulta i quesiti irrisolti dei tuoi corsi, pubblica dubbi d’esame con eventuali allegati e segna la risposta corretta come soluzione ufficiale.',
        action: 'Prosegui alle Classifiche',
        steps: ['Domande', 'Risposte', 'Soluzione'],
    },
    leaderboard: {
        icon: 'trophy',
        area: 'Classifiche',
        title: 'Confronta punti e continuità',
        description: 'Completando PDF, superando quiz e rispondendo nella Community accumuli punti e streak giornaliere, visibili nella classifica generale e per piano.',
        action: 'Prosegui ai Badge',
        steps: ['Punti', 'Streak', 'Classifiche'],
    },
    badges: {
        icon: 'star',
        area: 'Badge e traguardi',
        title: 'Sblocca badge e completa missioni',
        description: 'Monitora i traguardi di costanza, apprendimento attivo e collaborazione che si sbloccano automaticamente al raggiungimento delle soglie previste.',
        action: 'Prosegui al Profilo',
        steps: ['Costanza', 'Studio attivo', 'Community'],
    },
    profile: {
        icon: 'user-round',
        area: 'Profilo studente',
        title: 'Tieni aggiornati i tuoi dati',
        description: 'Dal profilo puoi aggiornare nome, username, matricola e anno di studio, e consultare punti, streak e badge personali. Il Corso di Laurea resta quello scelto alla registrazione.',
        action: 'Prosegui alle Impostazioni',
        steps: ['Dati personali', 'Anno di studio', 'Progressi'],
    },
    settings: {
        icon: 'settings-2',
        area: 'Impostazioni',
        title: 'Personalizza l’area di studio',
        description: 'Ultimo passaggio del tutorial: scegli lo stile della barra laterale su desktop e il tema chiaro o scuro di studio. Da qui puoi anche eliminare il tuo account (GDPR).',
        action: 'Applica e completa il tutorial',
        steps: ['Barra laterale', 'Tema studio', 'Fine tutorial'],
    },
    'plan-player': {
        icon: 'play',
        area: 'Lettore del piano',
        title: 'Studia un passaggio alla volta',
        description: 'Il piano si sblocca in sequenza: segna ogni PDF come completato per aprire il passaggio successivo, poi mettiti alla prova con gli eventuali quiz.',
        action: 'Prosegui a Materiale didattico',
        steps: ['PDF', 'Quiz', 'Progresso'],
    },
    'thread-create': {
        icon: 'message-circle',
        area: 'Nuova discussione',
        title: 'Formula una domanda chiara',
        description: 'Scegli il corso, scrivi un titolo preciso e aggiungi dettagli o un file allegato per ricevere risposte rapide dai colleghi.',
        action: 'Prosegui alle Classifiche',
        steps: ['Insegnamento', 'Domanda', 'Pubblica'],
    },
    thread: {
        icon: 'users',
        area: 'Discussione',
        title: 'Partecipa alla conversazione',
        description: 'Leggi gli interventi, rispondi con spiegazioni o allegati e, se sei l’autore del quesito, chiudi il thread fissando la risposta corretta.',
        action: 'Prosegui alle Classifiche',
        steps: ['Leggi', 'Rispondi', 'Soluzione'],
    },
    admin: {
        icon: 'clipboard-list',
        area: 'Pannello Admin',
        title: 'Configurazione e monitoraggio',
        description: 'Gestisci i parametri di sistema, l’archiviazione storica dei corsi e il registro degli eventi di piattaforma.',
        action: 'Torna alla Dashboard',
        steps: ['Parametri', 'Corsi', 'Audit log'],
    },
};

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
        if (!id) {
            return { key: 'subject-plans', courseId: null };
        }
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

export function tutorialStepNumber(sectionKey) {
    const index = TUTORIAL_TOUR_ORDER.indexOf(sectionKey);
    return index >= 0 ? index + 1 : null;
}

export function resolveNextTutorialStep(section, { courseId = null, subjectTab = 'plans', routes = {} } = {}) {
    const key = section?.key ?? null;
    const activeCourseId = section?.courseId || courseId;
    const urls = {
        dashboard: routes.dashboard || '/dashboard',
        subjects: routes.subjects || '/subjects',
        createPlan: routes.createPlan || '/plans/create',
        materials: routes.materials || '/materials',
        community: routes.community || '/community',
        leaderboard: routes.leaderboard || '/leaderboard',
        badges: routes.badges || '/badges',
        profile: routes.profile || '/profile',
        settings: routes.settings || '/settings',
    };

    switch (key) {
        case 'dashboard':
            return { label: 'Le mie materie', url: urls.subjects, isFinish: false };
        case 'subjects':
            if (activeCourseId) {
                return { label: 'Panoramica materia', url: `/subjects/${encodeURIComponent(activeCourseId)}`, isFinish: false };
            }
            return { label: 'Materiale didattico', url: urls.materials, isFinish: false };
        case 'subject':
            if (activeCourseId) {
                const tabLabels = {
                    plans: 'Piani di studio',
                    materials: 'Materiale didattico',
                    community: 'Community Q&A',
                    leaderboard: 'Classifiche',
                };
                return {
                    label: tabLabels[subjectTab] || 'Piani di studio',
                    url: `/subjects/${encodeURIComponent(activeCourseId)}/${encodeURIComponent(subjectTab)}`,
                    isFinish: false,
                };
            }
            return { label: 'Editor del piano', url: urls.createPlan, isFinish: false };
        case 'subject-plans':
            return {
                label: 'Editor del piano',
                url: activeCourseId ? `${urls.createPlan}?course=${encodeURIComponent(activeCourseId)}` : urls.createPlan,
                isFinish: false,
            };
        case 'plan-editor':
        case 'plan-player':
            return { label: 'Materiale didattico', url: urls.materials, isFinish: false };
        case 'materials':
            return { label: 'Community Q&A', url: urls.community, isFinish: false };
        case 'community':
        case 'thread-create':
        case 'thread':
            return { label: 'Classifiche', url: urls.leaderboard, isFinish: false };
        case 'leaderboard':
            return { label: 'Badge e traguardi', url: urls.badges, isFinish: false };
        case 'badges':
            return { label: 'Profilo studente', url: urls.profile, isFinish: false };
        case 'profile':
            return { label: 'Impostazioni', url: urls.settings, isFinish: false };
        case 'settings':
            return { label: 'Dashboard', url: urls.dashboard, isFinish: true };
        case 'admin':
            return { label: 'Dashboard', url: urls.dashboard, isFinish: false };
        default:
            return { label: 'Dashboard', url: urls.dashboard, isFinish: false };
    }
}

function defaultTutorialState() {
    return {
        active: false,
        completed: false,
        seen: [],
        courseId: null,
    };
}

export function loadTutorialState(userId) {
    if (!userId) {
        return defaultTutorialState();
    }

    try {
        const raw = localStorage.getItem(`${TUTORIAL_STORAGE_PREFIX}${userId}`);
        if (!raw) {
            return defaultTutorialState();
        }
        const parsed = JSON.parse(raw);
        if (!parsed || typeof parsed !== 'object') {
            return defaultTutorialState();
        }

        const seen = Array.isArray(parsed.seen)
            ? parsed.seen.filter((key) => typeof key === 'string' && Object.prototype.hasOwnProperty.call(SITE_GUIDES, key))
            : [];

        return {
            active: Boolean(parsed.active),
            completed: Boolean(parsed.completed),
            seen: Array.from(new Set(seen)),
            courseId: typeof parsed.courseId === 'string' && /^\d+$/.test(parsed.courseId) ? parsed.courseId : null,
        };
    } catch {
        return defaultTutorialState();
    }
}

export function saveTutorialState(userId, state) {
    if (!userId) {
        return;
    }

    const sanitized = {
        active: Boolean(state?.active),
        completed: Boolean(state?.completed),
        seen: Array.from(
            new Set(
                (Array.isArray(state?.seen) ? state.seen : []).filter(
                    (key) => typeof key === 'string' && Object.prototype.hasOwnProperty.call(SITE_GUIDES, key)
                )
            )
        ),
        courseId: typeof state?.courseId === 'string' && /^\d+$/.test(state.courseId) ? state.courseId : null,
    };

    try {
        localStorage.setItem(`${TUTORIAL_STORAGE_PREFIX}${userId}`, JSON.stringify(sanitized));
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

function discoverPageCourses() {
    if (typeof document === 'undefined') {
        return [];
    }

    const nodes = Array.from(document.querySelectorAll('[data-tutorial-course-id]'));
    const list = nodes
        .map((node) => ({
            id: String(node.getAttribute('data-tutorial-course-id') || '').trim(),
            name: String(node.getAttribute('data-tutorial-course-name') || '').trim(),
            enrolled: node.getAttribute('data-tutorial-course-enrolled') === '1',
        }))
        .filter((course) => /^\d+$/.test(course.id) && course.name !== '');

    const enrolled = list.filter((course) => course.enrolled);
    return enrolled.length > 0 ? enrolled : list;
}

export function registerRecAppGuide(Alpine) {
    Alpine.data('recappSiteGuide', ({ userId, isAdmin = false, startTutorial = false, routes = {} }) => ({
        userId: userId ? String(userId) : null,
        isAdmin: Boolean(isAdmin),
        startTutorial: Boolean(startTutorial),
        routes,
        section: null,
        guide: null,
        courseChoices: [],
        selectedCourseId: '',
        subjectTab: 'plans',
        preferredCompact: false,
        preferredDarkMode: false,
        subjectTabs: [
            ['plans', 'Piani di studio'],
            ['materials', 'Materiali'],
            ['community', 'Community'],
            ['leaderboard', 'Classifica'],
        ],

        init() {
            const store = this.$store.recapp;
            store.initGuide(this.userId, this.isAdmin, this.routes);

            if (this.startTutorial) {
                store.activateTutorial();
            }

            this.section = resolveSiteSection(window.location.pathname, this.isAdmin);
            this.guide = this.section ? SITE_GUIDES[this.section.key] ?? null : null;

            if (this.section?.courseId) {
                store.setTutorialCourseId(this.section.courseId);
            }

            if (this.section?.key === 'subjects') {
                this.courseChoices = discoverPageCourses();
                this.selectedCourseId = store.tutorialCourseId && this.courseChoices.some((c) => c.id === store.tutorialCourseId)
                    ? store.tutorialCourseId
                    : (this.courseChoices[0]?.id ?? '');
            } else {
                this.selectedCourseId = this.section?.courseId || store.tutorialCourseId || '';
            }

            this.preferredCompact = Boolean(store.compact);
            this.preferredDarkMode = Boolean(store.darkMode);

            this.$watch('$store.recapp.guideOpen', (isOpen) => {
                if (isOpen) {
                    this.preferredCompact = Boolean(this.$store.recapp.compact);
                    this.preferredDarkMode = Boolean(this.$store.recapp.darkMode);
                    if (this.section?.key === 'subjects' && this.courseChoices.length === 0) {
                        this.courseChoices = discoverPageCourses();
                        this.selectedCourseId = this.courseChoices[0]?.id ?? '';
                    }
                    this.$nextTick(() => {
                        if (this.$refs.dialog && !this.$refs.dialog.open) {
                            this.$refs.dialog.showModal();
                        }
                    });
                } else if (this.$refs.dialog?.open) {
                    this.$refs.dialog.close();
                }
            });

            if (this.guide && this.section && store.tutorialActive && !store.isGuideSectionSeen(this.section.key)) {
                store.guideOpen = true;
            }
        },

        get sectionKey() {
            return this.section?.key ?? null;
        },

        get isTutorialActive() {
            return Boolean(this.$store.recapp.tutorialActive);
        },

        get stepNumber() {
            return tutorialStepNumber(this.sectionKey);
        },

        get totalSteps() {
            return TUTORIAL_TOUR_ORDER.length;
        },

        get completedCount() {
            return this.$store.recapp.guideCompletedCount();
        },

        get steps() {
            return this.guide?.steps ?? ['Materie', 'Materiali', 'Studio'];
        },

        get nextStep() {
            return resolveNextTutorialStep(this.section, {
                courseId: this.selectedCourseId || this.$store.recapp.tutorialCourseId,
                subjectTab: this.subjectTab,
                routes: this.routes,
            });
        },

        get primaryActionLabel() {
            if (!this.guide) {
                return 'Continua';
            }
            if (!this.isTutorialActive) {
                if (this.sectionKey === 'subject') {
                    return 'Apri la scheda scelta';
                }
                if (this.sectionKey === 'settings') {
                    return 'Applica le preferenze';
                }
                if (this.sectionKey === 'subjects' && this.selectedCourseId) {
                    return 'Apri la materia scelta';
                }
                return 'Ho capito';
            }
            if (this.sectionKey === 'subjects' && !this.selectedCourseId) {
                return this.guide.fallbackAction || 'Prosegui a Materiali';
            }
            return this.guide.action;
        },

        closeDialog() {
            if (this.sectionKey && this.isTutorialActive) {
                this.$store.recapp.markGuideSectionSeen(this.sectionKey);
            }
            this.$store.recapp.guideOpen = false;
        },

        finishTutorial() {
            this.$store.recapp.stopTutorial(false);
            this.$store.recapp.guideOpen = false;
        },

        goToNextStep() {
            const next = this.nextStep;
            const store = this.$store.recapp;

            if (this.sectionKey) {
                store.markGuideSectionSeen(this.sectionKey);
            }

            if (next.isFinish) {
                store.stopTutorial(true);
            }

            window.location.href = next.url;
        },

        confirmAction() {
            const store = this.$store.recapp;
            const key = this.sectionKey;

            if (key === 'subjects' && this.selectedCourseId) {
                store.setTutorialCourseId(this.selectedCourseId);
            }

            if (key === 'settings') {
                store.setCompact(this.preferredCompact);
                store.setDarkMode(this.preferredDarkMode);
            }

            if (!this.isTutorialActive) {
                store.guideOpen = false;
                if (key === 'subject' && this.section?.courseId) {
                    window.location.href = `/subjects/${encodeURIComponent(this.section.courseId)}/${encodeURIComponent(this.subjectTab)}`;
                } else if (key === 'subjects' && this.selectedCourseId) {
                    window.location.href = `/subjects/${encodeURIComponent(this.selectedCourseId)}`;
                }
                return;
            }

            if (key) {
                store.markGuideSectionSeen(key);
            }

            const next = this.nextStep;
            store.guideOpen = false;

            if (next.isFinish) {
                store.stopTutorial(true);
            }

            window.location.href = next.url;
        },
    }));
}
