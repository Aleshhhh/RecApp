# RecApp — Coding Standards & Best Practices

## 1. PHP 8.4 & Laravel 13
- `declare(strict_types=1);` obbligatorio in cima a ogni file PHP.
- Tipizzazione completa su parametri, proprietà e tipi di ritorno. Preferire `readonly` DTOs e PHP Backed Enums in `app/Enums/`.
- **Struttura standard Laravel:**
  - **Controllers (`app/Http/Controllers/<Area>/`):** sottili; ricevono un `FormRequest`, invocano un `Service`, restituiscono `View`, `RedirectResponse` o `JsonResponse`. Mai business logic o query complesse nei controller.
  - **Services (`app/Services/<Area>/`):** contengono tutta la business logic, le transazioni DB e il dispatch degli eventi.
  - **Models (`app/Models/`):** solo relazioni, scope, cast e metodi strettamente legati allo stato del modello.
  - **Providers (`app/Providers/`):** mantenere solo `AppServiceProvider.php`; aggiungere altri provider solo se strettamente necessario.
- **Eloquent:**
  - Disabilitare lazy loading in ambiente `local`/`testing` (`Model::preventLazyLoading(! app()->isProduction())`) per catturare subito query N+1.
  - Usare sempre `$fillable` esplicito (mai `$guarded = []` su modelli esposti a input utente).
  - Usare `casts()` method (stile Laravel 11+) per Enum, date e JSON.
- **Validazione & Autorizzazione:**
  - Ogni endpoint mutante usa una classe `FormRequest` in `app/Http/Requests/<Area>/`.
  - Ogni risorsa protetta usa una `Policy` in `app/Policies/` (es. solo l'autore può chiudere un thread, solo gli iscritti vedono i materiali del corso).
- **Configurazione:** mai leggere `env()` fuori dai file `config/*.php`. I parametri di business (soglia 75%, max upload MB, punti bonus streak, quota giornaliera) si leggono da `SystemParameterContract` (con cache Redis invalidata su modifica Admin).

## 2. Sicurezza & Upload File (RNF-2, RNF-3)
- Validare estensione **e** MIME type reale (magic bytes) per `PDF, DOCX, PPTX, PNG, JPG`.
- Rinominare sempre i file salvati su Silo con UUID (mai fidarsi del nome file originale nel path S3; salvare `original_name` sanitizzato nel DB).
- Non servire mai file caricati da directory pubbliche statiche: usare URL firmati temporanei (presigned URL Silo) o streaming autenticato dal controller dopo verifica Policy/sblocco.
- Rate limiting esplicito (`RateLimiter`) su login, registrazione, upload materiali e segnalazioni.
- Protezione GDPR (RNF-3.6): la cancellazione account deve eliminare o anonimizzare i dati personali in modo atomico e tracciato.

## 3. Blade Integration Standards
- Ogni vista usa la notazione standard Laravel per area: `view('materials.index', [...])`, `view('study-plans.show', [...])`.
- Usare sempre rotte nominate con prefisso dell'area: `route('materials.store')`, `route('study-plans.show', $plan)`, definite nel relativo file `routes/<area>.php`.
- Mai fare query Eloquent dentro i file `.blade.php`.
- Tutti i form mutanti includono `@csrf` e `@method(...)`.
- Tutti i testi mostrati all'utente devono essere in **italiano** (preferibilmente via helper `__('...')` o stringhe italiane coerenti).

## 4. Database & Migrazioni
- Migrazioni nella cartella standard `database/migrations/`.
- Nomi tabelle al plurale `snake_case`, chiavi primarie `id`, foreign keys con vincoli espliciti (`constrained()->cascadeOnDelete()` o `restrictOnDelete()` secondo semantica).
- Indici obbligatori su tutte le foreign key, campi di filtro/ricerca (`academic_year`, `type`, `created_at`) e classifiche (`total_points`).
- **Mai modificare una migration già mergiata su `main`.**

## 5. Testing (Pest) & Analisi Statica (Cross-Platform)
- Ogni push su `track/*` deve superare `node scripts/dev.mjs check`, che esegue dentro Docker:
  1. `node scripts/dev.mjs lint` → Laravel Pint (preset `laravel`) con 0 errori.
  2. `node scripts/dev.mjs stan` → PHPStan + Larastan (livello minimo **5**, target **6**).
  3. `node scripts/dev.mjs test` → Pest con 100% test verdi.
- Copertura minima richiesta per ogni feature:
  - Happy path completo.
  - Accesso non autenticato / non autorizzato (401/403).
  - Errori di validazione (422) e casi limite (es. file bloccato, thread chiuso, email non `@studenti.poliba.it`).
  - Verifica eventi emessi (`Event::fake()`) e rollback transazionale in caso di errore.

## 6. Convenzioni Git & Cross-OS (Linux + Windows)
- Fine riga obbligatoriamente **LF** (imposto da `.gitattributes` e `.editorconfig`). Su Windows impostare `git config --global core.autocrlf input`.
- **4 Branch fissi permanenti:** `track/identity-admin`, `track/materials`, `track/study-plans`, `track/community-gamification`. Non creare branch nuovi per ogni task.
- **Auto-merge:** il push su un branch `track/*` attiva GitHub Actions; se tutti i check (`Pint`, `PHPStan`, `Pest`) sono verdi, il workflow fa automaticamente il merge su `main` e aggiorna l'immagine su GHCR.
- **Allineamento:** prima di iniziare ogni nuovo step, eseguire `git fetch origin && git merge origin/main`.
- Commit (Conventional Commits): `feat(materials): add S3 upload validation and daily quota check`.
