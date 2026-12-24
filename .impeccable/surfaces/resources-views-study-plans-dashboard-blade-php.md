---
version: 1
slug: "resources-views-study-plans-dashboard-blade-php"
primary_target: "resources/views/study-plans/dashboard.blade.php"
related_targets: ["resources/views/welcome.blade.php","resources/css/app.css"]
---

# RecApp Surface Brief

- **Scope:** Full platform visual redesign — `welcome.blade.php`, `layouts/*`, `components/*`, `identity/*`, `materials/*`, `study-plans/*`, `community/*`, `gamification/*`, `admin/*`, `errors/*`, `resources/css/app.css`, `resources/css/fonts.css`, `resources/scss/*`.
- **Mode:** Operate (authenticated student & admin workspace); Persuade (landing and auth entry surfaces inside the same visual world).
- **Audience:** Undergraduate and graduate students at Politecnico di Bari (`@studenti.poliba.it`) and platform administrators.
- **Job:** Daily exam preparation across long day and evening study sessions: see due Spaced Retrieval reviews immediately, follow sequential PDF study plans, complete quizzes, search course materials, resolve doubts in course Q&A, and track progress.
- **Constraints:** Preserve Laravel Blade + Tailwind CSS v4 + SCSS + Alpine.js, light/dark theme toggle (`html[data-theme='dark']`), all routes/forms/Alpine wiring, Italian copy without fabricated claims, and all `BladeViewSecurityTest` + Pest assertions. Work on branch `track/identity-admin`.

## Direction contract

- **THESIS:** RecApp operates as an Italian polytechnic *Libretto & Registro Accademico* — calm archival paper framed by a deep academic bottle-green navigation rail, structural 1px rules, and an exam-session registry strip — refusing the generic purple-on-white SaaS card-grid template and pastel KPI tiles.
- **OWN-WORLD:** Archival bond-paper ground (`#F2F4F1` light / `#0D1513` dark study mode), crisp white/pine-slate reading sheets (`#FFFFFF` / `#131E1B`) bounded by `1px` rules (`#D2DCD6` / `#23352F`) and architectural `6px–8px` corners, anchored by a committed deep bottle-green navigation rail (`#0E3329` / `#081411`), dark emerald primary actions (`#0E5A45` / `#34B88E`), Prussian slate-blue academic metadata (`#1B4F7A`), warm exam-call amber (`#924A0B`) exclusively for due Spaced Retrieval reviews and electives, crimson (`#AD1F29`) for failed quizzes/errors; `Source Sans 3` for all Operate UI, `Literata` serif strictly for Persuade entry display headlines, and `JetBrains Mono` strictly for course codes, CFU, scores, dates, and keys.
- **STORY:** Students opening RecApp immediately see their Politecnico di Bari degree context, today's due Spaced Retrieval reviews, and active study-plan progression in one calm horizontal scan, then launch directly into sequential PDF study, active-recall quizzes, course materials, or Q&A threads without visual noise.
- **FIRST VIEWPORT:** Committed collapsible `248px` bottle-green left rail + `60px` crisp topbar; workspace opens directly with a clean student header + primary actions (`Crea piano di studio`, `Esplora le materie`), immediately followed by the signature horizontal **Fascia Libretto & Appelli** (`divide-x` 5-column tabular registry strip replacing hero clipart and pastel KPI tiles), due Spaced Retrieval callout register when present, and ruled syllabus rows (`Continua a studiare`) beside the quiz-trend chart with an explicit `75%` threshold line.
- **FORM:** Grounded candidate #3 (`Libretto & Registro Accademico`), position 3 of 7 (selected in user-steered `safer` reroll round 1), `seed:ac66800d12f3e46d`.
- **FINISH:** "unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance"
