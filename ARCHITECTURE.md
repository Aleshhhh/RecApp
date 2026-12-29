# RecApp — Architettura di Sistema

## 1. Stile Architetturale: Monolite Laravel Standard Organizzato per Dominio (Fail-Fast)
RecApp segue rigorosamente la **struttura standard di Laravel 13**, organizzando il codice per aree funzionali (`Identity`, `Materials`, `StudyPlans`, `Community`, `Gamification`, `Admin`) tramite sottocartelle dentro le directory convenzionali (`Controllers`, `Services`, `Requests`, `views`, `tests`) e file di rotte separati.
- **Obiettivo:** mantenere piena aderenza agli standard Laravel (zero PSR-4 custom, nessun ServiceProvider ridondante) garantendo al contempo a 4 sviluppatori e 4 agenti Antigravity di lavorare in parallelo senza conflitti di merge.
- **Gestione errori (Fail-Fast):** nessun fault isolation silenzioso o fallback mascherato. Se un servizio, una query, una vista o un listener fallisce, l'eccezione deve emergere in modo manifesto per una diagnosi immediata.

## 2. Stack Tecnologico Pinnato
- **Runtime & Framework:** PHP 8.4, Laravel 13
- **Database:** PostgreSQL 17
- **Cache, Sessioni & Code:** Redis 7
- **Object Storage:** Silo (S3-compatibile, fork community di MinIO)
- **Web Server:** Nginx (reverse proxy + static assets verso PHP-FPM)
- **Frontend:** Laravel Blade (fornito dal team) + Tailwind CSS + Alpine.js (interazioni leggere) + PDF.js (viewer piani di studio) + three.js (badge 3D da girare, caricato solo nelle pagine che ne mostrano) + un video tutorial per sezione e uno di presentazione (`public/videos`, rigirabile con `node scripts/record-tutorials.mjs`, ADR-017)
- **Autenticazione:** Sessioni Laravel su Redis (sostituisce il JWT dei vecchi diagrammi di sequenza; vedi `ADR-001`)

## 3. Struttura delle Cartelle (Standard Laravel 13)

```text
recapp/
├── app/
│   ├── Contracts/            # Interfacce condivise (FileStorageContract, EnrollmentCheckerContract, SystemParameterContract, QuizGeneratorInterface, SpacedRetrievalStrategyInterface)
│   ├── Enums/                # Backed Enums PHP 8.4 (UserRole, MaterialType, FileFormat, ThreadStatus, StudyItemStatus, QuestionType, GamificationEventType, AccessStatus)
│   ├── Events/               # Domain Events immutabili (UserLoggedIn, MaterialUploaded, ThreadCreated, ReplyCreated, ReplyMarkedCorrect, StudyFileCompleted, QuizCompleted)
│   ├── Http/
│   │   ├── Controllers/      # Sottocartelle per area: Identity/, Materials/, StudyPlans/, Community/, Gamification/, Admin/
│   │   └── Requests/         # FormRequest per area: Identity/, Materials/, StudyPlans/, Community/, Admin/
│   ├── Listeners/            # Listener disaccoppiati (es. Gamification/, Admin/)
│   ├── Models/               # Modelli Eloquent standard (User, DegreeProgram, Course, Material, StoredFile, StudyPlan, Thread, Reply, Badge, ...)
│   ├── Policies/             # Policy di autorizzazione (MaterialPolicy, ThreadPolicy, StudyPlanPolicy, ...)
│   ├── Providers/            # Solo AppServiceProvider.php (altri provider solo se strettamente necessari)
│   └── Services/             # Business logic per area: Identity/, Materials/, StudyPlans/, Community/, Gamification/, Admin/
├── bootstrap/
│   └── app.php               # Configurazione middleware, eccezioni e rotte
├── config/
├── database/
│   ├── factories/            # Factory Eloquent standard
│   ├── migrations/           # Migrazioni standard Laravel (additive, mai modificare file già mergiati)
│   └── seeders/              # Seeder (Admin, Parametri default, Badge MVP)
├── resources/
│   └── views/                # File Blade forniti dal team, organizzati per area
│       ├── layouts/          # app.blade.php, guest.blade.php, partials/
│       ├── identity/
│       ├── materials/
│       ├── study-plans/
│       ├── community/
│       ├── gamification/
│       └── admin/
├── routes/
│   ├── web.php               # Rotte pubbliche base + inclusione dei file per area
│   ├── identity.php
│   ├── materials.php
│   ├── study-plans.php
│   ├── community.php
│   ├── gamification.php
│   └── admin.php
├── tests/
│   ├── Feature/              # Sottocartelle per area: Identity/, Materials/, StudyPlans/, Community/, Gamification/, Admin/
│   └── Unit/                 # Sottocartelle per area
├── docker/                   # Dockerfile multi-stage + config Nginx/PHP
├── docs/adr/                 # Architecture Decision Records
└── .agents/skills/           # Skill Antigravity condivise
```

