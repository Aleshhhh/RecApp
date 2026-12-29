// The guided tour (ADR-026): one thing at a time is lit, and only a click on it goes on to the next step.
// What the steps are is in data/tour.json; what they point at is marked in the views with data-tour="…".
import steps from '../data/tour.json';

const RUNNING = 'recapp.tour'; // This tab only: a tour left open in one tab must not cover the others.
const REACHED = 'recapp.ui.tour.v2.user.'; // How far each student got, to take it up again another day.

const MOVE_MS = 380;
const MISSING_MS = 2500; // How long a page may take to show what a step points at, before saying it is not there.
const LEAVING_MS = 5000; // How long a link may take to open its page, before the step is offered again.
const LOOK_AGAIN_MS = 800;
const HOLE_PADDING = 6;
const EDGE = 12; // Between the card and the edge of the screen.
const GAP = 16; // Between the card and the thing it speaks of.

const CONTROL = 'a[href], button'; // What is lit may be a whole card: this is what gets pressed inside it.
const MENU = { title: 'Apri il menu', text: 'Le altre sezioni sono nel menu.', action: 'Premi il pulsante del menu' };

const calm = window.matchMedia('(prefers-reduced-motion: reduce)');
const easeInOut = (t) => (t < 0.5 ? 4 * t ** 3 : 1 - (2 - 2 * t) ** 3 / 2);
const clamp = (value, min, max) => Math.min(Math.max(value, min), Math.max(min, max));

/** The window opened over the page, if any: what is outside it cannot be used, whatever we do. */
const openWindow = () => [...document.querySelectorAll('dialog:modal')].at(-1) ?? null;

function findUsable(name) {
    const over = openWindow();
    return [...document.querySelectorAll(`[data-tour~="${name}"]`)].find((element) => {
        const { width, height } = element.getBoundingClientRect();
        return width > 0 && height > 0 && !element.disabled && element.checkVisibility({ visibilityProperty: true }) && (over === null || over.contains(element));
    });
}

/**
 * Where the card goes: beside the lit thing, on the first side with enough room. Without one (a phone, a wide
 * target) it goes to the top or to the bottom of the screen, whichever is freer, and "fits" is false.
 */
export function placeCard(hole, card, screen) {
    const inside = (x, y, fits = true) => ({
        x: clamp(x, EDGE, screen.width - card.width - EDGE),
        y: clamp(y, EDGE, screen.height - card.height - EDGE),
        fits,
    });
    const centredX = hole.x + hole.width / 2 - card.width / 2;
    const centredY = hole.y + hole.height / 2 - card.height / 2;
    const right = hole.x + hole.width + GAP;
    const below = hole.y + hole.height + GAP;
    const left = hole.x - GAP - card.width;
    const above = hole.y - GAP - card.height;

    if (right + card.width + EDGE <= screen.width) {
        return inside(right, centredY);
    }
    if (below + card.height + EDGE <= screen.height) {
        return inside(centredX, below);
    }
    if (above >= EDGE) {
        return inside(centredX, above);
    }
    if (left >= EDGE) {
        return inside(left, centredY);
    }
    const isLow = hole.y + hole.height / 2 > screen.height / 2;
    return inside(centredX, isLow ? 0 : screen.height, false);
}

class Tour {
    constructor(layer, store) {
        this.layer = layer;
        this.store = store;
        this.page = layer.dataset.page;
        this.user = layer.dataset.user;
        this.ring = layer.querySelector('[data-tour-ring]');
        this.card = layer.querySelector('[data-tour-card]');
        this.parts = Object.fromEntries([...layer.querySelectorAll('[data-part]')].map((part) => [part.dataset.part, part]));
        this.index = null;
        this.target = null;

        this.parts.leave.addEventListener('click', () => this.askToLeave(true));
        this.parts.stay.addEventListener('click', () => this.askToLeave(false));
        this.parts.quit.addEventListener('click', () => this.stop());
        this.parts.skip.addEventListener('click', () => this.show(this.nextFreeStep()));
    }

    // --- State ---------------------------------------------------------------------------------------------------

    remember(index) {
        this.index = index;
        sessionStorage.setItem(RUNNING, JSON.stringify({ user: this.user, index, at: this.at }));
        this.keepReached({ index, done: false });
    }

