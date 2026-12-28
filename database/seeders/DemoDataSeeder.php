<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AccessStatus;
use App\Enums\FileFormat;
use App\Enums\MaterialType;
use App\Enums\QuestionType;
use App\Enums\StudyItemStatus;
use App\Enums\ThreadStatus;
use App\Enums\UserRole;
use App\Models\AccessLog;
use App\Models\Badge;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\DegreeProgram;
use App\Models\Material;
use App\Models\MaterialReview;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\Reply;
use App\Models\StoredFile;
use App\Models\StudentAcademicYear;
use App\Models\StudentProfile;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Models\StudyPlanItemState;
use App\Models\StudyPlanProgress;
use App\Models\StudyPlanReview;
use App\Models\SystemEventLog;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserBadge;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Idempotent demo dataset seeder for verifying all RecApp features:
 * - Verified demo student accounts (password: Password2026!)
 * - Real minimal PDFs stored on Silo S3 + Materials + Material Reviews
 * - Public Study Plans with Quizzes (MCQ + Open) & Spaced Retrieval
 * - Imported Study Plan copies at 66.7%, 33.3%, and 0% progress (to test >=20% review rule)
 * - Study Plan Reviews, Community Threads & Replies (open + solved), Badges, AccessLogs & SystemEventLogs
 */
