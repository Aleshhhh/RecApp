import Alpine from 'alpinejs';
import { registerRecAppBadgeBoard } from './badges/board.js';
import { initLivePins } from './badges/live.js';
import { initDrafts } from './drafts.js';
import { registerRecAppGuide } from './guide.js';
import { initClientSecurity } from './security.js';
import { registerRecAppSelect } from './select.js';
import { registerRecAppStore } from './store.js';

registerRecAppStore(Alpine);
registerRecAppGuide(Alpine);
registerRecAppSelect(Alpine);
registerRecAppBadgeBoard(Alpine);

window.Alpine = Alpine;

document.addEventListener('DOMContentLoaded', () => {
    initDrafts(); // First: what it gives back was not typed now, so the browser must not ask before leaving.
    initClientSecurity();
    initLivePins();
});

Alpine.start();
