import {
    TUTORIAL_TOUR_ORDER,
    loadPlanGuideDismissed,
    loadTutorialState,
    resolveSiteSection,
    savePlanGuideDismissed,
    saveTutorialState,
} from './guide.js';

// Theme and sidebar are cookies, not localStorage: the server writes them on <html>,
// so the page is right from the first paint, before any script runs.
const page = document.documentElement;

function savePreference(name, value) {
    document.cookie = `${name}=${value}; path=/; max-age=31536000; samesite=lax`;
}

export function registerRecAppStore(Alpine) {
    Alpine.store('recapp', {
        compact: 'compact' in page.dataset,
        darkMode: page.dataset.theme === 'dark',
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
            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    this.mobileOpen = false;
                    this.helpOpen = false;
                }
            });
        },

        setCompact(value) {
            this.compact = Boolean(value);
            page.toggleAttribute('data-compact', this.compact);
            savePreference('recapp_compact', this.compact ? '1' : '0');
        },

        toggleCompact() {
            this.setCompact(!this.compact);
        },

        setDarkMode(value) {
            this.darkMode = Boolean(value);
            page.dataset.switching = '';
            if (this.darkMode) {
                page.dataset.theme = 'dark';
            } else {
                delete page.dataset.theme;
            }
            void page.offsetHeight; // Takes the new colours now, while the transitions are off.
            document.querySelector('meta[name="theme-color"]').content = getComputedStyle(page).getPropertyValue('--color-panel');
            delete page.dataset.switching;
            savePreference('recapp_theme', this.darkMode ? 'dark' : 'light');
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
