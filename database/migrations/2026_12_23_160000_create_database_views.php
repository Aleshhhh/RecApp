<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_user_leaderboard AS
            WITH badge_counts AS (
                SELECT user_id, COUNT(*)::int AS badges_count
                FROM user_badges
                GROUP BY user_id
            ),
            event_stats AS (
                SELECT
                    user_id,
                    COALESCE(MAX(CASE WHEN event_type = 'file_completed' THEN count END), 0)::int AS completed_files,
                    COALESCE(MAX(CASE WHEN event_type = 'quiz_completed' THEN count END), 0)::int AS passed_quizzes
                FROM user_event_counters
                WHERE event_type IN ('file_completed', 'quiz_completed')
                GROUP BY user_id
            )
            SELECT
                ROW_NUMBER() OVER (
                    ORDER BY u.total_points DESC, COALESCE(bc.badges_count, 0) DESC, u.id ASC
                )::int AS rank,
                u.id AS user_id,
                u.name,
                u.username,
                u.total_points,
                u.current_streak,
                u.longest_streak,
                COALESCE(bc.badges_count, 0)::int AS badges_count,
                COALESCE(es.completed_files, 0)::int AS completed_files,
                COALESCE(es.passed_quizzes, 0)::int AS passed_quizzes,
                ((u.total_points / 250) + 1)::int AS level
            FROM users u
            LEFT JOIN badge_counts bc ON bc.user_id = u.id
            LEFT JOIN event_stats es ON es.user_id = u.id
            WHERE u.is_active = true
              AND u.role = 'student'
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_study_plan_family_leaderboard AS
            WITH family_progress AS (
                SELECT
                    COALESCE(sp.source_study_plan_id, sp.id) AS root_plan_id,
                    p.study_plan_id,
                    p.user_id,
                    u.name,
                    u.username,
                    p.completion_percentage,
                    p.average_quiz_score,
                    p.completed_at,
                    (sp.source_study_plan_id IS NOT NULL) AS is_cloned_copy,
                    ROW_NUMBER() OVER (
                        PARTITION BY COALESCE(sp.source_study_plan_id, sp.id), p.user_id
                        ORDER BY
                            p.completion_percentage DESC,
                            COALESCE(p.average_quiz_score, -1) DESC,
                            (sp.source_study_plan_id IS NOT NULL) DESC,
                            p.id ASC
                    ) AS dedup_rn
                FROM study_plan_progresses p
                INNER JOIN study_plans sp ON sp.id = p.study_plan_id
                INNER JOIN users u ON u.id = p.user_id
                WHERE u.is_active = true
                  AND u.role = 'student'
            )
            SELECT
                ROW_NUMBER() OVER (
                    PARTITION BY root_plan_id
                    ORDER BY
                        completion_percentage DESC,
                        COALESCE(average_quiz_score, -1) DESC,
                        completed_at ASC NULLS LAST,
                        user_id ASC
                )::int AS rank,
                root_plan_id,
                study_plan_id,
                user_id,
                name,
                username,
                completion_percentage,
                average_quiz_score,
                completed_at,
                is_cloned_copy
            FROM family_progress
            WHERE dedup_rn = 1
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_study_plan_progress_stats AS
            WITH item_totals AS (
                SELECT
                    study_plan_id,
                    COUNT(*)::int AS total_items
                FROM study_plan_items
                GROUP BY study_plan_id
            ),
            state_totals AS (
                SELECT
                    study_plan_progress_id,
                    COUNT(*) FILTER (WHERE status = 'completed')::int AS completed_items
                FROM study_plan_item_states
                GROUP BY study_plan_progress_id
            ),
            best_quiz_scores AS (
                SELECT
                    qa.user_id,
                    spi.study_plan_id,
                    qa.quiz_id,
                    MAX(qa.score_percentage) AS best_score
                FROM quiz_attempts qa
                INNER JOIN quizzes q ON q.id = qa.quiz_id
                INNER JOIN study_plan_items spi ON spi.id = q.study_plan_item_id
                GROUP BY qa.user_id, spi.study_plan_id, qa.quiz_id
            ),
            avg_quiz_scores AS (
                SELECT
                    user_id,
                    study_plan_id,
                    ROUND(AVG(best_score)::numeric, 2) AS live_average_quiz_score
                FROM best_quiz_scores
                GROUP BY user_id, study_plan_id
            )
            SELECT
                p.id AS progress_id,
                p.study_plan_id,
                p.user_id,
                COALESCE(it.total_items, 0)::int AS total_items,
                COALESCE(st.completed_items, 0)::int AS completed_items,
                CASE
                    WHEN COALESCE(it.total_items, 0) > 0
                        THEN ROUND((COALESCE(st.completed_items, 0)::numeric / it.total_items::numeric) * 100, 2)
                    ELSE 0
                END AS live_completion_percentage,
                aqs.live_average_quiz_score
            FROM study_plan_progresses p
            LEFT JOIN item_totals it ON it.study_plan_id = p.study_plan_id
            LEFT JOIN state_totals st ON st.study_plan_progress_id = p.id
            LEFT JOIN avg_quiz_scores aqs
                ON aqs.user_id = p.user_id
               AND aqs.study_plan_id = p.study_plan_id
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_stored_file_references AS
            SELECT stored_file_id, 'material'::text AS source_type
            FROM materials
            UNION ALL
            SELECT stored_file_id, 'thread'::text AS source_type
            FROM threads
            WHERE stored_file_id IS NOT NULL
            UNION ALL
            SELECT stored_file_id, 'reply'::text AS source_type
            FROM replies
            WHERE stored_file_id IS NOT NULL
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP VIEW IF EXISTS v_stored_file_references');
        DB::statement('DROP VIEW IF EXISTS v_study_plan_progress_stats');
        DB::statement('DROP VIEW IF EXISTS v_study_plan_family_leaderboard');
        DB::statement('DROP VIEW IF EXISTS v_user_leaderboard');
    }
};
