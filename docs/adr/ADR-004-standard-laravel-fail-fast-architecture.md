# ADR-004: Struttura Standard Laravel 13 (Controllers, Models, Services) e Approccio Fail-Fast

- **Stato:** Approvato
- **Data:** 2026-12-22

## Decisione
1. Seguire rigorosamente la **struttura standard di Laravel 13**: `app/Http/Controllers/<Area>/`, `app/Services/<Area>/`, `app/Models/`, `app/Http/Requests/<Area>/`, `routes/<area>.php`, `resources/views/<area>/`, utilizzando il solo `AppServiceProvider` (altri provider solo se strettamente necessari).
2. Adottare un approccio **Fail-Fast**: nessun meccanismo di fault isolation silenzioso; eventuali errori di codice, database, storage o viste devono emergere in modo manifesto.
3. Coordinare i 4 sviluppatori (Linux + Windows) tramite script Node.js cross-platform (`scripts/dev.mjs`, `scripts/step-tracker.mjs`) e branch dedicato `coordination`.
