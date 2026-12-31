# RecApp

Piattaforma web di apprendimento attivo per gli studenti del **Politecnico di Bari** (`@studenti.poliba.it`), costruita con **Laravel 13 (PHP 8.4)**, **Blade**, **Tailwind CSS v4 + SCSS**, **Alpine.js**, **PostgreSQL 17**, **Redis 7** e **Silo** (storage S3-compatibile).

---

## Demo online

**<https://recapp.alecloud.engineer>** (raggiungibile dall'Italia)

| Account | Email | Password |
|---|---|---|
| Studente demo | `marco.rossi@studenti.poliba.it` | `Password2026!` |

I dati della demo possono essere azzerati in qualsiasi momento: non caricare file personali. Come è installata: [`docs/deploy-demo.md`](docs/deploy-demo.md).

---

## Prerequisiti

- **Docker** e **Docker Compose v2** (`docker compose`)
- **Node.js 20+** (opzionale, per usare il task runner cross-platform `scripts/dev.mjs` su Linux e Windows)

---

## Avvio rapido con Docker Compose (plug-and-play, consigliato)

Lo stack completo è definito in [`compose.yml`](compose.yml) e include i container one-shot `silo-init` e `app-init`, che eseguono automaticamente tutto il bootstrap iniziale (creazione bucket S3, `composer install`, `npm ci`, `npm run build`, generazione `APP_KEY`, `config:clear` e `php artisan migrate --seed`).

### Comando `docker compose` ideale

```bash
cp .env.example .env
docker compose up -d
```

Al termine di `recapp-init` (puoi seguirlo con `docker compose logs -f app-init`), l'applicazione è subito pronta su **`http://localhost:8080`** con tutti i servizi (`app`, `nginx`, `queue`, `scheduler`, `postgres`, `redis`, `silo`, `mailpit`) attivi e sani. Le email di sviluppo (conferma registrazione, recupero password) si leggono su **`http://localhost:8025`**.

> Su Linux, se il tuo utente ha UID/GID diverso da `1000`, compila l'immagine con i tuoi ID per evitare problemi di permessi:
> ```bash
> WWWUSER=$(id -u) WWWGROUP=$(id -g) docker compose up -d --build
> ```

In alternativa puoi continuare a usare il task runner del repository:

```bash
node scripts/dev.mjs up
```

### 3. Arresto e pulizia

```bash
# Ferma i container mantenendo i dati di Postgres e Silo
docker compose down

# Reset completo (elimina anche i volumi pgdata e silodata)
docker compose down -v
```

---

## Avvio manuale con `docker run` (senza Docker Compose)

Poiché RecApp utilizza PostgreSQL 17, Redis 7 e Silo S3, i container vanno collegati alla stessa rete Docker (`recapp-net`) con i nomi host attesi da `.env.example` (`postgres`, `redis`, `silo`).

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

# Silo (S3-compatibile) + creazione bucket recapp-files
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

### 2. Build immagine PHP dell'app

```bash
docker build \
  --target dev \
  --build-arg WWWUSER=$(id -u) \
  --build-arg WWWGROUP=$(id -g) \
  -t recapp-app:dev \
  -f docker/php/Dockerfile .
```

### 3. Comando `docker run` ideale per l'applicazione

**Opzione A — Stack fedele alla produzione (PHP-FPM + Nginx sulla porta `8080`):**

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

**Opzione B — Singolo container app in sviluppo rapido (senza Nginx, via `artisan serve` su `8080`):**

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

### 4. Inizializzazione database e asset nel container `app`

```bash
docker exec -it app sh -c "composer install && npm ci && npm run build && php artisan key:generate && php artisan migrate --seed && php artisan config:clear"
```

---

## Su un server

GitHub Actions costruisce a ogni push l'immagine di produzione `ghcr.io/aleshhhh/recapp:latest`: codice, librerie, CSS e JS sono già dentro e non si monta nessuna cartella. `compose.yml` serve solo a sviluppare: apre le porte di PostgreSQL, Redis e Silo con le password scritte in `.env.example`, quindi non va acceso su una macchina raggiungibile da Internet. Un file Compose per il server non c'è ancora (`ROADMAP.md`, F3-D1).

Che cosa cambiare rispetto a `.env.example` ([ADR-021](docs/adr/ADR-021-a-server-knows-its-own-address.md)):