## 4. Regole di Separazione e Comunicazione tra Aree
Per mantenere il codice pulito ed evitare dipendenze circolari e conflitti tra i 4 sviluppatori:
1. **Controller sottili, logica nei Services:** ogni controller in `app/Http/Controllers/<Area>/` valida tramite `FormRequest` in `app/Http/Requests/<Area>/` e delega a un service in `app/Services/<Area>/`.
2. **Providers minimali:** usare esclusivamente `AppServiceProvider` per registrare i binding `Contract -> Implementation` e le regole globali (es. `Model::preventLazyLoading()`). Creare nuovi Provider in `app/Providers/` **solo se strettamente necessario**.
3. **Dipendenze cross-area tramite Contracts:** se un service di un'area ha bisogno di dati o operazioni di un'altra area (es. `Community` che salva un allegato o `StudyPlans` che legge un parametro), usa le interfacce in `app/Contracts/` (`FileStorageContract`, `EnrollmentCheckerContract`, `SystemParameterContract`).
4. **Reazioni cross-area tramite Domain Events (`app/Events/`):**
   - `UserLoggedIn` → ascoltato da `Gamification` (streak + badge `ACCESSO`) e `Admin` (log).
   - `MaterialUploaded` → ascoltato da `Gamification` (`CARICAMENTO_MATERIALE`) e `Admin`.
   - `ThreadCreated` → ascoltato da `Gamification` (`PUBBLICAZIONE_THREAD`).
   - `ReplyCreated` → ascoltato da `Gamification` (`RISPOSTA_THREAD`).
   - `ReplyMarkedCorrect` → ascoltato da `Gamification` (`RISPOSTA_CORRETTA`).
   - `StudyFileCompleted` → ascoltato da `Gamification` (`FILE_COMPLETATO`).
   - `QuizCompleted` → ascoltato da `Gamification` (`QUIZ_COMPLETATO`).
5. **Transazioni Atomiche (RNF-5.3, 5.4, 5.5):**
   - **Upload file:** validazione + upload su Silo + `DB::transaction()` sui metadati; se il DB fallisce, elimina l'oggetto orfano da Silo.
   - **Creazione/Import `StudyPlan`:** `DB::transaction()` unica per piano, elementi, quiz e stato iniziale.
   - **Gamification:** `DB::transaction()` unica per incremento `UserEventCounter`, assegnazione `UserBadge` e aggiornamento `total_points` con lock pessimistico (`lockForUpdate()`).

## 5. Integrazione Frontend (Blade Workflow)
- I file `.blade.php` realizzati dal team vengono posizionati in `resources/views/<area>/` (e in `resources/views/layouts/` per il layout globale).
- Ogni Controller restituisce viste con la notazione standard Laravel: `view('materials.index', [...])`, `view('study-plans.show', [...])`.
- Le interazioni dinamiche (es. `onLastPageReached` del viewer PDF, invio risposte quiz, chiusura thread) usano rotte web Laravel standard (form POST/PATCH/DELETE o chiamate `fetch` con token `@csrf` e risposta JSON tipizzata).
- **Allegati su Thread/Reply (UML 3.5 / 3.6):** se l'allegato opzionale non supera la validazione, il thread/risposta viene comunque salvato e l'errore viene restituito in sessione/JSON solo sul campo `attachment`.

## 6. Estensibilità (RNF-6.2)
- **Quiz:** implementare `App\Contracts\QuizGeneratorInterface`. `App\Services\StudyPlans\ManualQuizGenerator` controlla le domande scritte a mano, `App\Services\StudyPlans\AiQuizGenerator` le fa scrivere a un modello compatibile con le API di OpenAI, che legge il testo del PDF (ADR-028).
- **Spaced Retrieval:** implementare `App\Contracts\SpacedRetrievalStrategyInterface` (algoritmo deterministico basato su percentuale di risposte corrette e soglia configurabile in `SystemParameter`).

## 7. Registro ADR Iniziali (da creare in Fase 0)
- `ADR-001`: Autenticazione a sessioni Redis invece di JWT (supera UML 3.2, rispetta Analisi Costi).
- `ADR-002`: Permettere iscrizione a corsi a scelta esterni al proprio CdL (supera RF-1.4, rispetta Casi d'Uso).
- `ADR-003`: Integrazione diretta Blade + Alpine.js al posto di Inertia/React.
- `ADR-004`: Struttura Laravel standard (Controllers, Models, Services) con sottocartelle per dominio e approccio Fail-Fast.