    keepReached(reached) {
        localStorage.setItem(REACHED + this.user, JSON.stringify(reached));
        Object.assign(this.store, reached);
    }

    /** The page has just opened: go on if this tab was in the middle of the tour. */
    resume() {
        const running = JSON.parse(sessionStorage.getItem(RUNNING));
        if (running?.user === this.user && running.index < steps.length) {
            this.at = running.at; // The light moves on from where it was in the page before.
            this.start(running.index);
        }
    }

    start(index = 0) {
        this.remember(index);
        this.show(this.stepForThisPage(index));
        if (!this.isOn) {
            this.isOn = true;
            this.layer.dataset.entering = ''; // The first time it darkens little by little, not every time it changes window.
            this.listen();
            requestAnimationFrame((now) => this.follow(now));
        }
    }

    stop() {
        this.isOn = false;
        this.listening.abort();
        this.target = null;
        sessionStorage.removeItem(RUNNING);
        delete document.documentElement.dataset.touring;
        document.querySelector('[data-tour-lit]')?.removeAttribute('data-tour-lit');
        this.layer.hidePopover();
    }

    // --- Steps ---------------------------------------------------------------------------------------------------

    /**
     * Back in the browser, an error page or a new sign-in can lead elsewhere: start again from the nearest step that
     * fits. What the click before had "opened" is closed again in a page just loaded: that click has to be repeated.
     */
    stepForThisPage(index) {
        while (index > 0 && (steps[index].opened || (steps[index].on !== undefined && !steps[index].on.includes(this.page)))) {
            index -= 1;
        }
        return index;
    }

    /** When something is not there, the steps that follow from it are not either: go to the next one possible from anywhere. */
    nextFreeStep() {
        return steps.findIndex((step, index) => index > this.index && step.on === undefined);
    }

    show(index) {
        this.remember(index);
        this.shown = null;
        this.waitUntil = performance.now() + MISSING_MS;
        this.askToLeave(false);
    }

    /** What the step points at now: the thing itself or, while it is hidden in the menu, the button of the menu. */
    look() {
        const step = steps[this.index];
        const target = findUsable(step.target);
        if (target) {
            return { target, words: step };
        }
        const opener = step.opener && findUsable(step.opener);
        return opener ? { target: opener, words: MENU, isOpener: true } : null;
    }

    pressed(event) {
        if (this.isOpener) {
            return; // The menu is opening: the next frames will find the real target inside it.
        }
        if (this.index === steps.length - 1) {
            this.keepReached({ index: 0, done: true });
            this.stop();
            return;
        }
        if (event.target.closest('a[href]') === null) {
            this.show(this.index + 1);
            return;
        }
        this.remember(this.index + 1); // Before the link replaces the page.
        this.isLeaving = true;
        setTimeout(() => {
            this.isLeaving = false;
            this.show(this.stepForThisPage(this.index));
        }, LEAVING_MS);
    }

    // --- What is seen ----------------------------------------------------------------------------------------------

    /** One look per frame: scrolling, resizing, menus that slide and text that arrives late need no special case. */
    follow(now) {
        if (!this.isOn) {
            return;
        }
        requestAnimationFrame((next) => this.follow(next));
        if (this.isLeaving) {
            return;
        }

        const found = this.look();
        if (found) {
            this.waitUntil = now + MISSING_MS; // It may go away and come back, when the page draws it again.
            if (found.target !== this.target || this.shown === null) {
                this.light(found, now);
            } else if (now > this.movedAt + LOOK_AGAIN_MS) {
                this.bringIntoSight(now); // The window may have been resized, or the page may have grown above it.
            }
            this.draw(now);
        } else if (openWindow() !== null && !openWindow().contains(this.layer)) {
            this.hide(); // Another window came up by itself: the tour waits for it to be closed.
            this.waitUntil = now + MISSING_MS;
        } else if (now > this.waitUntil && this.shown !== 'missing') {
            this.explainMissing();
        } else if (this.shown === 'missing') {
            this.centreCard();
        }
    }

    /** The layer lives inside the open window, because everything outside it is inert, and above it, as a popover. */
    raise() {
        const host = openWindow() ?? document.body;
        if (this.layer.parentElement !== host) {
            host.append(this.layer);
        }
        if (!this.layer.matches(':popover-open')) {
            this.layer.showPopover();
            requestAnimationFrame(() => delete this.layer.dataset.entering);
        }
        document.documentElement.dataset.touring = '';
    }

