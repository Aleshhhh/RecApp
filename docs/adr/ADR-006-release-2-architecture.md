# ADR-006: Release 2 Architecture (3NF Extensions, Daily Missions & OpenAI-Compatible AI Quiz Generator)

- **Status:** Accepted
- **Date:** 2026-12-25
- **Deciders:** Project Team

## Context

All 33 MVP v1.0 steps are complete and merged on `main`. Release 2 adds four post-MVP capabilities while preserving strict repository invariants:
1. Immutable existing migrations and zero `Schema::table(...)` calls (`ADR-005`, `SchemaIntegrityAndViewsTest`).
2. Strict 3NF PostgreSQL schema with explicit foreign keys, `CHECK` constraints, and SQL views.
3. Exact `GamificationEventType` enum contract (`DomainEnumsTest`).
4. Blade security invariants (`BladeViewSecurityTest`) and fail-fast error handling (`GEMINI.md` Rule #4).

## Decisions

1. **Read-Only Course Archiving (`R2-A1`, RNF-2.5):**
   - Store archive metadata in a dedicated 3NF `course_archives` table (`UNIQUE(course_id)`, `archived_by_user_id`, `reason`, `archived_at`) instead of altering `courses`.
   - Archived courses stay `is_active = true` with an associated `CourseArchive` record so enrolled students and admins retain historical read-only access (catalog, materials download, study plans, threads/attachments), while all mutations (auto-enrollment on registration, manual enroll/unenroll, upload/delete materials, create/update/delete/clone plans, progress/quiz/report submissions, create/reply/close/pin-solution threads) are rejected server-side with `403`/`422`.

2. **Material Ratings & Reviews (`R2-B1`, Gantt F10):**
   - Create 3NF `material_reviews` table (`UNIQUE(material_id, user_id)`, `CHECK (rating >= 1 AND rating <= 5)`) and PostgreSQL view `v_material_rating_stats`.
   - Reviews are restricted to active enrolled users (and admins), disallowing self-reviews by the material author and blocking mutations on archived courses.

3. **Automatic Daily Missions (`R2-D1`, RF-6.6):**
   - Create 3NF `daily_mission_templates` and `daily_missions` tables (`UNIQUE(user_id, mission_date, daily_mission_template_id)`).
   - Reuse the existing 7 `GamificationEventType` values so `DomainEnumsTest` remains unchanged.
   - Assign 3 daily missions automatically via `gamification:assign-daily-missions` scheduled daily at `00:00` (`Europe/Rome`), and evaluate mission progress atomically inside `GamificationEngineService::processEvent()`'s locked transaction.

4. **OpenAI-Compatible AI Quiz Generator (`R2-C1`, RNF-6.2):**
   - Implement `App\Services\StudyPlans\AiQuizGenerator` behind `App\Contracts\QuizGeneratorInterface` targeting any OpenAI-compatible `/chat/completions` endpoint configured in `config/services.php` (`services.ai_quiz.*`).
   - Validate all AI output through `ManualQuizGenerator` and surface explicit fail-fast `AiQuizGenerationException` (`503` disabled/unconfigured, `502` upstream/invalid response).
   - Keep `manual` as the default container binding driver so existing manual quiz creation flows stay deterministic and swap cleanly when `AI_QUIZ_DRIVER=ai`.

## Consequences

- Zero modifications to existing migrations and zero `Schema::table(...)` calls across the entire migration history.
- Clean separation across the 4 fixed track branches with independent Pest coverage and CI auto-merge.
