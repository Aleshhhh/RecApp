# RecApp — Roadmap di Sviluppo Parallelo (4 Track Concorrenti)

> Le fasi sono organizzate per massimizzare il parallelismo tra 4 sviluppatori senza conflitti di merge, mantenendo la **struttura standard Laravel 13** (`Controllers/`, `Services/`, `Models/`, `views/`, `routes/<area>.php`) e il coordinamento tramite `node scripts/dev.mjs claim/complete`. Ogni fase (dopo la Fase 0) è suddivisa in **4 Track indipendenti**.

---

## Fase 0 — Fondamenta Comuni (Sequenziale / Pair iniziale)
**Obiettivo:** rendere il repository eseguibile da tutti e 4 i PC (Linux e Windows) con un solo comando e fissare i contratti condivisi.
- [ ] **F0.1** Setup Docker multi-stage (`PHP 8.4`, `PostgreSQL 17`, `Redis 7`, `Silo`, `Nginx`) + `scripts/dev.mjs` + `scripts/step-tracker.mjs` + `.gitattributes` + `.editorconfig` + `.env.example` + branch `coordination`.
- [ ] **F0.2** Installazione **Laravel 13**, Pest, Pint, Larastan + file di rotte separati (`routes/identity.php`, `materials.php`, `study-plans.php`, `community.php`, `gamification.php`, `admin.php`) inclusi in `routes/web.php`.
- [ ] **F0.3** Creazione contratti condivisi (`app/Contracts/`), Domain Events (`app/Events/`), Backed Enums (`app/Enums/`), binding base in `AppServiceProvider` e layout Blade in `resources/views/layouts/`.
- [ ] **F0.4** Pipeline CI/CD GitHub Actions (`.github/workflows/ci.yml`) + protezione branch `main`.
- [ ] **F0.5** ADR iniziali (`ADR-001` .. `ADR-004`).

---

## Fase 1 — Core Domain, Models & Services Base (4 Track Paralleli)
*Avviabile non appena Fase 0 è su `main`. Ogni track crea i propri file in `database/migrations/`, `app/Models/` e `app/Services/<Area>/` senza toccare quelli degli altri.*

### Track A — Area `Identity` & `Admin`
- [ ] **F1-A1** Migrazioni e modelli (`app/Models/`): `User` (con ruolo `student`/`admin`), `StudentProfile`, `AccessLog`.
- [ ] **F1-A2** Migrazioni e modelli: `SystemParameter`, `SystemEventLog` + `app/Services/Admin/SystemParameterService` (implementa `SystemParameterContract` con cache Redis).
- [ ] **F1-A3** Seeder account Admin pre-configurato e parametri default (RNF-7.1).

### Track B — Area `Materials`
- [ ] **F1-B1** Migrazioni e modelli (`app/Models/`): `DegreeProgram`, `Course`, `CourseEnrollment` + `app/Services/Materials/EnrollmentService` (implementa `EnrollmentCheckerContract`).
- [ ] **F1-B2** Migrazioni e modelli: `StoredFile`, `Material` (con enum `MaterialType`, `FileFormat`).
- [ ] **F1-B3** `app/Services/Materials/SiloFileStorageService` (implementa `FileStorageContract`): validazione MIME/magic bytes, limite 100MB, sanitizzazione nome, quota giornaliera.

### Track C — Area `StudyPlans`
- [ ] **F1-C1** Migrazioni e modelli (`app/Models/`): `StudyPlan`, `StudyPlanItem`, `StudyPlanProgress`, `StudyPlanItemState`.
- [ ] **F1-C2** Migrazioni e modelli: `Quiz`, `Question`, `QuizAttempt`, `QuestionReport`.
- [ ] **F1-C3** `app/Services/StudyPlans/ManualQuizGenerator` (`QuizGeneratorInterface`) e `SpacedRetrievalService` (`SpacedRetrievalStrategyInterface`, algoritmo deterministico + unit test).

### Track D — Area `Community` & `Gamification`
- [ ] **F1-D1** Migrazioni e modelli `Community` (`app/Models/`): `Thread`, `Reply` (con riferimento opzionale a `stored_file_id`).
- [ ] **F1-D2** Migrazioni e modelli `Gamification`: `Badge`, `BadgeRule`, `UserBadge`, `UserEventCounter` + Seeder catalogo badge MVP.
- [ ] **F1-D3** `app/Services/Gamification/GamificationEngineService` (valutazione regole, punti atomici, streak) + unit test con eventi finti.

---

## Fase 2 — Controllers, Business Logic & Integrazione Blade (4 Track Paralleli)
*Ogni Track costruisce i propri flussi end-to-end in `app/Http/Controllers/<Area>/`, `routes/<area>.php` e integra i file `.blade.php` in `resources/views/<area>/`.*

