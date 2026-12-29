# ADR-009 — Reinserimento del tutorial guidato post-registrazione adattato all'app Laravel 13

- **Stato:** Superato da ADR-026 (restano validi l'avvio dopo la registrazione e il banner dell'editor)
- **Data:** 2026-12-27
- **Contesto:** Nelle prime versioni prototipali (`13c82c5`) RecApp includeva un tutorial interattivo al primo accesso per ciascuna funzionalità (`onboarding-dialog.blade.php`) e una guida contestuale nell'editor dei piani di studio (`plan-guide.blade.php`). Entrambi furono rimossi in `c0b7c0a` e `9a067b4` perché strettamente accoppiati allo store demo in `localStorage` (`demo.js`), creavano PDF/thread fittizi e bloccavano la chiusura con `ESC`.

## Problema

L'utente ha richiesto il reinserimento del tutorial guidato che **si avvia automaticamente al termine della registrazione** e **accompagna lo studente in ogni funzionalità dell'app**, senza reintrodurre dati fittizi o comportamenti bloccanti incompatibili con il backend reale Laravel 13 su PostgreSQL e Silo.

## Decisione

Si reintroduce il tutorial interattivo guidato adattato all'app reale:

1. **Avvio automatico al termine della registrazione (`RegisterController::store`):**
   - Al termine della registrazione, il redirect verso `dashboard` allega il flash di sessione `start_site_tutorial = true`.
   - Il componente `resources/views/components/recapp/onboarding-dialog.blade.php` legge `session('start_site_tutorial')` e attiva automaticamente il tutorial per quel `user_id`.
   - Gli utenti già registrati che effettuano un normale login non subiscono popup automatici, ma possono avviare o riavviare il tutorial completo in qualsiasi momento da `Guida RECAPP`.
2. **Percorso guidato concatenato su tutte le funzionalità reali (`resources/js/guide.js` + `resources/js/store.js`):**
   - Copre in sequenza tutte le 11 tappe principali dell'app: `Dashboard` → `Le mie materie` (con selettore dei corsi reali dello studente tramite `data-tutorial-course-*` in `subjects.blade.php`) → `Panoramica materia` (scelta della scheda del corso) → `Piani di studio` → `Editor del piano` (con banner live `plan-guide.blade.php`) → `Materiale didattico` → `Community Q&A` → `Classifiche` → `Badge e traguardi` → `Profilo studente` → `Impostazioni` (applicazione live di barra laterale e tema di studio, quindi completamento con ritorno in Dashboard).
   - Include inoltre schede contestuali per `Lettore del piano`, `Nuova discussione`, `Discussione` e `Pannello Admin` (solo admin).
3. **Navigazione non bloccante e barra flottante di avanzamento (`data-tutorial-dock`):**
   - Lo studente può chiudere ogni tappa (`Prova questa pagina`, `ESC`, `X` o click esterno) per interagire liberamente con la schermata mantenendo in basso a destra una barra compatta con `Continua → <Prossima tappa>`, `Riapri` e `Termina tutorial`.
4. **Persistenza client-side per utente (`localStorage`):**
   - Lo stato (`recapp.ui.tutorial.v1.user.<id>` e `recapp.ui.planGuide.v1.user.<id>`) è salvato lato browser per `user_id`, coerentemente con `compact` e `darkMode`, senza migrazioni DB né dati fittizi.

## Conseguenze

- **Positive:** Il nuovo studente viene accolto subito dopo la registrazione da un percorso completo e reale attraverso ogni funzionalità di RecApp, con zero dati sporchi nel DB e piena conformità a `BladeViewSecurityTest` e modalità scura.
- **Trade-off:** Lo stato di avanzamento del tutorial resta legato al browser corrente (sempre riavviabile da `Guida RECAPP`).