| Variabile | Sul server |
|---|---|
| `APP_ENV`, `APP_DEBUG` | `production` e `false` |
| `APP_KEY` | una chiave nuova: `php artisan key:generate --show` |
| `APP_URL` | l'indirizzo vero, con `https://`. Il sito risponde solo a questo nome e ai suoi sottodomini, agli altri dà errore 400 |
| `TRUSTED_PROXIES` | chi gestisce HTTPS davanti a Nginx (Caddy, Traefik, un bilanciatore): il suo indirizzo IP, o `private_ranges` se è nella stessa rete Docker. Se manca, le pagine chiedono CSS e JS in `http`, il browser li blocca, e nel registro degli accessi tutti gli studenti hanno lo stesso indirizzo |
| `AWS_PUBLIC_ENDPOINT` | l'indirizzo `https://` da cui i browser raggiungono Silo: i PDF si aprono da lì |
| `DB_PASSWORD`, `AWS_SECRET_ACCESS_KEY`, `RECAPP_ADMIN_PASSWORD` | password nuove. Con quella di esempio l'account admin non viene creato |
| `MAIL_*` | un server SMTP vero: Mailpit non consegna le email |
| `AI_QUIZ_ENABLED`, `AI_QUIZ_API_KEY`, `AI_QUIZ_MODEL` | facoltative: `true`, la chiave di un servizio compatibile con le API di OpenAI e il nome del modello. Accendono «Genera bozza con AI» nell'editor dei piani, che manda al servizio il testo del PDF scelto ([ADR-028](docs/adr/ADR-028-ai-quizzes-read-the-pdf.md)) |

- **Primo avvio e aggiornamenti:** `php artisan migrate --force --seed` nel container dell'applicazione.
- **Missioni di mezzanotte e pulizie:** un secondo container della stessa immagine con `php artisan schedule:work`.
- **Nginx:** usa `docker/nginx/default.conf`, raggiunge l'applicazione con il nome `app` e gli serve la cartella `public/` della stessa versione dell'immagine. Se la passi con un volume Docker, svuotalo a ogni aggiornamento, altrimenti restano CSS e JS vecchi.

---

## Porte e servizi

| Servizio | URL / Porta | Note |
|---|---|---|
| **RecApp Web (Nginx)** | `http://localhost:8080` | Applicazione Laravel principale |
| **PostgreSQL 17** | `localhost:5432` | DB `recapp`, utente `recapp`, password `secret` |
| **Redis 7** | `localhost:6379` | Cache, sessioni e code |
| **Silo S3 API** | `http://localhost:9000` | Bucket `recapp-files` |
| **Silo Console** | `http://localhost:9001` | Utente `recapp_silo`, password `recapp_silo_secret` |

---

## Credenziali di default

Dopo `php artisan migrate --seed` (`AdminUserSeeder` + `.env.example`):

- **Amministratore:**
  - **Email:** `admin@poliba.it`
  - **Password:** `ChangeMeRecApp2026!`
- **Studente:** registra un nuovo account da `http://localhost:8080/register` usando una mail istituzionale `@studenti.poliba.it`.

---

## Comandi di sviluppo e qualità

Tutti i comandi PHP, Artisan, Vite, Pint, PHPStan e Pest vanno eseguiti nel container tramite `scripts/dev.mjs`:

```bash
node scripts/dev.mjs build       # Build produzione asset Vite (CSS/JS/font)
node scripts/dev.mjs lint        # Verifica stile codice (Laravel Pint)
node scripts/dev.mjs lint-fix    # Formatta codice con Pint
node scripts/dev.mjs stan        # Analisi statica (PHPStan / Larastan)
node scripts/dev.mjs test        # Test suite Pest in parallelo
node scripts/dev.mjs check       # Checklist completa: Pint + PHPStan + Pest
node scripts/dev.mjs artisan ... # Qualsiasi comando php artisan nel container
```

---

## Troubleshooting rapido

- **`Database file at path [/var/www/html/database/database.sqlite] does not exist`:** stai eseguendo l'app con `DB_CONNECTION=sqlite` (o senza `.env` copiato da `.env.example`). Copia `.env.example` in `.env`, avvia lo stack Docker (`docker compose up -d`) e lancia `node scripts/dev.mjs artisan config:clear`, poi accedi su `http://localhost:8080`.
- **Pagine senza stile o con lo stile vecchio dopo un `git pull`:** `docker compose up -d` applica le nuove migrazioni e ricompila CSS e JS se `resources/` è cambiata, `docker compose restart nginx queue` ricarica la configurazione di Nginx e il codice della coda. Per ricompilare a mano: `node scripts/dev.mjs build`.
- **`pdfinfo: not found` aprendo un piano di studio:** l'immagine Docker è più vecchia del codice. `node scripts/dev.mjs up` la ricostruisce.
- **Errori di permessi su `storage/`, `vendor/` o `public/build/` su Linux:** avvia la build passando `WWWUSER=$(id -u) WWWGROUP=$(id -g) docker compose up -d --build`.

---

## Documentazione del progetto

- [`ARCHITECTURE.md`](ARCHITECTURE.md) — Struttura Laravel, domini, eventi e integrazione Blade
- [`CODING_STANDARDS.md`](CODING_STANDARDS.md) — Convenzioni PHP 8.4, Laravel 13, Pest e Git
- [`ROADMAP.md`](ROADMAP.md) & [`PROJECT_STATE.md`](PROJECT_STATE.md) — Stato avanzamento fasi e track
- [`PRODUCT.md`](PRODUCT.md) & [`GLOSSARY.md`](GLOSSARY.md) — Requisiti di prodotto e glossario dominio