### Track A — `Identity` & `Admin`
- [ ] **F2-A1** Registrazione con validazione dominio `@studenti.poliba.it` + iscrizione automatica ai corsi del proprio CdL.
- [ ] **F2-A2** Login/Logout con sessioni Redis, registrazione `AccessLog`, rate limiting, dispatch `UserLoggedIn`.
- [ ] **F2-A3** Profilo utente, cancellazione account GDPR (RNF-3.6) e pannello Admin (log eventi + modifica `SystemParameter`).

### Track B — `Materials`
- [ ] **F2-B1** Catalogo CdL/Corsi e iscrizione a corsi aggiuntivi (esami a scelta).
- [ ] **F2-B2** Upload transazionale materiale su Silo + rate limiting + dispatch `MaterialUploaded`.
- [ ] **F2-B3** Lista materiali per corso, filtri combinati (data, anno accademico, autore, titolo, tipologia) e download autenticato via Silo.

### Track C — `StudyPlans`
- [ ] **F2-C1** Creazione transazionale `StudyPlan` (con quiz opzionali e toggle Spaced Retrieval) + importazione/copia piani altrui.
- [ ] **F2-C2** Fruizione piano: viewer PDF (integrazione Blade + PDF.js), verifica sblocco lato server, completamento file + sblocco sequenziale + dispatch `StudyFileCompleted`.
- [ ] **F2-C3** Svolgimento quiz (MCQ + auto-verifica aperte), valutazione `<1s`, ricalcolo `next_review_date`, segnalazione errori (`QuestionReport`) + dispatch `QuizCompleted`.

