# RecApp — Stato del Progetto & Step Tracker

> **File unico di coordinamento** gestito automaticamente da `node scripts/dev.mjs` (`scripts/step-tracker.mjs`) sul branch dedicato `coordination`.
> **NON modificare manualmente questo file sui branch di feature** per evitare conflitti di merge.
> Stati ammessi: `Da iniziare` | `In lavorazione` | `Completato`

**Release target:** v1.0 (MVP)
**Stack:** Laravel 13 | PHP 8.4 | PostgreSQL 17 | Redis 7 | Silo (S3) | Blade + Alpine.js

## Stato Fasi e Sottofasi (Roadmap)

| Step | Fase | Track / Area | Stato | Assegnatario | Branch | Ultimo Aggiornamento |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| F0.1 | Fase 0 — Fondamenta | Infra / Docker | Completato | Antigravity | track/identity-admin | 2026-12-23 18:45:23 |
| F0.2 | Fase 0 — Fondamenta | Laravel 13 & Rotte | Completato | Antigravity | track/identity-admin | 2026-12-23 18:49:18 |
| F0.3 | Fase 0 — Fondamenta | Core Contracts & Events | Completato | Antigravity | track/identity-admin | 2026-12-23 18:51:57 |
| F0.4 | Fase 0 — Fondamenta | CI/CD GitHub Actions | Completato | aleh | track/identity-admin | 2026-12-23 19:17:00 |
| F0.5 | Fase 0 — Fondamenta | ADR Iniziali | Completato | aleh | track/identity-admin | 2026-12-23 19:17:11 |
| F1-A1 | Fase 1 — Core Domain | Track A (`Identity`) | Completato | aleh | track/identity-admin | 2026-12-23 19:19:15 |
| F1-A2 | Fase 1 — Core Domain | Track A (`Admin`) | Completato | aleh | track/identity-admin | 2026-12-23 19:20:48 |
| F1-A3 | Fase 1 — Core Domain | Track A (`Admin` Seeder) | Completato | aleh | track/identity-admin | 2026-12-23 19:21:56 |
| F1-B1 | Fase 1 — Core Domain | Track B (`Materials` Corsi) | Completato | Riccardo | track/materials | 2026-12-23 21:15:18 |
| F1-B2 | Fase 1 — Core Domain | Track B (`Materials` File) | Completato | Riccardo | track/materials | 2026-12-23 21:17:00 |
| F1-B3 | Fase 1 — Core Domain | Track B (`Materials` Silo) | Completato | Riccardo | track/materials | 2026-12-23 21:18:45 |
| F1-C1 | Fase 1 — Core Domain | Track C (`StudyPlans`) | Completato | aleh | track/study-plans | 2026-12-23 21:14:06 |
| F1-C2 | Fase 1 — Core Domain | Track C (`Quiz`) | Completato | aleh | track/study-plans | 2026-12-23 21:15:41 |
| F1-C3 | Fase 1 — Core Domain | Track C (`SpacedRetrieval`) | Completato | aleh | track/study-plans | 2026-12-23 21:17:16 |
| F1-D1 | Fase 1 — Core Domain | Track D (`Community`) | Completato | aleh | track/community-gamification | 2026-12-23 21:57:05 |
| F1-D2 | Fase 1 — Core Domain | Track D (`Gamification`) | Completato | aleh | track/community-gamification | 2026-12-23 21:58:17 |
| F1-D3 | Fase 1 — Core Domain | Track D (`GamificationEngine`) | Completato | aleh | track/community-gamification | 2026-12-23 21:59:48 |
| F2-A1 | Fase 2 — Logica & Blade | Track A (`Identity` Reg) | Completato | aleh | track/identity-admin | 2026-12-23 20:58:37 |
| F2-A2 | Fase 2 — Logica & Blade | Track A (`Identity` Auth) | Completato | aleh | track/identity-admin | 2026-12-23 20:59:51 |
| F2-A3 | Fase 2 — Logica & Blade | Track A (`Admin` & GDPR) | Completato | aleh | track/identity-admin | 2026-12-23 21:03:45 |
| F2-B1 | Fase 2 — Logica & Blade | Track B (`Materials` Corsi) | Completato | aleh | track/materials | 2026-12-24 00:33:27 |
| F2-B2 | Fase 2 — Logica & Blade | Track B (`Materials` Upload) | Completato | aleh | track/materials | 2026-12-24 00:34:38 |
| F2-B3 | Fase 2 — Logica & Blade | Track B (`Materials` Ricerca) | Completato | aleh | track/materials | 2026-12-24 00:36:13 |
| F2-C1 | Fase 2 — Logica & Blade | Track C (`StudyPlans` CRUD) | Completato | aleh | track/study-plans | 2026-12-23 21:21:10 |
| F2-C2 | Fase 2 — Logica & Blade | Track C (`StudyPlans` Viewer) | Completato | aleh | track/study-plans | 2026-12-23 21:22:53 |
| F2-C3 | Fase 2 — Logica & Blade | Track C (`Quiz` & Report) | Completato | aleh | track/study-plans | 2026-12-23 21:25:05 |
| F2-D1 | Fase 2 — Logica & Blade | Track D (`Community` Forum) | Completato | aleh | track/community-gamification | 2026-12-23 22:05:26 |
| F2-D2 | Fase 2 — Logica & Blade | Track D (`Community` Close) | Completato | aleh | track/community-gamification | 2026-12-24 00:03:22 |
| F2-D3 | Fase 2 — Logica & Blade | Track D (`Gamification` UI) | Completato | aleh | track/community-gamification | 2026-12-24 00:05:15 |
| F3-A1 | Fase 3 — Qualità & MVP | Track A (Sicurezza & Audit) | Completato | aleh | track/identity-admin | 2026-12-23 21:08:21 |
| F3-B1 | Fase 3 — Qualità & MVP | Track B (Performance & Silo) | Completato | aleh | track/materials | 2026-12-24 00:37:40 |
| F3-C1 | Fase 3 — Qualità & MVP | Track C (Dashboard & E2E) | Completato | aleh | track/study-plans | 2026-12-23 21:37:29 |
| F3-D1 | Fase 3 — Qualità & MVP | Track D (Gamification & CD) | Completato | aleh | track/community-gamification | 2026-12-24 00:22:22 |
| R2-A1 | Release 2 — Backlog | Track A (Archiviazione Corsi) | Completato | aleh | track/identity-admin | 2026-12-25 11:00:56 |
| R2-B1 | Release 2 — Backlog | Track B (Recensioni Materiali) | Completato | aleh | track/materials | 2026-12-25 11:06:34 |
| R2-D1 | Release 2 — Backlog | Track D (Missioni Giornaliere) | Completato | aleh | track/community-gamification | 2026-12-25 11:12:05 |
| R2-C1 | Release 2 — Backlog | Track C (AiQuizGenerator) | Completato | aleh | track/study-plans | 2026-12-25 11:21:48 |
| R3-A1 | Release 3 — Bug Fixing & UI | Track A (Bug fixing Identity, Admin, UI condivisa) | Completato | alessandrofusaro | track/identity-admin | 2026-12-27 20:01:25 |
| R3-B1 | Release 3 — Bug Fixing & UI | Track B (Bug fixing Materials) | Completato | alessandrofusaro | track/identity-admin | 2026-12-27 20:01:28 |
| R3-C1 | Release 3 — Bug Fixing & UI | Track C (Bug fixing StudyPlans) | Completato | alessandrofusaro | track/identity-admin | 2026-12-27 20:01:31 |
| R3-D1 | Release 3 — Bug Fixing & UI | Track D (Bug fixing Community e Gamification) | Completato | alessandrofusaro | track/identity-admin | 2026-12-27 20:01:35 |
| R3-D2 | Release 3 — Bug Fixing & UI | Track D (Badge 3D) | Completato | alessandrofusaro | track/community-gamification | 2026-12-27 21:12:30 |
| R3-A2 | Release 3 — Bug Fixing & UI | Track A (UI condivisa e bug fixing, secondo giro) | Completato | alessandrofusaro | track/identity-admin | 2026-12-27 21:12:26 |
| R3-A3 | Release 3 — Bug Fixing & UI | Track A (Bug fixing e UI in tutte le aree, terzo giro) | Completato | alessandrofusaro | track/identity-admin | 2026-12-28 09:57:37 |
| R3-A4 | Release 3 — Bug Fixing & UI | Track A (Estetica e UI in tutte le aree, quarto giro) | Completato | alessandrofusaro | track/identity-admin | 2026-12-28 11:08:36 |
| R3-A5 | Release 3 — Bug Fixing & UI | Track A (Rifinitura dell'interfaccia in tutte le aree, quinto giro) | Completato | alessandrofusaro | track/identity-admin | 2026-12-28 11:45:37 |
| R3-A6 | Release 3 — Bug Fixing & UI | Track A (Grafica e layout di tutte le pagine, sesto giro) | Completato | alessandrofusaro | track/identity-admin | 2026-12-28 12:11:18 |
| R3-A7 | Release 3 — Bug Fixing & UI | Track A (Badge 3D da girare con le dita, registrazione e testo HTML nei messaggi) | Completato | alessandrofusaro | track/identity-admin | 2026-12-28 14:50:32 |
| R3-A8 | Release 3 — Bug Fixing & UI | Track A (Video tutorial in ogni sezione) | Completato | alessandrofusaro | track/identity-admin | 2026-12-28 19:09:07 |
| R3-A9 | Release 3 — Bug Fixing & UI | Track A (Protezione dei moduli: quiz lunghi e più schede aperte) | Completato | alessandrofusaro | track/identity-admin | 2026-12-28 19:31:58 |
| R3-A10 | Release 3 — Bug Fixing & UI | Track A (Rifiniture e bug fixing in tutte le aree, decimo giro) | Completato | alessandrofusaro | track/identity-admin | 2026-12-28 20:27:44 |
| R3-A11 | Release 3 — Bug Fixing & UI | Track A (Ricerca senza accenti e in ogni ordine, PDF dal telefono) | Completato | alessandrofusaro | track/identity-admin | 2026-12-28 20:39:59 |
| R3-A12 | Release 3 — Bug Fixing & UI | Track A (L'editor dei piani non perde quello che si scrive) | Completato | alessandrofusaro | track/identity-admin | 2026-12-28 21:06:43 |
| R3-A13 | Release 3 — Bug Fixing & UI | Track A (Il sito su un server: HTTPS, link nelle email, password admin) | Completato | alessandrofusaro | track/identity-admin | 2026-12-28 21:20:26 |
| R3-A14 | Release 3 — Bug Fixing & UI | Track A (Domande dei quiz correggibili, limiti per account, solo PDF nei piani) | Completato | alessandrofusaro | track/identity-admin | 2026-12-29 10:37:15 |
| R3-A15 | Release 3 — Bug Fixing & UI | Track A (Piani: pagine vere del PDF, quiz solo a file finito) | Completato | alessandrofusaro | track/identity-admin | 2026-12-29 13:39:36 |
| R3-A16 | Release 3 — Bug Fixing & UI | Track A (Tutorial da fare con le proprie mani, caricamento dai piani, impaginazione) | Completato | alessandrofusaro | track/identity-admin | 2026-12-29 15:14:04 |
| R3-A17 | Release 3 — Bug Fixing & UI | Track A (Video showcase, quiz AI che leggono il PDF) | In lavorazione | alessandrofusaro | track/identity-admin | 2026-12-29 15:15:28 |
