# ADR-007 — Reinserimento della guida interattiva al sito web adattata all'app Laravel 13

- **Stato:** Approvato
- **Data:** 2026-12-27
- **Contesto:** Nelle prime versioni prototipali (`13c82c5`) RecApp includeva una guida interattiva al primo accesso per ciascuna sezione (`onboarding-dialog.blade.php`) e una guida contestuale nell'editor dei piani di studio (`plan-guide.blade.php`). Entrambe furono rimosse in `c0b7c0a` e `9a067b4` perché strettamente accoppiate allo store demo in `localStorage` (`demo.js`), creavano PDF/thread fittizi e bloccavano la chiusura con `ESC`.

## Problema

L'utente ha richiesto il reinserimento della guida al sito web presente nelle versioni precedenti, in conflitto con la rimozione deliberata del vecchio dialogo demo e con l'architettura reale Laravel 13 su PostgreSQL e Silo:
- Ripristinare il vecchio codice prototipale introdurrebbe dati fittizi incompatibili con il backend reale e impedirebbe all'utente di saltare il modale.
- Mantenere solo il modale statico `Guida rapida a RECAPP` priva gli studenti del percorso di orientamento contestuale sezione per sezione e dell'assistenza live nell'editor dei piani di studio.

## Decisione

Si adotta **Opzione A — Guida interattiva per sezione adattata all'app reale (stato per utente in `localStorage`, non bloccante) + guida contestuale nell'Editor**:

1. **Modale di orientamento per sezione (`resources/views/components/recapp/onboarding-dialog.blade.php` + `resources/js/guide.js`):**
   - Attivo solo per utenti autenticati (`@auth`) nel layout principale `resources/views/layouts/app.blade.php`.
   - Mappa tutte le sezioni reali dell'applicazione (`dashboard`, `subjects`, `subject`, `subject-plans`, `materials`, `community`, `thread-create`, `thread`, `plan-editor`, `plan-player`, `leaderboard`, `badges`, `profile`, `settings`, e `admin` solo per gli amministratori).
   - Non crea alcun dato fittizio nel database o in `localStorage`: le azioni interattive operano esclusivamente su rotte reali (es. apertura tab del corso, navigazione verso materie/editor) e preferenze UI reali (barra laterale compatta/estesa e tema chiaro/scuro su `Impostazioni`).
   - È sempre chiudibile senza blocco (`X`, `Salta`, tasto `ESC`, click sul backdrop) e offre il pulsante `"Disattiva avvisi automatici"` per silenziare le restanti sezioni.
2. **Persistenza client-side per utente (`localStorage`):**
   - Lo stato delle sezioni visitate (`recapp.ui.guide.v1.user.<id>`) e della guida editor (`recapp.ui.planGuide.v1.user.<id>`) viene salvato per `user_id` nel browser, coerentemente con le altre preferenze UI (`recapp.ui.compact`, `recapp.ui.theme`), senza introdurre nuove migrazioni DB.
3. **Controllo centralizzato in `Guida RECAPP` (`global-modals.blade.php`):**
   - Mostra il progresso complessivo (`X/N sezioni esplorate`) e consente in ogni momento di aprire la guida della pagina corrente (`Guida di questa pagina`) o azzerare l'intero percorso (`Riavvia la guida`).
4. **Guida contestuale nell'Editor (`resources/views/components/recapp/plan-guide.blade.php`):**
   - Integrata in `resources/views/study-plans/editor.blade.php`, segue in tempo reale lo stato Alpine del form reale (corso e titolo, selezione materiali, quiz manuali/AI e Spaced Retrieval, stato pronto per il salvataggio), può essere nascosta e viene ripristinata da `Riavvia la guida`.

## Conseguenze

- **Positive:** Ripristina l'esperienza guidata originale con la stessa identità visiva (incluso supporto completo per la modalità scura di studio e `prefers-reduced-motion`); zero dati fittizi nel DB; piena conformità ai test di sicurezza Blade (`BladeViewSecurityTest`).
- **Trade-off:** Lo stato di visualizzazione della guida è legato al browser corrente dell'utente e non sincronizzato tra dispositivi diversi (accettabile per una preferenza di interfaccia, con riavvio sempre disponibile in un click).
