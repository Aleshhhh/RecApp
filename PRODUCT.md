# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Primary users:** Undergraduate and graduate students at Politecnico di Bari (engineering and architecture degree programs) preparing for university exams during the semester and exam sessions.
- **Situation & job:** Organizing course lecture notes, slides, and past exercises into structured study sequences; reading PDFs with progress tracking; testing retention through active-recall quizzes and deterministic Spaced Retrieval reviews; asking and answering exam-focused questions in course communities; tracking personal consistency and standing on course/general leaderboards.
- **Secondary users:** Platform administrators (`Admin` role) monitoring system event logs, access audit logs, and configuring dynamic system parameters (upload quotas, quiz pass thresholds, gamification point weights and daily caps).

## Product Purpose

RecApp is a collaborative active-learning web platform for Politecnico di Bari that turns passive reading of shared university materials into structured, verifiable exam preparation. Success means students reliably find course-scoped study materials, follow sequential PDF study plans with server-verified completion, retain concepts through quizzes and Spaced Retrieval scheduling, resolve doubts with peers, and stay motivated through transparent points, streaks, badges, and leaderboards.

## Positioning

Unlike generic file-sharing drives or unmoderated student chat groups, RecApp binds course-enrolled university material repositories directly to sequential study plans, server-enforced unlocking, active-recall quizzes (multiple choice + self-verified open-ended questions), deterministic Spaced Retrieval scheduling, course-scoped Q&A with pinned solutions, and anti-abuse gamification — all restricted to verified `@studenti.poliba.it` student accounts.

## Operating Context

- **Environment:** Web browsers on desktop laptops (primary deep-study and PDF-reading environment) and mobile/tablet screens (quick review, quiz checks, community Q&A, leaderboard and dashboard checks).
- **Real workflows:** Institutional email registration (`@studenti.poliba.it`) with automatic degree-program course enrollment; elective course enrollment/drop (ADR-002); PDF/DOCX/PPTX/PNG/JPG upload and multi-filter search; creating/cloning sequential study plans; reading PDFs with page checkpointing and sequential unlock; taking quizzes and reporting question errors; posting course Q&A threads with optional attachments, pinning solutions, and closing threads; viewing learning analytics dashboard, badges, and general/study-plan leaderboards; GDPR self-service account deletion with content anonymization.
- **Stack & boundaries:** Laravel 13 (PHP 8.4), server-rendered Blade views (`resources/views/<area>/`), Tailwind CSS v4 + SCSS, Alpine.js, PostgreSQL 17, Redis 7, Silo (S3-compatible object storage). Frontend stays strictly Blade + Tailwind/SCSS + Alpine.js (no React/Inertia rewrite).

## Capabilities and Constraints

- **Implemented MVP v1.0 scope (100%):** Identity & GDPR, Admin panel, Course Catalog & Materials + Silo S3 storage, Study Plans + PDF Player + Quizzes + Spaced Retrieval + Learning Dashboard, Community Q&A, Gamification engine (points, daily streak in `Europe/Rome`, 13 badges, general & study-plan leaderboards).
- **Language:** All visible UI copy, labels, validation errors, flash messages, and empty states are in **Italian**. Code, routes, classes, and tests are in English.
- **Server-side authority:** Points, streaks, badges, sequential unlocking, file validation (magic bytes/MIME/size/daily quota), and authorization policies are enforced exclusively server-side.
- **Out-of-scope / optional backlog:** Real `/reset-password` email flow (currently prototype stub), topbar global search (`⌘ K`) and notification bell backend wiring, and Release 2 features (material reviews, automatic daily missions, read-only course archiving, AI quiz generation).

## Brand Commitments

- **Product name:** RecApp (displayed as `RECAPP.` in the workspace mark).
- **Institution anchor:** Politecnico di Bari (`@studenti.poliba.it`).
- **Voice:** Clear, encouraging, academic yet approachable Italian; action-oriented labels and transparent feedback.
- **Visual register:** Sober *Libretto & Registro Accademico* identity — archival bond-paper workspace anchored by a bottle-green navigation rail, structural hairlines, and a coordinated low-glare dark study theme, avoiding purple-SaaS card grids or playful gamification styling.

## Evidence on Hand

- Running local Docker Compose stack at `http://localhost:8080` with seeded realistic Politecnico di Bari catalog (`Ingegneria Informatica`, `Ingegneria Elettronica`, courses `INF-101`, `INF-102`, `ELE-201`), active student accounts, uploaded PDFs and PNG attachments on Silo, active study plan with quiz attempts and spaced retrieval reviews, closed Q&A thread with pinned solution, 13 seeded badges, and 13 system parameters.
- All UI templates live in `resources/views/` (`welcome.blade.php`, `layouts/`, `components/`, `identity/`, `materials/`, `study-plans/`, `community/`, `gamification/`, `admin/`, `errors/`).
- No marketing testimonials, external case studies, or student quotes exist — do not fabricate them.

## Product Principles

1. **Active study over passive storage:** Every surface should guide students from finding materials toward completing plans, quizzes, and scheduled reviews.
2. **Immediate clarity under exam pressure:** Students need fast scanability of what is unlocked, what is due for review today, and where they left off.
3. **Trustworthy server truth:** Progress, streaks, points, unlocks, and course boundaries are always consistent, honest, and visibly confirmed.
4. **Accessible academic ergonomics:** High legibility for long study sessions, clear keyboard focus, and predictable Italian UI copy without leftover prototype artifacts.

## Accessibility & Inclusion

- Target **WCAG 2.1 AA** across all student and admin surfaces: ≥4.5:1 text contrast (≥3:1 large text), visible keyboard focus indicators, proper form labels and error associations, semantic landmarks and heading hierarchy, adequate touch targets on mobile, and respectful `prefers-reduced-motion` handling.