final class DemoDataSeeder extends Seeder
{
    public const string DEMO_PASSWORD = 'Password2026!';

    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            SystemParameterSeeder::class,
            BadgeSeeder::class,
            DailyMissionTemplateSeeder::class,
            DegreeProgramCatalogSeeder::class,
        ]);

        $now = CarbonImmutable::now();

        $program = DegreeProgram::query()->active()->orderBy('id')->firstOrFail();
        $courses = Course::query()
            ->active()
            ->notArchived()
            ->where('degree_program_id', $program->id)
            ->orderBy('year_of_study')
            ->orderBy('id')
            ->limit(4)
            ->get();

        if ($courses->isEmpty()) {
            $courses = Course::query()->active()->notArchived()->orderBy('id')->limit(4)->get();
        }

        /** @var Course $primaryCourse */
        $primaryCourse = $courses->firstOrFail();
        /** @var Course $secondaryCourse */
        $secondaryCourse = $courses->get(1) ?? $primaryCourse;

        // 1. Create 4 verified demo students
        $marco = $this->upsertStudent(
            email: 'marco.rossi@studenti.poliba.it',
            username: 'marco.rossi',
            name: 'Marco Rossi',
            program: $program,
            yearOfStudy: 2,
            enrollmentYear: 2025,
            matriculation: '741001',
            points: 245,
            currentStreak: 6,
            longestStreak: 12,
            now: $now,
        );

        $sara = $this->upsertStudent(
            email: 'sara.bianchi@studenti.poliba.it',
            username: 'sara.bianchi',
            name: 'Sara Bianchi',
            program: $program,
            yearOfStudy: 2,
            enrollmentYear: 2025,
            matriculation: '741002',
            points: 190,
            currentStreak: 4,
            longestStreak: 8,
            now: $now,
        );

        $luca = $this->upsertStudent(
            email: 'luca.verdi@studenti.poliba.it',
            username: 'luca.verdi',
            name: 'Luca Verdi',
            program: $program,
            yearOfStudy: 2,
            enrollmentYear: 2025,
            matriculation: '741003',
            points: 85,
            currentStreak: 2,
            longestStreak: 4,
            now: $now,
        );

        $giulia = $this->upsertStudent(
            email: 'giulia.ferrari@studenti.poliba.it',
            username: 'giulia.ferrari',
            name: 'Giulia Ferrari',
            program: $program,
            yearOfStudy: 1,
            enrollmentYear: 2026,
            matriculation: '751004',
            points: 40,
            currentStreak: 1,
            longestStreak: 1,
            now: $now,
        );

        // 2. Enroll all demo students in the demo courses
        foreach ([$marco, $sara, $luca, $giulia] as $student) {
            foreach ($courses as $course) {
                CourseEnrollment::query()->firstOrCreate(
                    ['user_id' => $student->id, 'course_id' => $course->id],
                    ['is_elective' => false, 'enrolled_at' => $now->subDays(15)],
                );
            }
        }

        // 3. Create real PDFs on Silo S3 + Materials
        $material1 = $this->upsertPdfMaterial(
            uploader: $marco,
            course: $primaryCourse,
            storagePath: 'demo/dispensa-fondamenti-cap1.pdf',
            originalName: 'Dispensa_Capitolo_1_Fondamenti.pdf',
            title: 'Dispensa Completa — Capitolo 1: Fondamenti e Architettura',
            description: 'Appunti completi e ordinati con schemi riassuntivi, esempi svolti e definizioni chiave per l\'esame.',
            type: MaterialType::Handouts,
            academicYear: '2025/2026',
            pageCount: 3,
        );

        $material2 = $this->upsertPdfMaterial(
            uploader: $marco,
            course: $primaryCourse,
            storagePath: 'demo/esercizi-svolti-cap2.pdf',
            originalName: 'Esercizi_Svolti_Capitolo_2.pdf',
            title: 'Raccolta Esercizi Svolti — Capitolo 2',
            description: 'Tracce d\'esame risolte passo dopo passo con commenti sugli errori più frequenti.',
            type: MaterialType::SolvedExercises,
            academicYear: '2025/2026',
            pageCount: 2,
        );

        $material3 = $this->upsertPdfMaterial(
            uploader: $sara,
            course: $primaryCourse,
            storagePath: 'demo/formulario-ripasso-finale.pdf',
            originalName: 'Formulario_Ripasso_Finale.pdf',
            title: 'Formulario e Schema di Ripasso Pre-Esame',
            description: 'Sintesi rapida di tutte le formule e i teoremi principali da ripassare prima della prova scritta.',
            type: MaterialType::Notes,
            academicYear: '2025/2026',
            pageCount: 2,
        );

        $material4 = $this->upsertPdfMaterial(
            uploader: $marco,
            course: $secondaryCourse,
            storagePath: 'demo/slide-modulo-avanzato.pdf',
            originalName: 'Slide_Modulo_Avanzato.pdf',
            title: 'Mappe Concettuali — Modulo Avanzato',
            description: 'Schema introduttivo per il secondo insegnamento del semestre.',
            type: MaterialType::ConceptMaps,
            academicYear: '2025/2026',
            pageCount: 2,
        );

        // 4. Material Reviews
        MaterialReview::query()->updateOrCreate(
            ['material_id' => $material1->id, 'user_id' => $sara->id],
            ['rating' => 5, 'comment' => 'Chiarissima e ben strutturata, ottima per preparare il primo esonero.'],
        );
        MaterialReview::query()->updateOrCreate(
            ['material_id' => $material1->id, 'user_id' => $luca->id],
            ['rating' => 4, 'comment' => 'Molto utile, gli esempi svolti aiutano davvero a fissare i concetti.'],
        );
        MaterialReview::query()->updateOrCreate(
            ['material_id' => $material3->id, 'user_id' => $marco->id],
            ['rating' => 5, 'comment' => 'Formulario comodissimo per il ripasso dell\'ultimo giorno!'],
        );

        // 5. Public Study Plans (by Marco) with Items + Quizzes
        $plan1 = $this->upsertStudyPlan(
            author: $marco,
            course: $primaryCourse,
            title: 'Percorso Completo Esame — 3 Step con Quiz',
            description: 'Piano guidato sequenziale: teoria, esercizi svolti e formulario finale con quiz di verifica e Spaced Retrieval.',
            materials: [$material1, $material2, $material3],
            withQuiz: true,
        );

        $plan2 = $this->upsertStudyPlan(
            author: $marco,
            course: $secondaryCourse,
            title: 'Ripasso Rapido Modulo Avanzato',
            description: 'Percorso breve pensato per il ripasso mirato degli argomenti chiave del modulo avanzato.',
            materials: [$material4, $material1, $material2],
            withQuiz: false,
        );

        // 6. Imported Study Plan copies with different completion percentages:
        // - Sara imports Plan 1 -> 66.7% (>= 20%, eligible & already reviewed)
        $this->upsertImportedPlanWithProgress($plan1, $sara, completedItemsCount: 2, now: $now);
        // - Sara imports Plan 2 -> 33.3% (>= 20%, eligible & NOT yet reviewed so you can test submitting!)
        $this->upsertImportedPlanWithProgress($plan2, $sara, completedItemsCount: 1, now: $now);
        // - Luca imports Plan 1 -> 0.0% (< 20%, blocked from reviewing until >= 20%!)
        $this->upsertImportedPlanWithProgress($plan1, $luca, completedItemsCount: 0, now: $now);
        // - Giulia has NOT imported Plan 1 (blocked from reviewing because not imported!)

        // 7. Study Plan Review by Sara on Plan 1
        StudyPlanReview::query()->updateOrCreate(
            ['study_plan_id' => $plan1->id, 'user_id' => $sara->id],
            [
                'rating' => 5,
                'comment' => 'Ordine perfetto dei materiali: partire dalla dispensa e poi fare subito gli esercizi con il quiz aiuta tantissimo!',
            ],
        );

        // 8. Community Threads & Replies (1 open unresolved, 1 solved with pinned reply)
        $openThread = Thread::query()->firstOrCreate(
            ['course_id' => $primaryCourse->id, 'title' => 'Dubbio sull\'esercizio 3 del Capitolo 2'],
            [
                'author_id' => $luca->id,
                'body' => 'Ciao a tutti! Nell\'esercizio 3 della dispensa non mi è chiaro il passaggio che porta alla forma semplificata. Qualcuno può spiegarmelo?',
                'status' => ThreadStatus::Open,
            ],
        );

        Reply::query()->firstOrCreate(
            ['thread_id' => $openThread->id, 'author_id' => $sara->id],
            [
                'body' => 'Devi applicare la proprietà associativa prima di raccogliere il termine comune: domani carico anche uno schema.',
                'is_correct' => false,
            ],
        );

        $solvedThread = Thread::query()->firstOrCreate(
            ['course_id' => $primaryCourse->id, 'title' => 'Quali argomenti rientrano nel primo esonero?'],
            [
                'author_id' => $giulia->id,
                'body' => 'Qualcuno può confermare se il capitolo 3 è incluso nel primo esonero oppure solo nell\'esame completo?',
                'status' => ThreadStatus::Closed,
                'closed_at' => $now->subDays(2),
            ],
        );

        Reply::query()->firstOrCreate(
            ['thread_id' => $solvedThread->id, 'author_id' => $marco->id],
            [
                'body' => 'Confermato a lezione dal docente: il primo esonero copre solo i capitoli 1 e 2. Il capitolo 3 è nella seconda parte.',
                'is_correct' => true,
            ],
        );

        // 9. Assign demo badges to Marco and Sara
        $badges = Badge::query()->orderBy('id')->limit(3)->get();
        foreach ($badges as $idx => $badge) {
            UserBadge::query()->firstOrCreate(
                ['user_id' => $marco->id, 'badge_id' => $badge->id],
                [
                    'points_awarded' => $badge->points,
                    'awarded_at' => $now->subDays(5 - $idx),
                    'notified_at' => $now->subDays(5 - $idx),
                ],
            );

            if ($idx < 2) {
                UserBadge::query()->firstOrCreate(
                    ['user_id' => $sara->id, 'badge_id' => $badge->id],
                    [
                        'points_awarded' => $badge->points,
                        'awarded_at' => $now->subDays(3 - $idx),
                        'notified_at' => $now->subDays(3 - $idx),
                    ],
                );
            }
        }

        // 10. Sample AccessLogs & SystemEventLogs for Admin dashboard audit verification
        foreach ([$marco, $sara, $luca, $giulia] as $student) {
            AccessLog::query()->firstOrCreate(
                ['user_id' => $student->id, 'email' => $student->email, 'status' => AccessStatus::Allowed],
                [
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'RecApp Demo Seeder',
                ],
            );
        }

        AccessLog::query()->firstOrCreate(
            ['email' => 'tentativo.errato@studenti.poliba.it', 'status' => AccessStatus::Denied],
            [
                'user_id' => null,
                'ip_address' => '192.168.1.50',
                'user_agent' => 'RecApp Demo Seeder',
                'failure_reason' => 'Credenziali non valide',
            ],
        );

        SystemEventLog::query()->firstOrCreate(
            ['event_type' => 'demo.seeded', 'description' => 'Dataset di prova RecApp popolato con successo.'],
            [
                'actor_user_id' => $marco->id,
                'level' => 'info',
                'ip_address' => '127.0.0.1',
            ],
        );
    }

    private function upsertStudent(
        string $email,
        string $username,
        string $name,
        DegreeProgram $program,
        int $yearOfStudy,
        int $enrollmentYear,
        string $matriculation,
        int $points,
        int $currentStreak,
        int $longestStreak,
        CarbonImmutable $now,
    ): User {
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $user = new User([
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'password' => Hash::make(self::DEMO_PASSWORD),
                'role' => UserRole::Student,
                'is_active' => true,
                'total_points' => $points,
                'current_streak' => $currentStreak,
                'longest_streak' => $longestStreak,
                'last_login_date' => $now->toDateString(),
            ]);
            $user->email_verified_at = $now->subDays(10);
            $user->save();
        } else {
            $user->is_active = true;
            $user->email_verified_at ??= $now->subDays(10);
            $user->save();
        }

        $profile = StudentProfile::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'degree_program_id' => $program->id,
                'enrollment_year' => $enrollmentYear,
                'matriculation_number' => $matriculation,
            ],
        );

        StudentAcademicYear::query()->firstOrCreate(
            ['student_profile_id' => $profile->id],
            ['year_of_study' => $yearOfStudy],
        );

        return $user;
    }

    private function upsertPdfMaterial(
        User $uploader,
        Course $course,
        string $storagePath,
        string $originalName,
        string $title,
        string $description,
        MaterialType $type,
        string $academicYear,
        int $pageCount,
    ): Material {
        $pdfBytes = $this->minimalPdfBytes($title);

        if (! Storage::disk('s3')->exists($storagePath)) {
            Storage::disk('s3')->put($storagePath, $pdfBytes);
        }

        $storedFile = StoredFile::query()->firstOrCreate(
            ['storage_path' => $storagePath],
            [
                'uuid' => (string) Str::uuid(),
                'uploader_id' => $uploader->id,
                'disk' => 's3',
                'original_name' => $originalName,
                'format' => FileFormat::Pdf,
                'size_bytes' => strlen($pdfBytes),
                'sha256_hash' => hash('sha256', $pdfBytes),
                'page_count' => $pageCount,
            ],
        );

        return Material::query()->firstOrCreate(
            ['stored_file_id' => $storedFile->id],
            [
                'course_id' => $course->id,
                'author_id' => $uploader->id,
                'title' => $title,
                'description' => $description,
                'type' => $type,
                'academic_year' => $academicYear,
                'download_count' => 12,
            ],
        );
    }

    /**
     * @param  list<Material>  $materials
     */
    private function upsertStudyPlan(
        User $author,
        Course $course,
        string $title,
        string $description,
        array $materials,
        bool $withQuiz,
    ): StudyPlan {
        $plan = StudyPlan::query()->firstOrCreate(
            ['author_id' => $author->id, 'course_id' => $course->id, 'title' => $title],
            [
                'description' => $description,
                'spaced_retrieval_enabled' => true,
                'is_public' => true,
            ],
        );

        foreach ($materials as $index => $material) {
            $item = StudyPlanItem::query()->firstOrCreate(
                ['study_plan_id' => $plan->id, 'position' => $index + 1],
                [
                    'material_id' => $material->id,
                    'notes' => sprintf('Passaggio %d: leggi con attenzione e annota i punti chiave.', $index + 1),
                ],
            );

            if ($withQuiz && $index === 0 && ! $item->quiz()->exists()) {
                $quiz = Quiz::query()->create([
                    'study_plan_item_id' => $item->id,
                    'title' => 'Verifica rapida — Capitolo 1',
                ]);

                $mcq = Question::query()->create([
                    'quiz_id' => $quiz->id,
                    'position' => 1,
                    'type' => QuestionType::MultipleChoice,
                    'prompt' => 'Qual è lo scopo principale dello Spaced Retrieval in RecApp?',
                    'correct_answer' => 'Ripassare a intervalli crescenti per consolidare la memoria a lungo termine',
                    'explanation' => 'Lo Spaced Retrieval programma i ripassi in base alla percentuale di risposte corrette.',
                ]);

                foreach ([
                    ['label' => 'Ripassare a intervalli crescenti per consolidare la memoria a lungo termine', 'is_correct' => true],
                    ['label' => 'Leggere tutti i capitoli una sola volta prima dell\'esame', 'is_correct' => false],
                    ['label' => 'Disabilitare i quiz di autovalutazione', 'is_correct' => false],
                ] as $optIndex => $opt) {
                    QuestionOption::query()->create([
                        'question_id' => $mcq->id,
                        'position' => $optIndex + 1,
                        'label' => $opt['label'],
                        'is_correct' => $opt['is_correct'],
                    ]);
                }

                Question::query()->create([
                    'quiz_id' => $quiz->id,
                    'position' => 2,
                    'type' => QuestionType::OpenEnded,
                    'prompt' => 'Riassumi in una frase il concetto chiave del Capitolo 1.',
                    'correct_answer' => 'Organizzare lo studio in passaggi sequenziali con verifica attiva migliora la ritenzione.',
                ]);
            }
        }

        return $plan->load('items.quiz.questions');
    }

    private function upsertImportedPlanWithProgress(
        StudyPlan $sourcePlan,
        User $student,
        int $completedItemsCount,
        CarbonImmutable $now,
    ): StudyPlan {
        $imported = StudyPlan::query()->firstOrCreate(
            ['source_study_plan_id' => $sourcePlan->id, 'author_id' => $student->id],
            [
                'course_id' => $sourcePlan->course_id,
                'title' => $sourcePlan->title,
                'description' => $sourcePlan->description,
                'spaced_retrieval_enabled' => $sourcePlan->spaced_retrieval_enabled,
                'is_public' => false,
            ],
        );

        foreach ($sourcePlan->items as $sourceItem) {
            StudyPlanItem::query()->firstOrCreate(
                ['study_plan_id' => $imported->id, 'position' => $sourceItem->position],
                [
                    'material_id' => $sourceItem->material_id,
                    'notes' => $sourceItem->notes,
                ],
            );
        }

        $imported->load('items');
        $totalItems = max(1, $imported->items->count());
        $clampedCompleted = min($completedItemsCount, $totalItems);
        $percentage = round(($clampedCompleted / $totalItems) * 100, 1);

        $progress = StudyPlanProgress::query()->updateOrCreate(
            ['study_plan_id' => $imported->id, 'user_id' => $student->id],
            [
                'completion_percentage' => $percentage,
                'average_quiz_score' => $completedItemsCount > 0 ? 85.0 : null,
                'started_at' => $now->subDays(3),
                'completed_at' => $completedItemsCount >= $totalItems ? $now->subDay() : null,
                'last_activity_at' => $now->subHours(4),
            ],
        );

        foreach ($imported->items as $idx => $item) {
            $status = match (true) {
                $idx < $completedItemsCount => StudyItemStatus::Completed,
                $idx === $completedItemsCount => StudyItemStatus::Unlocked,
                default => StudyItemStatus::Locked,
            };

            StudyPlanItemState::query()->updateOrCreate(
                ['study_plan_progress_id' => $progress->id, 'study_plan_item_id' => $item->id],
                [
                    'status' => $status,
                    'last_page_viewed' => $status === StudyItemStatus::Completed ? 3 : 1,
                    'completed_at' => $status === StudyItemStatus::Completed ? $now->subHours(6) : null,
                ],
            );
        }

        return $imported;
    }

    private function minimalPdfBytes(string $title): string
    {
        $safeTitle = preg_replace('/[^\x20-\x7E]/', '', $title) ?? 'RecApp Demo PDF';

        return "%PDF-1.4\n1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n"
            ."2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n"
            ."3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R >>endobj\n"
            ."4 0 obj<< /Length 44 >>stream\nBT /F1 18 Tf 72 720 Td ({$safeTitle}) Tj ET\nendstream endobj\n"
            ."xref\n0 5\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000202 00000 n \n"
            ."trailer<< /Size 5 /Root 1 0 R >>\nstartxref\n296\n%%EOF\n";
    }
}
