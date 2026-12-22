# ADR-003: Integrazione Diretta Laravel Blade + Alpine.js

- **Stato:** Approvato
- **Data:** 2026-12-22
- **Contesto:** L'Analisi dei Costi menzionava React per il frontend. Il team ha scelto di realizzare il design UI a mano (con esportazione/conversione in file `.blade.php`) e far gestire agli agenti Antigravity il backend Laravel e l'integrazione delle viste.

## Decisione
Utilizzare **Laravel Blade** (con Tailwind CSS, Alpine.js per micro-interazioni e PDF.js per il viewer dei piani di studio) invece di Inertia.js + React.

## Conseguenze
- Un solo stack di rendering server-side, minor overhead di build e integrazione diretta dei file `.blade.php` in `resources/views/<area>/`.
- Nessuna configurazione Figma MCP richiesta nel workflow Antigravity.
