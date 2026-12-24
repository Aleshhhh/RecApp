# ADR-005: Pre-Release Schema Consolidation, Strict 3NF Normalization, and PostgreSQL Views

- **Status:** Accepted
- **Date:** 2026-12-24
- **Deciders:** Project Team (user explicitly approved Solution A1 + strict 3NF with SQL views)
- **Supersedes / Exceptions:** One-time pre-release exception to `GEMINI.md` Rule #8 (migration immutability). Strict immutability resumes immediately after this consolidation commit.

## Context

During the backend quality and database audit before MVP release (with zero production data and only disposable local development databases), we identified:

1. **Additive `Schema::table` migrations:** `2026_12_23_100000_add_identity_columns_to_users_table.php` and `2026_12_23_150000_add_search_indexes_to_materials_table.php` altered tables created in earlier migrations, adding unnecessary DDL overhead during fresh installs and tests.
2. **Ordering & integrity gaps:** `student_profiles` (`100100`) was created before `degree_programs` (`120000`), leaving `student_profiles.degree_program_id` without a real foreign key constraint. PostgreSQL also ignores MySQL's `unsigned` modifiers, so numeric bounds had no `CHECK` constraints; `replies` lacked a partial unique index enforcing at most one accepted solution per thread; several JSON columns used `json` instead of `jsonb`; and 7 foreign keys plus key composite query patterns lacked indexes.
3. **1NF/3NF violations:**
   - `stored_files.mime_type` had a strict 1:1 transitive dependency on `stored_files.format` (`FileFormat::allowedMimeTypes()`).
   - `quiz_attempts.score_percentage` was a stored value strictly derivable from `correct_answers / total_questions`.
   - `questions.options` stored a multi-valued JSON array with `correct_answer` duplicating an option string without referential integrity.
   - `threads.tags` stored a multi-valued JSON array.

## Decision

1. **Solution A1 — Consolidate all schema definitions into `CREATE TABLE` migrations:**
   - Delete `2026_12_23_100000_add_identity_columns_to_users_table.php` and `2026_12_23_150000_add_search_indexes_to_materials_table.php`.
   - Reorder `degree_programs` to `2026_12_23_100050_create_degree_programs_table.php` before `student_profiles` so `student_profiles.degree_program_id` carries a real `FOREIGN KEY ... ON DELETE SET NULL`.
   - Place all columns, foreign keys, composite/FK/partial indexes, `jsonb` columns, and PostgreSQL `CHECK` constraints directly inside each table's `CREATE TABLE` migration.
   - After this commit, existing local environments run `node scripts/dev.mjs artisan migrate:fresh --seed --force` once, and migration immutability resumes permanently.

2. **Strict 1NF/3NF Normalization:**
   - Drop `stored_files.mime_type` and derive it from `FileFormat::mimeType()` via an Eloquent `Attribute` accessor on `StoredFile`.
   - Define `quiz_attempts.score_percentage` as a PostgreSQL `GENERATED ALWAYS AS (...) STORED` column computed from `correct_answers` and `total_questions` (guaranteed intra-row consistency and still indexable).
   - Extract `question_options` (`question_id`, `position`, `label`, `is_correct`) with a PostgreSQL partial unique index ensuring at most one `is_correct = true` option per question. Keep nullable `questions.correct_answer` exclusively for `open_ended` reference answers.
   - Extract `tags` (`slug`, `name`) and `thread_tag` (`thread_id`, `tag_id`) for normalized community thread tagging.
   - Add a PostgreSQL partial unique index on `replies (thread_id) WHERE is_correct = true`.
   - Convert polymorphic/payload JSON columns (`system_event_logs.context`, `quiz_attempts.answers`, `gamification_transactions.metadata`) to PostgreSQL `jsonb`.

3. **PostgreSQL SQL Views for Derived & Aggregated Reads:**
   Create 4 views in `2026_12_23_160000_create_database_views.php`:
   - `v_user_leaderboard`: ranks active students by `total_points DESC`, `badges_count DESC`, `user_id ASC`, joining pre-aggregated badge counts and `user_event_counters`.
   - `v_study_plan_family_leaderboard`: deduplicates each active student's best progress across root and cloned plans and assigns family-scoped ranks in SQL.
   - `v_study_plan_progress_stats`: exposes live `total_items`, `completed_items`, `live_completion_percentage`, and `live_average_quiz_score` derived strictly from normalized tables.
   - `v_stored_file_references`: unifies all `stored_file_id` references across `materials`, `threads`, and `replies` for orphan detection.

4. **Documented Denormalization Exceptions (RNF `< 2s`, Concurrency & Immutable Audit):**
   Only the following denormalized/cached columns are retained because they are explicitly required by `ARCHITECTURE.md` / `GDD.md` for sub-2s reads, atomic `lockForUpdate()` updates, or immutable historical snapshots:
   - `users.{total_points, current_streak, longest_streak, last_login_date}` (`GDD.md` §3/§5, `ARCHITECTURE.md` §4.5)
   - `user_event_counters.{count, last_event_at}` (`GDD.md` §4 O(1) badge rule evaluation)
   - `study_plan_progresses.{completion_percentage, average_quiz_score}` (`GDD.md` §5 study plan leaderboard)
   - `study_plan_item_states.consecutive_quiz_passes` (O(1) Spaced Retrieval interval calculation)
   - `materials.download_count` & `threads.views_count` (pre-aggregated counters with no raw view/download log table)
   - `user_badges.points_awarded` (immutable snapshot against later admin badge edits per RNF-7.1)
   - `access_logs.email` (historical audit / GDPR anonymization after `user_id` is nulled)
   - `gamification_transactions.awarded_on` (Europe/Rome calendar day cache powering daily anti-abuse cap index)
   - `quiz_attempts.{answers, passed, total_questions, correct_answers}` (immutable historical attempt evaluation snapshot)

## Consequences

- Fresh schema installs and test runs execute fewer DDL statements with stronger DB-level integrity (`FK`, `CHECK`, partial `UNIQUE`, `GENERATED STORED`, `jsonb`).
- PostgreSQL Views centralize leaderboard, progress verification, and file-reference queries in SQL without PHP-side sorting/deduplication.
- Existing tests and services touching `stored_files.mime_type`, `quiz_attempts.score_percentage`, `questions.options`, and `threads.tags` are updated in the same commit; HTTP request/response contracts stay compatible.