### Track D — `Community` & `Gamification`
- [ ] **F2-D1** Creazione thread e risposte per corso, con allegato opzionale tramite `FileStorageContract` (errore isolato all'allegato se invalido) + sezione quesiti irrisolti.
- [ ] **F2-D2** Chiusura thread da parte dell'autore + pin risposta corretta + dispatch eventi `Community`.
- [ ] **F2-D3** Collegamento Listener in `app/Listeners/Gamification/` a tutti gli eventi di `app/Events/`, pagine profilo badge/punti, Classifica Generale e Classifica Piano di Studio.

---

## Fase 3 — Integrazione Cross-Area, Qualità & Rilascio MVP (4 Track Paralleli)

### Track A — Sicurezza & Audit
- [ ] **F3-A1** Test trasversali di autorizzazione (`app/Policies/` check su ogni area), GDPR deletion cascade, verifica log Admin.

### Track B — Performance & Storage
- [ ] **F3-B1** Benchmark e indicizzazione query di ricerca materiali (RNF-1.1 <2s), verifica pulizia file orfani su Silo e quote giornaliere.

### Track C — End-to-End Study Flow & Dashboard
- [ ] **F3-C1** Dashboard stato di apprendimento con indicatori/grafici (RF-3.4, RNF-4.3) e test di integrazione completi (upload → piano → PDF → quiz → ripasso).

### Track D — Gamification E2E & Produzione
- [ ] **F3-D1** Test E2E catena eventi → punti/badge/streak → classifiche (RNF-1.3 <2s) + verifica build immagine produzione su GHCR e deploy.

---

## Release 2 — Evoluzione Post-MVP (4 Track Paralleli)
- [x] **R2-A1** Track A (`Admin` / Cross-Area): Archiviazione corsi con sola lettura storica (RNF-2.5) via tabella 3NF `course_archives`.
- [x] **R2-B1** Track B (`Materials`): Recensioni e valutazioni dei materiali didattici (Gantt F10) via `material_reviews` + `v_material_rating_stats`.
- [x] **R2-D1** Track D (`Gamification`): Missioni giornaliere automatiche (RF-6.6) via `daily_mission_templates`, `daily_missions` e scheduler giornaliero (`Europe/Rome`).
- [x] **R2-C1** Track C (`StudyPlans`): Implementazione `AiQuizGenerator` OpenAI-compatibile dietro `QuizGeneratorInterface` (RNF-6.2) con integrazione nell'editor piano di studio.

*(Dichiarati fuori scope v1/v2: Gruppi di studio virtuali ed esercizi a indizi progressivi/Fading Scaffolding.)*

---

## Release 3 — Bug Fixing & UI (4 Track Paralleli)
- [x] **R3-A1** Track A (`Identity` & `Admin` / Cross-Area): dati e privacy, limiti dei parametri, ricerca corsi admin, Docker e scheduler, UI condivisa (tema scuro, pagine di errore, menu, pagina `Piani di studio`).
- [x] **R3-B1** Track B (`Materials`): ricerca, download, recensioni, conteggi e caricamento dei materiali.
- [x] **R3-C1** Track C (`StudyPlans`): editor, quiz, ripassi e dashboard dei piani.
- [x] **R3-D1** Track D (`Community` & `Gamification`): discussioni e allegati, punti una sola volta per contenuto (ADR-010), missioni e classifiche.
- [x] **R3-D2** Track D (`Gamification`): badge come spille smaltate in 3D, bacheca, profilo, classifica e avviso di sblocco (ADR-011).
- [x] **R3-A2** Track A (Cross-Area): secondo giro di miglioramenti della UI condivisa e bug fixing.
- [x] **R3-A3** Track A (Cross-Area): terzo giro di bug fixing e UI (ripassi a giornata, ricerca, schede dei corsi, sessioni dopo il cambio password, missione del quiz, classifiche).
- [x] **R3-A4** Track A (Cross-Area): quarto giro, estetica di tutto il sito: ogni corso è un quaderno con colore e disegno propri (ADR-013), dashboard con calendario dei ripassi, home, accesso, guida e pannello admin.
- [x] **R3-A5** Track A (Cross-Area): quinto giro, rifinitura dell'interfaccia: righe interamente cliccabili con risposta alla pressione, aree da toccare più grandi, cifre allineate, icone e pannelli che si aprono con gradualità, segnale di attesa sui pulsanti.
- [x] **R3-A6** Track A (Cross-Area): sesto giro, grafica e layout: copertine più realistiche, un quaderno anche per le sezioni del sito, barra di navigazione e filtri richiudibili su telefono, voto del quiz cerchiato a penna, stati vuoti disegnati, email e anteprima dei link con la grafica del sito.
- [x] **R3-A7** Track A (Cross-Area): settimo giro: badge come medaglie 3D da girare con le dita in bacheca, profilo e home, con nome dello studente e data incisi sul retro (ADR-014); testo degli studenti salvato come scritto, tag HTML compresi (ADR-015); alla registrazione un modulo sbagliato non blocca più l'email per 30 minuti (ADR-016); formato dell'email controllato anche dal browser.
- [x] **R3-A8** Track A (Cross-Area): ottavo giro: un video tutorial in ogni sezione, con voce, sottotitoli, capitoli e testo, girato sul sito vero con dati inventati e rigirabile con un comando quando una pagina cambia (ADR-017).
- [x] **R3-A9** Track A (Cross-Area): protezione dei moduli: quiz lunghi accettati al primo invio, più schede aperte senza perdere il testo, doppio invio contemporaneo bloccato, vecchia sessione non più valida dopo l'uscita (ADR-018).
- [x] **R3-A10** Track A (Cross-Area): decimo giro: il testo scritto e non inviato si ritrova dopo una sessione scaduta, una pagina di errore o la rete caduta (ADR-019), nei piani c'è sempre il passo successivo, si passa da un ripasso all'altro senza tornare alla dashboard, menu a tendina letti per intero dai lettori di schermo, corretti anche moduli più larghi del telefono, menu laterale sui portatili, contrasto elevato di Windows e file non PDF nei piani.
- [x] **R3-A11** Track A (Cross-Area): undicesimo giro: le ricerche trovano le parole in qualsiasi ordine e senza guardare gli accenti (ADR-020); dal telefono i PDF dei piani si aprono interi in una scheda propria, e il collegamento al file non scade più mentre si legge; toccare un campo non ingrandisce più la pagina sugli iPhone, e la registrazione si compila da sola con i dati del browser.
- [x] **R3-A12** Track A (Cross-Area): dodicesimo giro: nell'editor dei piani Invio non salva più un piano a metà, e un passaggio o una domanda tolti per sbaglio si rimettono al loro posto con Ripristina, anche dopo una bozza AI; provata la prima installazione da zero, dalla registrazione al primo badge.
- [x] **R3-A13** Track A (Cross-Area): tredicesimo giro, il sito su un server: accesa per la prima volta l'immagine di produzione; dietro HTTPS le pagine tengono grafica e accesso, i link nelle email portano solo al sito vero, la password admin di esempio viene rifiutata (ADR-021) e il README dice che cosa impostare.
- [x] **R3-A14** Track A (Cross-Area): quattordicesimo giro, le scelte del team: chi ha scritto un piano può correggere le domande dei suoi quiz, senza toccare i risultati già dati (ADR-022); i limiti di richieste contano per account e non più per indirizzo IP, così un'aula intera può iscriversi insieme (ADR-023); nei piani di studio entrano solo PDF (ADR-024).
- [x] **R3-A15** Track A (Cross-Area): quindicesimo giro, due segnalazioni del team sui piani: la pagina salvata non può superare quelle vere del PDF, contate dal server; un file si completa solo all'ultima pagina e il suo quiz si apre dopo (ADR-025).
- [x] **R3-A16** Track A (Cross-Area): sedicesimo giro: il tutorial guidato illumina un elemento alla volta e va avanti solo quando lo si usa davvero (ADR-026); i materiali si caricano anche da Piani di studio e dall'editor del piano, con lo stesso modulo, e lo stesso file non entra due volte nello stesso corso (ADR-027); accesso, Nuova discussione e altre schermate usano tutta la larghezza e restano allineate.
- [x] **R3-A17** Track A (Cross-Area): diciassettesimo giro, le richieste del team: un video di presentazione di due minuti nella home, nell'accesso e nella registrazione (ADR-017); la bozza AI dei quiz legge il testo del PDF e segue regole precise su come si scrive una buona domanda, con il nuovo modello predefinito (ADR-028).
