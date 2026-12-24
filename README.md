# RecApp

Piattaforma web di apprendimento attivo per gli studenti del **Politecnico di Bari** (`@studenti.poliba.it`), costruita con **Laravel 13 (PHP 8.4)**, **Blade**, **Tailwind CSS v4 + SCSS**, **Alpine.js**, **PostgreSQL 17**, **Redis 7** e **Silo** (storage S3-compatibile).

---

## Prerequisiti

- **Docker** e **Docker Compose v2** (`docker compose`)
- **Node.js 20+** (opzionale, per usare il task runner cross-platform `scripts/dev.mjs` su Linux e Windows)

---

## Avvio rapido con Docker Compose (consigliato)

Lo stack completo è definito in [`compose.yml`](compose.yml) e avvia `app` (PHP 8.4-FPM), `nginx`, `queue`, `postgres` (17), `redis` (7) e `silo` (S3 + inizializzazione bucket `recapp-files`).

### 1. Prepara l'ambiente

```bash
cp .env.example .env
```

> Su Linux, se vuoi evitare problemi di permessi tra host e container, passa il tuo UID/GID in fase di build:
> ```bash
> WWWUSER=$(id -u) WWWGROUP=$(id -g) docker compose up -d --build
> ```

### 2. Comando `docker compose` ideale

```bash
# Avvia e compila l'intero stack in background
docker compose up -d --build

# Setup iniziale (dipendenze PHP/JS, build Vite, APP_KEY, migrazioni e seed)
docker compose exec -T app composer install
docker compose exec -T app npm ci
docker compose exec -T app npm run build
docker compose exec -T app php artisan key:generate --ansi
docker compose exec -T app php artisan migrate --seed
docker compose exec -T app php artisan config:clear
```

In alternativa, con il task runner cross-platform del repository:

```bash
node scripts/dev.mjs up
node scripts/dev.mjs setup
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
- **Errori di permessi su `storage/`, `vendor/` o `public/build/` su Linux:** avvia la build passando `WWWUSER=$(id -u) WWWGROUP=$(id -g) docker compose up -d --build`.

---

## Documentazione del progetto

- [`ARCHITECTURE.md`](ARCHITECTURE.md) — Struttura Laravel, domini, eventi e integrazione Blade
- [`DESIGN.md`](DESIGN.md) — Sistema visivo *Libretto & Registro Accademico* e token UI
- [`CODING_STANDARDS.md`](CODING_STANDARDS.md) — Convenzioni PHP 8.4, Laravel 13, Pest e Git
- [`ROADMAP.md`](ROADMAP.md) & [`PROJECT_STATE.md`](PROJECT_STATE.md) — Stato avanzamento fasi e track
- [`PRODUCT.md`](PRODUCT.md) & [`GLOSSARY.md`](GLOSSARY.md) — Requisiti di prodotto e glossario dominio
