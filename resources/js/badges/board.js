/**
 * The badge board: a link to #slug opens that badge in the 3D viewer, so a badge can be linked
 * from other pages and the browser's back button closes it.
 */
export function registerRecAppBadgeBoard(Alpine) {
    Alpine.data('badgeBoard', (badges) => {
        let pin = null; // Kept out of the component: Alpine must not wrap three.js in proxies.

        const slugInUrl = () => window.location.hash.slice(1);

        return {
            opened: false,
            badge: Object.values(badges)[0] ?? {},
            live: false,
            flat: false,
            turned: false,

            init() {
                this.follow();
            },

            preload() {
                import('./viewer.js');
            },

            async follow() {
                pin?.stop();
                pin = null;
                this.live = this.flat = this.turned = false;
                this.opened = slugInUrl() in badges;
                if (!this.opened) return;

                const badge = this.badge = badges[slugInUrl()];
                try {
                    const { showPin } = await import('./viewer.js');
                    await document.fonts.load('800 60px Manrope');
                    if (!this.opened || this.badge.slug !== badge.slug || pin) return;
                    pin = showPin(this.$root.querySelector('[data-pin-stage]'), {
                        slug: badge.slug,
                        raw: !badge.date,
                        engraving: badge.date ? ['RecApp', badge.name, badge.date] : [],
                        onTurn: (turned) => { this.turned = turned; },
                    });
                    this.live = true;
                } catch (error) {
                    console.error('3D badge not available', error);
                    this.flat = true;
                }
            },

            turn() {
                pin?.turn();
            },

            close() {
                window.history.replaceState(null, '', window.location.pathname + window.location.search);
                this.follow();
            },
        };
    });
}
