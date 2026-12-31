# RecApp

Piattaforma web collaborativa per l'apprendimento attivo rivolta agli studenti del **Politecnico di Bari** (`@studenti.poliba.it`), sviluppata con **Laravel 13 (PHP 8.4)**, **Blade**, **Tailwind CSS v4 + SCSS**, **Alpine.js**, **PostgreSQL 17**, **Redis 7** e **Silo** (object storage S3-compatibile).

---

## Indice

- [Panoramica del progetto](#panoramica-del-progetto)
- [Architettura e stack tecnologico](#architettura-e-stack-tecnologico)
- [Ambiente dimostrativo online](#ambiente-dimostrativo-online)
- [Prerequisiti](#prerequisiti)
- [Avvio rapido con Docker Compose](#avvio-rapido-con-docker-compose)
- [Avvio manuale con Docker](#avvio-manuale-con-docker)
- [Configurazione per ambiente di produzione](#configurazione-per-ambiente-di-produzione)
- [Riepilogo dei servizi e delle porte](#riepilogo-dei-servizi-e-delle-porte)
- [Credenziali predefinite](#credenziali-predefinite)
- [Comandi di sviluppo e verifica della qualità](#comandi-di-sviluppo-e-verifica-della-qualità)
- [Risoluzione dei problemi comuni](#risoluzione-dei-problemi-comuni)
- [Documentazione del progetto](#documentazione-del-progetto)

---

## Panoramica del progetto

**RecApp** supporta la preparazione degli esami universitari trasformando la consultazione passiva di appunti e dispense condivise in un percorso strutturato e verificabile. L'applicazione è organizzata in sei aree funzionali principali:

- **Identità, autenticazione e conformità GDPR (`Identity`):** registrazione riservata agli indirizzi istituzionali `@studenti.poliba.it` con verifica email tramite token firmati, iscrizione automatica agli insegnamenti del proprio Corso di Laurea (con possibilità di aggiungere insegnamenti a scelta), autenticazione mediante sessioni server-side su Redis, registrazione degli accessi e cancellazione autonoma dell'account con anonimizzazione atomica dei contributi.
- **Catalogo insegnamenti e materiali didattici (`Materials`):** caricamento e condivisione di appunti, dispense, mappe concettuali ed esercizi svolti (`PDF`, `DOCX`, `PPTX`, `PNG`, `JPG`) con validazione lato server (MIME reale, *magic bytes*, limite di dimensione, quota giornaliera e deduplicazione per insegnamento), ricerca multifiltro indipendente dall'ordine dei termini e dagli accenti, recensioni dei materiali e download protetto tramite URL firmati temporanei su storage S3-compatibile.
- **Piani di studio, quiz e Spaced Retrieval (`StudyPlans`):** creazione, modifica e clonazione di piani di studio sequenziali basati su documenti PDF, tracciamento della lettura con sblocco progressivo controllato lato server sul numero reale di pagine, quiz a risposta multipla e aperta (con supporto opzionale alla generazione di bozze tramite AI a partire dal testo del PDF), segnalazione di errori nelle domande, pianificazione deterministica dei ripassi (*Spaced Retrieval*) e dashboard di apprendimento con calendario.
- **Community di corso (`Community`):** spazio di domande e risposte suddiviso per insegnamento, allegati opzionali validati in modo isolato, filtro dei quesiti irrisolti, chiusura della discussione da parte dell'autore ed evidenziazione della risposta risolutiva.
- **Gamification (`Gamification`):** motore di punteggio interamente lato server con meccanismi anti-abuso, serie di accessi consecutivi (*streak* su fuso orario `Europe/Rome`), missioni giornaliere automatiche, badge tridimensionali interattivi, classifica generale e classifiche dedicate ai singoli piani di studio.
- **Amministrazione e audit (`Admin`):** gestione dinamica dei parametri di sistema, consultazione dei log di accesso e di evento, manutenzione del catalogo didattico e archiviazione storica in sola lettura degli insegnamenti.

---

## Architettura e stack tecnologico

Il sistema adotta un'architettura monolitica modulare conforme alla struttura standard di **Laravel 13**, organizzata per aree di dominio con separazione netta tra `Controller`, `FormRequest`, `Policy`, `Service`, `Contract` e `Domain Event`. Le regole critiche di business (validazione file, sblocco sequenziale, punteggi, badge, *streak* e controlli di autorizzazione) sono applicate esclusivamente lato server, secondo un approccio *fail-fast*.

| Componente | Tecnologia | Ruolo nel sistema |
| :--- | :--- | :--- |
| **Backend** | PHP 8.4, Laravel 13 | Logica applicativa, autorizzazioni, eventi di dominio, scheduler e code |
| **Frontend** | Blade, Tailwind CSS v4, SCSS, Alpine.js, Three.js, Vite 8 | Interfaccia server-rendered, interazioni client leggere e badge 3D |
| **Database** | PostgreSQL 17 | Persistenza relazionale dei dati applicativi e di audit |
| **Cache e sessioni** | Redis 7 | Gestione sessioni utente, caching e code di elaborazione asincrona |
| **Object storage** | Silo (S3-compatibile) | Archiviazione sicura dei materiali didattici e degli allegati |
| **Web server** | Nginx 1.27 | Reverse proxy verso PHP-FPM e distribuzione degli asset statici |
| **Posta in sviluppo** | Mailpit | Server SMTP locale e interfaccia web per le email di test |
| **Qualità del codice** | Laravel Pint, PHPStan / Larastan, Pest | Stile del codice, analisi statica e suite di test automatizzati |

---

## Ambiente dimostrativo online

È disponibile un'istanza dimostrativa pubblica raggiungibile dall'Italia al seguente indirizzo:

**<https://recapp.alecloud.engineer>**

| Profilo | Email | Password |
| :--- | :--- | :--- |
| Studente demo | `marco.rossi@studenti.poliba.it` | `Password2026!` |

> **Avvertenza:** i dati presenti nell'ambiente dimostrativo possono essere ripristinati in qualsiasi momento; si raccomanda di non caricare documenti personali o riservati. Le specifiche di installazione e manutenzione della demo sono riportate in [`docs/deploy-demo.md`](docs/deploy-demo.md).

---

## Prerequisiti

Per l'esecuzione locale del progetto sono richiesti:

- **Docker** e **Docker Compose v2** (`docker compose`)
- **Node.js 20+** *(opzionale, necessario unicamente per utilizzare il task runner multipiattaforma [`scripts/dev.mjs`](scripts/dev.mjs) su Linux e Windows)*

---

## Avvio rapido con Docker Compose

Lo stack completo di sviluppo è definito in [`compose.yml`](compose.yml) e comprende i container di inizializzazione one-shot `silo-init` e `app-init`, che automatizzano integralmente la predisposizione dell'ambiente (creazione del bucket S3, `composer install`, `npm ci`, `npm run build`, generazione di `APP_KEY`, pulizia delle cache di configurazione e viste, esecuzione di `php artisan migrate --force --seed`).

### 1. Avvio dello stack

```bash
cp .env.example .env
docker compose up -d
```

È possibile monitorare l'avanzamento dell'inizializzazione con `docker compose logs -f app-init`. Al termine del container `recapp-init`, l'applicazione è accessibile all'indirizzo **`http://localhost:8080`** con tutti i servizi (`app`, `nginx`, `queue`, `scheduler`, `postgres`, `redis`, `silo`, `mailpit`) operativi. Le email generate in ambiente di sviluppo (verifica della registrazione, recupero password) sono consultabili tramite Mailpit su **`http://localhost:8025`**.

> **Nota per sistemi Linux:** qualora l'utente host abbia `UID` o `GID` diversi da `1000`, è consigliabile compilare l'immagine passando gli identificativi locali per prevenire conflitti di permessi sui file montati:
>
> ```bash
> WWWUSER=$(id -u) WWWGROUP=$(id -g) docker compose up -d --build
> ```

In alternativa, l'avvio può essere eseguito tramite il task runner del repository:

```bash
node scripts/dev.mjs up
```

### 2. Arresto e ripristino dell'ambiente

```bash
# Arresta i container preservando i volumi di PostgreSQL e Silo
docker compose down

# Ripristino completo (elimina anche i volumi pgdata e silodata)
docker compose down -v
```

---

## Avvio manuale con Docker

Qualora si desideri avviare lo stack senza Docker Compose, i container di PostgreSQL 17, Redis 7, Silo S3 e dell'applicazione devono condividere la medesima rete Docker (`recapp-net`) e adottare i nomi host configurati in `.env.example` (`postgres`, `redis`, `silo`).

### 1. Rete, volumi e servizi infrastrutturali

```bash
cp .env.example .env

docker network create recapp-net
docker volume create recapp-pgdata
docker volume create recapp-silodata

# PostgreSQL 17
docker run -d \
  --name postgres \
  --network recapp-net \
  -p 5432:5432 \
  -e POSTGRES_DB=recapp \
  -e POSTGRES_USER=recapp \
  -e POSTGRES_PASSWORD=secret \
  -v recapp-pgdata:/var/lib/postgresql/data \
  -v "$(pwd)/docker/postgres/init-test-db.sql:/docker-entrypoint-initdb.d/01-init-test-db.sql:ro" \
  postgres:17-alpine

# Redis 7
docker run -d \
  --name redis \
  --network recapp-net \
  -p 6379:6379 \
  redis:7-alpine

# Silo (S3-compatibile) e creazione del bucket recapp-files
docker run -d \
  --name silo \
  --network recapp-net \
  -p 9000:9000 \
  -p 9001:9001 \
  -e MINIO_ROOT_USER=recapp_silo \
  -e MINIO_ROOT_PASSWORD=recapp_silo_secret \
  -v recapp-silodata:/data \
  pgsty/silo:RELEASE.2026-12-16T00-00-00Z server /data --console-address ":9001"

docker run --rm \
  --network recapp-net \
  --entrypoint /bin/sh \
  pgsty/mc:latest -c "mc alias set local http://silo:9000 recapp_silo recapp_silo_secret && mc mb --ignore-existing local/recapp-files"
```

### 2. Build dell'immagine PHP dell'applicazione

```bash
docker build \
  --target dev \
  --build-arg WWWUSER=$(id -u) \
  --build-arg WWWGROUP=$(id -g) \
  -t recapp-app:dev \
  -f docker/php/Dockerfile .
```

### 3. Avvio del container applicativo

**Opzione A — Stack equivalente all'ambiente di produzione (PHP-FPM + Nginx su porta `8080`):**

```bash
# Container PHP-FPM
docker run -d \
  --name app \
  --network recapp-net \
  --env-file .env \
  -v "$(pwd):/var/www/html" \
  -w /var/www/html \
  recapp-app:dev

# Container Nginx (espone http://localhost:8080)
docker run -d \
  --name recapp-nginx \
  --network recapp-net \
  -p 8080:80 \
  -v "$(pwd):/var/www/html:ro" \
  -v "$(pwd)/docker/nginx/default.conf:/etc/nginx/conf.d/default.conf:ro" \
  nginx:1.27-alpine
```

**Opzione B — Singolo container in modalità di sviluppo rapido (senza Nginx, tramite `artisan serve` su porta `8080`):**

```bash
docker run --rm -it \
  --name app \
  --network recapp-net \
  --env-file .env \
  -p 8080:8080 \
  -v "$(pwd):/var/www/html" \
  -w /var/www/html \
  recapp-app:dev \
  php artisan serve --host=0.0.0.0 --port=8080
```

### 4. Inizializzazione del database e compilazione degli asset

```bash
docker exec -it app sh -c "composer install && npm ci && npm run build && php artisan key:generate && php artisan migrate --seed && php artisan config:clear"
```

---

## Configurazione per ambiente di produzione

A ogni aggiornamento del branch principale, la pipeline GitHub Actions compila e pubblica su GitHub Container Registry l'immagine di produzione `ghcr.io/aleshhhh/recapp:latest`, che include già codice sorgente, dipendenze e asset frontend precompilati senza richiedere volumi di bind mount applicativi.

Il file [`compose.yml`](compose.yml) è destinato esclusivamente allo sviluppo locale: espone le porte di PostgreSQL, Redis e Silo con le credenziali predefinite di `.env.example` e non deve essere impiegato su macchine raggiungibili da Internet. Per un esempio di configurazione server dietro reverse proxy TLS si faccia riferimento a [`compose.demo.yml`](compose.demo.yml) e [`docs/deploy-demo.md`](docs/deploy-demo.md).

Di seguito sono riepilogate le variabili di ambiente da adeguare rispetto a `.env.example` (si veda [`ADR-021`](docs/adr/ADR-021-a-server-knows-its-own-address.md)):

| Variabile | Configurazione richiesta in produzione |
| :--- | :--- |
| `APP_ENV`, `APP_DEBUG` | Impostare rispettivamente a `production` e `false`. |
| `APP_KEY` | Generare una chiave univoca tramite `php artisan key:generate --show`. |
| `APP_URL` | Indirizzo pubblico canonico con schema `https://`. L'applicazione accetta richieste solo per l'host dichiarato e i relativi sottodomini, restituendo HTTP `400` in caso contrario. |
| `TRUSTED_PROXIES` | Indirizzo IP del reverse proxy TLS posto davanti a Nginx (es. Caddy, Traefik o load balancer), oppure `private_ranges` se attestato sulla stessa rete Docker. In sua assenza gli asset vengono richiesti in `http` (bloccati dal browser) e i log di accesso registrano l'IP del proxy anziché quello del client. |
| `AWS_PUBLIC_ENDPOINT` | Endpoint pubblico `https://` da cui i browser raggiungono Silo per l'apertura e il download dei documenti PDF tramite URL firmati. |
| `DB_PASSWORD`, `AWS_SECRET_ACCESS_KEY`, `RECAPP_ADMIN_PASSWORD` | Credenziali robuste e dedicate. In ambiente di produzione la password amministratore di esempio viene rifiutata dal seeder. |
| `MAIL_*` | Parametri di un server SMTP reale (Mailpit è destinato al solo sviluppo locale). |
| `AI_QUIZ_ENABLED`, `AI_QUIZ_API_KEY`, `AI_QUIZ_MODEL` | *Opzionali:* impostando `AI_QUIZ_ENABLED=true` insieme alla chiave API di un provider compatibile con OpenAI e al nome del modello, si abilita la funzione «Genera bozza con AI» nell'editor dei piani di studio, che invia al provider esterno il testo estratto dal PDF selezionato ([`ADR-028`](docs/adr/ADR-028-ai-quizzes-read-the-pdf.md)). |

Note operative di esercizio:

- **Primo avvio e aggiornamenti:** eseguire `php artisan migrate --force --seed` all'interno del container applicativo.
- **Attività pianificate e code:** affiancare al container applicativo un'istanza basata sulla stessa immagine con `php artisan schedule:work` (per l'assegnazione delle missioni giornaliere a mezzanotte e le pulizie programmate) e, ove previsto, un worker `php artisan queue:work`.
- **Nginx e asset statici:** utilizzare [`docker/nginx/default.conf`](docker/nginx/default.conf) verso il servizio PHP-FPM `app`, servendo la directory `public/` allineata alla medesima versione dell'immagine (o utilizzare direttamente il target `web` definito in [`docker/php/Dockerfile`](docker/php/Dockerfile)). Qualora `public/` venga montata tramite volume Docker, è necessario svuotarla a ogni rilascio per evitare la persistenza di file CSS/JS obsoleti.

---

## Riepilogo dei servizi e delle porte

| Servizio | Indirizzo / Porta | Descrizione |
| :--- | :--- | :--- |
| **RecApp Web (Nginx)** | `http://localhost:8080` | Applicazione web Laravel principale |
| **Mailpit (Web UI / SMTP)** | `http://localhost:8025` / `localhost:1025` | Intercettazione e consultazione delle email in sviluppo |
| **PostgreSQL 17** | `localhost:5432` | Database `recapp`, utente `recapp`, password `secret` |
| **Redis 7** | `localhost:6379` | Cache applicativa, sessioni e code |
| **Silo S3 API** | `http://localhost:9000` | Endpoint S3-compatibile (bucket `recapp-files`) |
| **Silo Console** | `http://localhost:9001` | Console web S3 (utente `recapp_silo`, password `recapp_silo_secret`) |

---

## Credenziali predefinite

In ambiente locale, al termine del seeding (`php artisan migrate --seed`, mediante `AdminUserSeeder` e `.env.example`), sono disponibili le seguenti modalità di accesso:

- **Account amministratore:**
  - **Email:** `admin@poliba.it`
  - **Password:** `ChangeMeRecApp2026!`
- **Account studente:** è possibile registrare un nuovo profilo da `http://localhost:8080/register` utilizzando un indirizzo istituzionale `@studenti.poliba.it`. Il collegamento di verifica inviato dal sistema è reperibile nell'interfaccia Mailpit su `http://localhost:8025`.

---

## Comandi di sviluppo e verifica della qualità

Tutti i comandi relativi a PHP, Artisan, Vite, Laravel Pint, PHPStan e Pest vengono eseguiti all'interno del container Docker mediante il task runner [`scripts/dev.mjs`](scripts/dev.mjs):

```bash
node scripts/dev.mjs build       # Compilazione di produzione degli asset Vite (CSS/JS/font)
node scripts/dev.mjs lint        # Verifica dello stile del codice (Laravel Pint)
node scripts/dev.mjs lint-fix    # Formattazione automatica del codice (Laravel Pint)
node scripts/dev.mjs stan        # Analisi statica del codice (PHPStan / Larastan)
node scripts/dev.mjs test        # Esecuzione parallela della suite di test Pest
node scripts/dev.mjs check       # Verifica completa: Pint + PHPStan + Pest
node scripts/dev.mjs artisan ... # Esecuzione di un comando php artisan nel container
```

---

## Risoluzione dei problemi comuni

- **`Database file at path [/var/www/html/database/database.sqlite] does not exist`:** l'applicazione risulta configurata con `DB_CONNECTION=sqlite` oppure il file `.env` non è stato copiato da `.env.example`. Copiare `.env.example` in `.env`, avviare lo stack con `docker compose up -d`, eseguire `node scripts/dev.mjs artisan config:clear` e accedere a `http://localhost:8080`.
- **Pagine prive di stile o con asset non aggiornati dopo un `git pull`:** l'esecuzione di `docker compose up -d` applica automaticamente le nuove migrazioni e ricompila CSS e JS se `resources/` è stata modificata; successivamente eseguire `docker compose restart nginx queue` per ricaricare la configurazione di Nginx e il worker delle code. Per forzare la ricompilazione manuale degli asset, lanciare `node scripts/dev.mjs build`.
- **`pdfinfo: not found` all'apertura di un piano di studio:** l'immagine Docker locale non è allineata alla versione corrente del codice. Ricostruire l'immagine con `node scripts/dev.mjs up`.
- **Errori di permessi su `storage/`, `vendor/` o `public/build/` su Linux:** avviare la build specificando gli identificativi locali tramite `WWWUSER=$(id -u) WWWGROUP=$(id -g) docker compose up -d --build`.

---

## Documentazione del progetto

- [`ARCHITECTURE.md`](ARCHITECTURE.md) — Architettura del sistema, suddivisione in domini, eventi e integrazione Blade
- [`CODING_STANDARDS.md`](CODING_STANDARDS.md) — Standard di sviluppo PHP 8.4, Laravel 13, Pest e convenzioni Git
- [`PRODUCT.md`](PRODUCT.md) — Specifiche di prodotto, flussi applicativi e requisiti di accessibilità
- [`GLOSSARY.md`](GLOSSARY.md) — Glossario di dominio (mappatura tra terminologia italiana e codice inglese)
- [`GDD.md`](GDD.md) — Documento di design della gamification (punti, streak, badge e classifiche)
- [`ROADMAP.md`](ROADMAP.md) e [`PROJECT_STATE.md`](PROJECT_STATE.md) — Pianificazione delle fasi di sviluppo e stato di avanzamento
- [`docs/deploy-demo.md`](docs/deploy-demo.md) — Guida al deploy e al ripristino dell'istanza dimostrativa pubblica
- [`docs/adr/`](docs/adr/) — Registro delle Architecture Decision Records (`ADR-001` – `ADR-028`)