    hide() {
        if (this.layer.matches(':popover-open')) {
            this.layer.hidePopover();
        }
        delete document.documentElement.dataset.touring;
        this.shown = null;
    }

    light({ target, words, isOpener = false }, now) {
        document.querySelector('[data-tour-lit]')?.removeAttribute('data-tour-lit');
        target.dataset.tourLit = '';
        this.target = target;
        this.isOpener = isOpener;
        this.shown = 'step';
        this.write(words, words.action);
        this.raise();
        this.layer.dataset.state = 'step';

        this.radius = parseFloat(getComputedStyle(target).borderTopLeftRadius) || 0;
        this.control.focus({ preventScroll: true });
        this.bringIntoSight(now);
    }

    /** The hole around the target as it is now, and the place of the card beside it. */
    measure() {
        const box = this.target.getBoundingClientRect();
        const hole = { x: box.x - HOLE_PADDING, y: box.y - HOLE_PADDING, width: box.width + 2 * HOLE_PADDING, height: box.height + 2 * HOLE_PADDING };
        const card = { width: this.card.offsetWidth, height: this.card.offsetHeight };
        return { ...hole, card: placeCard(hole, card, { width: document.documentElement.clientWidth, height: innerHeight }) };
    }

    /** Scrolls only when the target cannot be seen, or when the card would cover it. */
    bringIntoSight(now) {
        this.from = this.at ?? null;
        this.movedAt = now;

        const { y, height, card } = this.measure();
        const isInPage = this.target.closest('main') !== null;
        const bars = isInPage ? document.querySelector('header').offsetHeight : 0; // They cover what scrolls under them.
        const behavior = calm.matches ? 'auto' : 'smooth';
        const isTight = height + 2 * (this.card.offsetHeight + GAP + EDGE) > innerHeight - 2 * bars;
        if (y + HOLE_PADDING >= bars && y + height - HOLE_PADDING <= innerHeight - bars && card.fits) {
            return;
        }
        if (isInPage && isTight) {
            scrollBy({ top: y - bars - EDGE, behavior }); // At the top, with all the rest of the screen for the card.
        } else {
            this.target.scrollIntoView({ block: 'center', behavior });
        }
    }

    get control() {
        return this.target === null || this.target.matches(CONTROL) ? this.target : this.target.querySelector(CONTROL);
    }

    draw(now) {
        const to = this.measure();

        // Towards where the target is now, not where it was: it may be moving too.
        const progress = this.from === null || calm.matches ? 1 : easeInOut(Math.min((now - this.movedAt) / MOVE_MS, 1));
        const from = this.from ?? to;
        const between = (a, b) => a + (b - a) * progress;

        this.at = {
            x: between(from.x, to.x),
            y: between(from.y, to.y),
            width: between(from.width, to.width),
            height: between(from.height, to.height),
            card: { x: between(from.card.x, to.card.x), y: between(from.card.y, to.card.y) },
        };
        this.ring.style.transform = `translate(${this.at.x}px, ${this.at.y}px)`;
        this.ring.style.width = `${this.at.width}px`;
        this.ring.style.height = `${this.at.height}px`;
        this.ring.style.borderRadius = `${Math.min(this.radius + HOLE_PADDING, to.height / 2)}px`;
        this.card.style.transform = `translate(${this.at.card.x}px, ${this.at.card.y}px)`;
    }

    centreCard() {
        const x = (document.documentElement.clientWidth - this.card.offsetWidth) / 2;
        const y = (innerHeight - this.card.offsetHeight) / 2;
        this.card.style.transform = `translate(${x}px, ${y}px)`;
    }

    explainMissing() {
        this.shown = 'missing';
        this.target = null;
        this.at = null;
        this.write({ title: 'Questo passaggio ora non è possibile', text: steps[this.index].missing ?? 'Quello che il passaggio indica non c’è in questa pagina.' }, '');
        this.raise();
        this.layer.dataset.state = 'missing';
        this.centreCard();
        this.parts.skip.focus();
    }

    write(words, action) {
        this.parts.count.textContent = `Passaggio ${this.index + 1} di ${steps.length}`;
        this.parts.bar.style.width = `${((this.index + 1) / steps.length) * 100}%`;
        this.parts.title.textContent = words.title;
        this.parts.text.textContent = words.text;
        this.parts.action.textContent = action;
    }

