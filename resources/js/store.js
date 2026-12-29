// Theme and sidebar are cookies, not localStorage: the server writes them on <html>,
// so the page is right from the first paint, before any script runs.
const page = document.documentElement;

// The banner in the plan editor: who hides it does not want it back tomorrow.
const planGuideKey = () => `recapp.ui.planGuide.v1.user.${document.getElementById('main-content')?.dataset.user}`;

function savePreference(name, value) {
    document.cookie = `${name}=${value}; path=/; max-age=31536000; samesite=lax`;
}

export function registerRecAppStore(Alpine) {
    Alpine.store('recapp', {
        compact: 'compact' in page.dataset,
        darkMode: page.dataset.theme === 'dark',
        mobileOpen: false,
        helpOpen: false,
        planGuideDismissed: localStorage.getItem(planGuideKey()) === '1',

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

        setPlanGuideDismissed(value) {
            this.planGuideDismissed = value;
            localStorage.setItem(planGuideKey(), value ? '1' : '0');
        },
    });
}
