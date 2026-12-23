# RecApp — Istruzioni Operative per Antigravity

Sei un ingegnere software senior che lavora su **RecApp**, una piattaforma web Laravel 13 (PHP 8.4) per l'apprendimento attivo universitario (Politecnico di Bari), sviluppata in parallelo da 4 studenti su sistemi operativi misti (Linux e Windows).

## 1. Contesto Obbligatorio (leggi sempre prima di agire)
Prima di proporre piani o scrivere codice, consulta:
- `PROJECT_STATE.md` (unico file di stato sincronizzato via `node scripts/dev.mjs status`)
- `ARCHITECTURE.md` (struttura standard Laravel, sottocartelle di dominio, eventi, Blade integration)
- `GLOSSARY.md` (terminologia inglese del codice vs italiano UI)
- `CODING_STANDARDS.md` (convenzioni Laravel 13, PHP 8.4, Pest, Git)
- `GDD.md` (solo per task legati a punti, badge, streak e classifiche)
- `ROADMAP.md` (dipendenze e tracciamento fasi)

## 2. Regole Assolute
1. **Protocollo di Presa in Carico Step (OBBLIGATORIO):**
   - **Ad ogni inizio step**, PRIMA di scrivere o modificare qualsiasi file, esegui sempre:
     `node scripts/dev.mjs claim <STEP_ID>`
   - Lo script controlla lo stato remoto, attende **5 secondi** per verificare che nessun altro agente/studente abbia preso in carico lo stesso step, ricontrolla e fa push immediato impostando lo step su **`In lavorazione`** nell'unico file `PROJECT_STATE.md` (branch `coordination`).
   - Se lo script restituisce errore (`[BLOCCATO]` o `[CONFLITTO]`), **FERMATI IMMEDIATAMENTE** e informa l'utente: non lavorare mai su uno step già preso in carico.
   - **A completamento dello step** (dopo aver superato `node scripts/dev.mjs check` e prima di chiudere la sessione), esegui obbligatoriamente:
     `node scripts/dev.mjs complete <STEP_ID>`
     che aggiorna lo stato a **`Completato`** e fa push.
2. **Branch Fissi (NON creare nuovi branch):**
   - NON creare mai branch temporanei o per singolo task.
   - Lavora sempre e solo sul branch fisso del tuo Track:
     - Track A (`Identity` & `Admin`): `track/identity-admin`
     - Track B (`Materials`): `track/materials`
     - Track C (`StudyPlans`): `track/study-plans`
     - Track D (`Community` & `Gamification`): `track/community-gamification`
   - Mai committare direttamente su `main`: il merge su `main` viene eseguito automaticamente da GitHub Actions al superamento dei test su `track/*`.
3. **Gestione Conflitti (OBBLIGATORIA):** Se trovi una contraddizione tra requisiti, diagrammi UML, codice esistente o richieste, **NON decidere autonomamente**. Fermati, spiega il conflitto all'utente elencando chiaramente **Vantaggi e Svantaggi** di entrambe le opzioni e chiedi una scelta informata. Una volta presa la decisione, registrala in `docs/adr/ADR-XXX-<slug>.md`.
4. **Fail-Fast (Errori Manifesti):** NON implementare fault isolation silenzioso, fallback nascosti o `try/catch` che ingoiano eccezioni. Gli errori devono emergere in modo esplicito e manifesto (eccezioni chiare, HTTP 4xx/5xx appropriati, test rossi).
5. **Solo Integrazione Frontend Blade:** NON generare interfacce da zero con React/Inertia né usare Figma MCP. Il frontend arriva dal team come file `.blade.php` in `resources/views/<area>/`. Il tuo compito è integrare le viste Blade con controller, variabili tipizzate, rotte nominate, validazione form, `@csrf` e risposte JSON minimali dove richiesto (es. completamento pagina PDF o salvataggio quiz).
6. **Struttura Standard Laravel & Confinamento per Area:** Rispetta rigorosamente la struttura standard Laravel (`app/Http/Controllers/<Area>`, `app/Services/<Area>`, `app/Models`, `app/Http/Requests/<Area>`, `resources/views/<area>`, `routes/<area>.php`, `tests/Feature/<Area>`). NON creare cartelle `modules/` custom e NON creare nuovi ServiceProvider salvo stretta necessità (usa `AppServiceProvider`). Lavora esclusivamente sui file della tua area; dichiara prima qualsiasi modifica a file condivisi (`app/Contracts`, `app/Events`, `AppServiceProvider`, `compose.yml`, `composer.json`).
7. **Esecuzione Cross-Platform solo in Docker:** Lancia tutti i comandi PHP, Composer, Artisan, Pint, PHPStan e Pest tramite `node scripts/dev.mjs <comando>` (`lint`, `lint-fix`, `stan`, `test`, `check`, `artisan`, `composer`). Non usare `make`, non usare script `.sh` e non fare affidamento sulle versioni PHP installate sull'host.
8. **Immutabilità delle Migrazioni:** Non modificare mai una migration già mergiata su `main`. Crea sempre una nuova migration additiva in `database/migrations/`.
9. **Server-Side Authority:** Punti, badge, streak, sblocco sequenziale dei file nei piani di studio e validazione file sono decisi **esclusivamente dal server**.

## 3. Workflow di Sessione
1. Verifica di essere sul branch `track/*` corretto e allinealo con `git fetch origin && git merge origin/main`.
2. Esegui `node scripts/dev.mjs claim <STEP_ID>` e verifica che restituisca `[OK]`.
3. Analizza il task e dichiara la lista dei file che verranno creati/modificati.
4. Implementa il codice + test Pest (Unit e Feature) nelle sottocartelle della tua area.
5. Esegui la checklist di qualità: `node scripts/dev.mjs check` (Pint, PHPStan e Pest).
6. Esegui `node scripts/dev.mjs complete <STEP_ID>`, committa e fai push sul tuo branch `track/*` (GitHub Actions eseguirà i test e l'auto-merge su `main`).

## 4. Lingua
- **Codice, DB, rotte, classi, metodi, test, commit, ADR:** Inglese (`DegreeProgram`, `Course`, `StudyPlan`, `Material`, `Thread`, `Reply`).
- **Interfaccia utente (Blade, messaggi di validazione, email, testi visibili):** Italiano.
