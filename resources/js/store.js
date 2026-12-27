import {
    TUTORIAL_TOUR_ORDER,
    loadPlanGuideDismissed,
    loadTutorialState,
    resolveSiteSection,
    savePlanGuideDismissed,
    saveTutorialState,
} from './guide.js';

const SIDEBAR_STORAGE_KEY = 'recapp.ui.compact';
const THEME_STORAGE_KEY = 'recapp.ui.theme';

function loadCompactPreference() {
    try {
        return localStorage.getItem(SIDEBAR_STORAGE_KEY) === '1';
    } catch {
        return false;
    }
}

function loadThemePreference() {
    try {
        const stored = localStorage.getItem(THEME_STORAGE_KEY);
        if (stored === 'dark' || stored === 'light') {
            return stored === 'dark';
        }
    } catch {
        // Ignore storage restrictions
    }

    return false;
}

function applyTheme(isDark) {
    if (isDark) {
        document.documentElement.dataset.theme = 'dark';
    } else {
        delete document.documentElement.dataset.theme;
    }
}

const initialDarkMode = loadThemePreference();
applyTheme(initialDarkMode);

export function registerRecAppStore(Alpine) {
    Alpine.store('recapp', {
        compact: loadCompactPreference(),
        darkMode: initialDarkMode,
        mobileOpen: false,
        helpOpen: false,
        guideOpen: false,
        guideUserId: null,
        guideIsAdmin: false,
        guideRoutes: {},
        tutorialActive: false,
        tutorialCompleted: false,
        tutorialCourseId: null,
        guideSeen: [],
        planGuideDismissed: false,

        init() {
            applyTheme(this.darkMode);
            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    this.mobileOpen = false;
                    this.helpOpen = false;
                }
            });
        },

        setCompact(value) {
            this.compact = Boolean(value);
            try {
                localStorage.setItem(SIDEBAR_STORAGE_KEY, this.compact ? '1' : '0');
            } catch {
                // Ignore storage quota / privacy mode restrictions
            }
        },

        toggleCompact() {
            this.setCompact(!this.compact);
        },

        setDarkMode(value) {
            this.darkMode = Boolean(value);
            applyTheme(this.darkMode);
            try {
                localStorage.setItem(THEME_STORAGE_KEY, this.darkMode ? 'dark' : 'light');
            } catch {
                // Ignore storage quota / privacy mode restrictions
            }
        },

        toggleDarkMode() {
            this.setDarkMode(!this.darkMode);
        },

        persistTutorial() {
            saveTutorialState(this.guideUserId, {
                active: this.tutorialActive,
                completed: this.tutorialCompleted,
                seen: this.guideSeen,
                courseId: this.tutorialCourseId,
            });
        },

        initGuide(userId, isAdmin = false, routes = {}) {
            this.guideUserId = userId ? String(userId) : null;
            this.guideIsAdmin = Boolean(isAdmin);
            this.guideRoutes = routes || {};
            const state = loadTutorialState(this.guideUserId);
            this.tutorialActive = state.active;
            this.tutorialCompleted = state.completed;
            this.guideSeen = state.seen;
            this.tutorialCourseId = state.courseId;
            this.planGuideDismissed = loadPlanGuideDismissed(this.guideUserId);
        },

        activateTutorial() {
            this.tutorialActive = true;
            this.tutorialCompleted = false;
            this.guideSeen = [];
            this.tutorialCourseId = null;
            this.planGuideDismissed = false;
            this.persistTutorial();
            savePlanGuideDismissed(this.guideUserId, false);
        },

        setTutorialCourseId(courseId) {
            const clean = String(courseId || '').trim();
            if (/^\d+$/.test(clean)) {
                this.tutorialCourseId = clean;
                this.persistTutorial();
            }
        },

        isGuideSectionSeen(key) {
            return this.guideSeen.includes(key);
        },

        markGuideSectionSeen(key) {
            if (!key || this.guideSeen.includes(key)) {
                return;
            }
            this.guideSeen = [...this.guideSeen, key];
            this.persistTutorial();
        },

        stopTutorial(markCompleted = false) {
            this.tutorialActive = false;
            if (markCompleted) {
                this.tutorialCompleted = true;
            }
            this.persistTutorial();
        },

        guideTotalCount() {
            return TUTORIAL_TOUR_ORDER.length;
        },

        guideCompletedCount() {
            return this.guideSeen.filter((key) => TUTORIAL_TOUR_ORDER.includes(key)).length;
        },

        hasCurrentPageGuide() {
            return resolveSiteSection(window.location.pathname, this.guideIsAdmin) !== null;
        },

        openCurrentPageGuide() {
            this.helpOpen = false;
            this.mobileOpen = false;
            if (this.hasCurrentPageGuide()) {
                this.guideOpen = true;
            }
        },

        startFullTutorial() {
            this.activateTutorial();
            this.helpOpen = false;
            this.mobileOpen = false;
            const dashboardUrl = this.guideRoutes.dashboard || '/dashboard';
            if (window.location.pathname.replace(/\/+$/, '') === '/dashboard') {
                this.guideOpen = true;
                return;
            }
            window.location.href = dashboardUrl;
        },

        dismissPlanGuide() {
            this.planGuideDismissed = true;
            savePlanGuideDismissed(this.guideUserId, true);
        },
    });
}
