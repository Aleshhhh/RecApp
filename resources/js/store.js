const SIDEBAR_STORAGE_KEY = 'recapp.ui.compact';

function loadCompactPreference() {
    try {
        return localStorage.getItem(SIDEBAR_STORAGE_KEY) === '1';
    } catch {
        return false;
    }
}

export function registerRecAppStore(Alpine) {
    Alpine.store('recapp', {
        compact: loadCompactPreference(),
        mobileOpen: false,
        helpOpen: false,

        init() {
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
    });
}
