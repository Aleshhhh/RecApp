import Alpine from 'alpinejs';
import { initClientSecurity } from './security.js';
import { registerRecAppStore } from './store.js';

registerRecAppStore(Alpine);

window.Alpine = Alpine;

document.addEventListener('DOMContentLoaded', () => {
    initClientSecurity();
});

Alpine.start();
