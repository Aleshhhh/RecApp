/**
 * The badges come alive where they are: a photograph marked with data-pin turns into its 3D medal as
 * soon as the pointer reaches it, ready to be dragged and flicked.
 */
let viewer = null;
let loading = null;

/** The 3D code, with its lights and materials ready. Fails where WebGL is not available. */
export const loadViewer = () => loading ??= import('./viewer.js').then(async (module) => {
    await Promise.all([module.warmUp(), document.fonts.load('800 60px Manrope')]);
    return viewer = module;
});

const idle = window.requestIdleCallback ?? ((work) => setTimeout(work, 200)); // Safari has none.

export function initLivePins() {
    const photos = new Set(document.querySelectorAll('img[data-pin]'));
    const cardOf = (photo) => photo.closest('.recapp-pin-card') ?? photo.parentElement;

    const start = (photo) => {
        if (!photos.delete(photo)) return;
        const card = cardOf(photo);
        const frame = document.createElement('span');
        const canvas = document.createElement('canvas');
        frame.className = 'recapp-pin-live';
        photo.replaceWith(frame);
        frame.append(photo, canvas);
        viewer.livePin(canvas, card, JSON.parse(photo.dataset.pin));
    };

    // Without WebGL the photographs stay, and the board says why when a badge is opened.
    const giveUp = (error) => {
        if (photos.size) console.error('3D badges not available', error);
        photos.clear();
    };

    // The code is fetched while the browser is idle, and only if a badge is on the screen.
    const seen = new IntersectionObserver((entries) => {
        for (const { isIntersecting, target } of entries) {
            if (!isIntersecting) continue;
            seen.unobserve(target);
            idle(() => loadViewer().then(() => {
                if (JSON.parse(target.dataset.pin).spins) idle(() => start(target));
            }, giveUp));
        }
    });

    for (const photo of photos) {
        if (!navigator.connection?.saveData) seen.observe(photo);
        // Once the code is there this runs at once, so the same touch that wakes the medal also turns it.
        cardOf(photo).addEventListener('pointerenter', () => {
            if (viewer) start(photo);
            else loadViewer().then(() => start(photo), giveUp);
        }, { once: true });
    }
}
