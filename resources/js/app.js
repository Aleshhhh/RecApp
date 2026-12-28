import Alpine from 'alpinejs';
import { registerRecAppBadgeBoard } from './badges/board.js';
import { initLivePins } from './badges/live.js';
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
    initClientSecurity();
    initLivePins();
});

Alpine.start();
