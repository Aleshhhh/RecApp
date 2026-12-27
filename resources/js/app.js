import Alpine from 'alpinejs';
import { initClientSecurity } from './security.js';
import { registerRecAppSelect } from './select.js';
import { registerRecAppStore } from './store.js';

registerRecAppStore(Alpine);
registerRecAppSelect(Alpine);

window.Alpine = Alpine;

document.addEventListener('DOMContentLoaded', () => {
    initClientSecurity();
});

Alpine.start();
