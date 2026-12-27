import {
    guideKeysForRole,
    loadPlanGuideDismissed,
    loadSeenGuideSections,
    resolveSiteSection,
    savePlanGuideDismissed,
    saveSeenGuideSections,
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

        initGuide(userId, isAdmin = false) {
            this.guideUserId = userId ? String(userId) : null;
            this.guideIsAdmin = Boolean(isAdmin);
            this.guideSeen = loadSeenGuideSections(this.guideUserId);
            this.planGuideDismissed = loadPlanGuideDismissed(this.guideUserId);
        },

        isGuideSectionSeen(key) {
            return this.guideSeen.includes(key);
        },

        markGuideSectionSeen(key) {
            if (!key || this.guideSeen.includes(key)) {
                return;
            }
            this.guideSeen = [...this.guideSeen, key];
            saveSeenGuideSections(this.guideUserId, this.guideSeen);
        },

        dismissAllGuideSections() {
            const allKeys = guideKeysForRole(this.guideIsAdmin);
            this.guideSeen = allKeys;
            saveSeenGuideSections(this.guideUserId, allKeys);
        },

        guideTotalCount() {
            return guideKeysForRole(this.guideIsAdmin).length;
        },

        guideCompletedCount() {
            const allowed = guideKeysForRole(this.guideIsAdmin);
            return this.guideSeen.filter((key) => allowed.includes(key)).length;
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

        resetSiteGuide() {
            this.guideSeen = [];
            this.planGuideDismissed = false;
            saveSeenGuideSections(this.guideUserId, []);
            savePlanGuideDismissed(this.guideUserId, false);
            this.helpOpen = false;
            this.mobileOpen = false;
            if (this.hasCurrentPageGuide()) {
                this.guideOpen = true;
            }
        },

        dismissPlanGuide() {
            this.planGuideDismissed = true;
            savePlanGuideDismissed(this.guideUserId, true);
        },
    });
}
