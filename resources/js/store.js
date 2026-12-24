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

        init() {
            applyTheme(this.darkMode);
            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    this.mobileOpen = false;
                    this.helpOpen = false;
                }
            });
        },

        toggleCompact() {
            this.compact = !this.compact;
            try {
                localStorage.setItem(SIDEBAR_STORAGE_KEY, this.compact ? '1' : '0');
            } catch {
                // Ignore storage quota / privacy mode restrictions
            }
        },

        toggleDarkMode() {
            this.darkMode = !this.darkMode;
            applyTheme(this.darkMode);
            try {
                localStorage.setItem(THEME_STORAGE_KEY, this.darkMode ? 'dark' : 'light');
            } catch {
                // Ignore storage quota / privacy mode restrictions
            }
        },
    });
}