    askToLeave(isAsking) {
        this.card.toggleAttribute('data-asking', isAsking);
        if (isAsking) {
            this.parts.stay.focus();
        } else {
            this.control?.focus({ preventScroll: true });
        }
    }

    // --- What can be done --------------------------------------------------------------------------------------------

    /**
     * The stylesheet already gives the pointer only to the lit element and to the card. These listeners cover the rest:
     * keyboard, scrolling, clicks with Ctrl or with the middle button, which would open another tab.
     */
    listen() {
        this.listening = new AbortController();
        const options = { capture: true, passive: false, signal: this.listening.signal };
        const on = (names, listener) => names.split(' ').forEach((name) => window.addEventListener(name, listener, options));
        const block = (event) => {
            event.preventDefault();
            event.stopImmediatePropagation();
        };
        const isLit = ({ target }) => target instanceof Element && this.target?.contains(target.closest(CONTROL)) === true;
        const isCard = ({ target }) => target instanceof Node && this.card.contains(target);
        const isWaiting = () => this.layer.matches(':popover-open') === false; // Another window has the page: hands off.

        on('click', (event) => {
            if (!event.isTrusted || isWaiting() || isCard(event)) {
                return;
            }
            const isPlain = event.button === 0 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey;
            if (!isLit(event) || !isPlain || this.isLeaving || this.shown !== 'step') {
                block(event);
                this.nudge();
                return;
            }
            this.pressed(event);
        });
        on('auxclick dblclick contextmenu dragstart mousedown pointerdown', (event) => {
            if (!isWaiting() && !isCard(event) && (!isLit(event) || event.button > 0 || event.type === 'dragstart')) {
                block(event);
            }
        });
        on('wheel', (event) => {
            const isLongCard = isCard(event) && this.card.scrollHeight > this.card.clientHeight;
            if (!isWaiting() && !isLongCard && !event.ctrlKey) {
                event.preventDefault();
            }
        });
        on('keydown', (event) => {
            const isShortcut = event.ctrlKey || event.metaKey || event.altKey || /^F\d+$/.test(event.key);
            if (isWaiting() || isShortcut) {
                return;
            }
            if (event.key === 'Tab') {
                block(event);
                this.moveFocus(event.shiftKey ? -1 : 1);
            } else if (event.key === 'Escape') {
                block(event);
                this.askToLeave(!this.card.hasAttribute('data-asking'));
            } else if (!['Enter', ' '].includes(event.key) || !(isLit(event) || isCard(event))) {
                block(event);
            }
        });
        // A page taken back from the browser's memory woke up with the step it had when it was left.
        window.addEventListener('pageshow', (event) => event.persisted && location.reload(), { signal: this.listening.signal });
    }

    moveFocus(by) {
        const places = [this.control, ...this.card.querySelectorAll('button')].filter((place) => place?.checkVisibility());
        const at = places.indexOf(document.activeElement);
        places[(at + by + places.length) % places.length].focus({ preventScroll: true });
    }

    /** Pressed elsewhere: the light says where to press. */
    nudge() {
        if (!calm.matches) {
            this.ring.firstElementChild.animate([{ scale: 1 }, { scale: 1.08 }, { scale: 1 }], { duration: 320, easing: 'ease-out' });
        }
    }
}

export function registerRecAppTour(Alpine) {
    const layer = document.querySelector('[data-tour-layer]');
    if (layer === null) {
        return; // Signed out: no tour.
    }

    const reached = JSON.parse(localStorage.getItem(REACHED + layer.dataset.user)) ?? { index: 0, done: false };
    let tour = null;

    Alpine.store('tour', {
        ...reached,
        total: steps.length,
        /** From the guide: from the beginning, or from the step of last time. */
        begin(index = 0) {
            Alpine.store('recapp').helpOpen = false;
            Alpine.store('recapp').mobileOpen = false;
            if (index === 0) {
                Alpine.store('recapp').setPlanGuideDismissed(false);
            }
            tour.start(index);
        },
    });

    document.addEventListener('alpine:initialized', () => {
        tour = new Tour(layer, Alpine.store('tour'));
        if (layer.hasAttribute('data-autostart')) {
            tour.start();
        } else {
            tour.resume();
        }
    });
}
