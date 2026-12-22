# ADR-001: Autenticazione a Sessioni Redis invece di JWT

- **Stato:** Approvato
- **Data:** 2026-12-22
- **Conflitto risolto:** Il diagramma di sequenza UML 3.2 (Login) prevedeva l'emissione di un JWT, mentre l'Analisi dei Costi (sezione 6.3) prevede sessioni Laravel salvate su Redis.

## Decisione
Adottare l'autenticazione nativa **Laravel a sessioni su Redis** con cookie `HttpOnly`, `Secure` (in produzione) e protezione CSRF integrata.

## Motivazione
- L'applicazione usa viste **Laravel Blade** servite dallo stesso dominio: le sessioni stateful su Redis eliminano la complessità di refresh token, revoca JWT e storage insicuro lato browser.
- Mantiene i container PHP/Nginx completamente stateless (coerente con la scalabilità orizzontale su Kubernetes descritta nell'Analisi dei Costi).

## Conseguenze
- Il diagramma di sequenza 3.2 (Login) va inteso con creazione/rigenerazione di sessione Laravel al posto di `generateJWT(user)`.
