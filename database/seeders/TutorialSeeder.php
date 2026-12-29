<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Contracts\FileStorageContract;
use App\Enums\MaterialType;
use App\Enums\QuestionType;
use App\Enums\UserRole;
use App\Events\MaterialUploaded;
use App\Events\QuizCompleted;
use App\Events\ReplyCreated;
use App\Events\ReplyMarkedCorrect;
use App\Events\StudyFileCompleted;
use App\Events\ThreadCreated;
use App\Events\UserLoggedIn;
use App\Models\Course;
use App\Models\DegreeProgram;
use App\Models\Material;
use App\Models\Question;
use App\Models\Reply;
use App\Models\StudyPlan;
use App\Models\StudyPlanReview;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserBadge;
use App\Services\Admin\CourseArchiveService;
use App\Services\Community\CommunityService;
use App\Services\Gamification\GamificationEngineService;
use App\Services\Identity\AuthenticationService;
use App\Services\Identity\RegistrationService;
use App\Services\Materials\MaterialReviewService;
use App\Services\Materials\MaterialService;
use App\Services\StudyPlans\QuizExecutionService;
use App\Services\StudyPlans\StudyPlanService;
use App\Services\StudyPlans\StudyProgressService;
use DateTimeImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Invented students and what they did in the last month: the site the video tutorials are filmed on (ADR-017).
 * Only for the databases made by scripts/record-tutorials.mjs, which also prints the handouts it uploads.
 */
final class TutorialSeeder extends Seeder
{
    public const string DATABASE = 'recapp_tutorial';

    public const string PASSWORD = 'VideoRecApp2026!';

    /** @var array<string, User> */
    private array $people = [];

    public function __construct(
        private readonly RegistrationService $registration,
        private readonly AuthenticationService $authentication,
        private readonly FileStorageContract $files,
        private readonly MaterialService $materials,
        private readonly MaterialReviewService $reviews,
        private readonly StudyPlanService $plans,
        private readonly StudyProgressService $progress,
        private readonly QuizExecutionService $quizzes,
        private readonly CommunityService $community,
        private readonly GamificationEngineService $points,
        private readonly CourseArchiveService $archive,
    ) {}

    public function run(): void
    {
        if (DB::getDatabaseName() !== self::DATABASE) {
            throw new RuntimeException('TutorialSeeder riempie solo il database '.self::DATABASE.'.');
        }

        // The services date these events with the real clock: the points are given here, on the day of the story.
        Event::fake([MaterialUploaded::class, ThreadCreated::class, ReplyCreated::class, ReplyMarkedCorrect::class, StudyFileCompleted::class, QuizCompleted::class]);

        $this->call(DatabaseSeeder::class);
        $this->students();

        [$ip, $tcp, $exercises, $complexity, $trees, $sorting, $joins, $normal] = $this->materials();
        $this->plans($ip, $tcp, $exercises, $complexity, $trees, $sorting, $joins, $normal);
        $this->discussions();
        $this->accesses();
        $this->on(15, fn () => $this->archive->archive(User::query()->where('role', UserRole::Admin)->firstOrFail(), $this->course('Chimica'), 'Programma cambiato dal 2026/2027.'));

        // Badges already seen: the films start without the "new badge" notice.
        UserBadge::query()->update(['notified_at' => now()]);
    }

    private function students(): void
    {
        $program = DegreeProgram::query()->where('code', 'L8-INF-SAI')->firstOrFail();
        $before = $this->course('Algoritmi e Strutture Dati in Java')->newQuery()
            ->whereHas('degreePrograms', static fn ($query) => $query->whereKey($program->id))
            ->where('year_of_study', '<', 3)
            ->pluck('id')->all();

        foreach (['Giulia Ferri', 'Luca Moretti', 'Sara Conti', 'Marco Rinaldi', 'Elena Greco', 'Davide Sala', 'Chiara Neri', 'Paolo Serra'] as $index => $name) {
            [$first, $last] = explode(' ', $name);
            $username = strtolower("{$first}.{$last}");
            $user = $this->on(35, fn (): User => $this->registration->register([
                'first' => $first,
                'last' => $last,
                'username' => $username,
                'email' => "{$username}@studenti.poliba.it",
                'password' => self::PASSWORD,
                'degree_program_id' => $program->id,
                'year_of_study' => 3,
                'previous_course_ids' => $before,
                'matriculation_number' => (string) (580200 + $index * 17),
            ]));
            $user->forceFill(['is_active' => true, 'email_verified_at' => now()])->save();
            $this->people[$first] = $user;
        }
    }

    /**
     * @return list<Material>
     */
    private function materials(): array
    {
        $network = $this->course('Reti di Telecomunicazioni');
        $algorithms = $this->course('Algoritmi e Strutture Dati in Java');
        $databases = $this->course('Basi di Dati e Sistemi Informativi');

        $list = [
            $this->material(30, 'Sara', $network, 'Livello IP e instradamento', MaterialType::Handouts, 'ip', 'Indirizzi, sottoreti e tabelle di routing, con esempi.', 42),
            $this->material(29, 'Luca', $network, 'TCP dalla A alla Z', MaterialType::Notes, 'tcp', 'Apertura, numeri di sequenza, controllo di flusso e di congestione.', 87),
            $this->material(27, 'Luca', $network, 'Esercizi su finestra e RTT', MaterialType::SolvedExercises, 'esercizi-tcp', 'Sei esercizi svolti passo per passo.', 35),
            $this->material(28, 'Elena', $algorithms, 'Complessità in una pagina', MaterialType::Handouts, 'complessita', 'O grande, casi migliori e peggiori.', 51),
            $this->material(24, 'Giulia', $algorithms, 'Alberi binari di ricerca', MaterialType::Notes, 'alberi', 'Inserimento, ricerca e cancellazione, con i disegni.', 63),
            $this->material(22, 'Marco', $algorithms, 'Ordinamento: mappa dei metodi', MaterialType::ConceptMaps, 'ordinamento', 'Quale metodo usare e quando.', 29),
            $this->material(26, 'Marco', $databases, 'SQL: le join spiegate', MaterialType::Notes, 'join', 'INNER, LEFT, RIGHT e FULL con le stesse due tabelle.', 74),
            $this->material(20, 'Sara', $databases, 'Normalizzazione: esercizi svolti', MaterialType::SolvedExercises, 'normalizzazione', 'Dalla prima forma normale a BCNF.', 38),
        ];
        [$ip, $tcp, , $complexity, $trees, , $joins] = $list;

        foreach ([
            ['Sara', $tcp, 5, 'Finalmente ho capito la finestra scorrevole.'], ['Marco', $tcp, 5, 'Chiaro e completo, ottimo per l’orale.'], ['Elena', $tcp, 4, 'Mi sarebbe piaciuto un esempio in più sul timeout.'],
            ['Luca', $ip, 4, null], ['Giulia', $ip, 5, 'Gli esempi sulle sottoreti sono perfetti.'], ['Luca', $trees, 5, 'Disegni chiarissimi.'], ['Marco', $trees, 4, null],
            ['Giulia', $complexity, 4, 'Comodo da stampare.'], ['Elena', $joins, 5, null], ['Giulia', $joins, 5, 'Le due tabelle di esempio aiutano tanto.'],
        ] as [$who, $material, $rating, $comment]) {
            $this->on(12, fn () => $this->reviews->upsert($this->people[$who], $material, $rating, $comment));
        }

        return $list;
    }

    private function plans(Material $ip, Material $tcp, Material $exercises, Material $complexity, Material $trees, Material $sorting, Material $joins, Material $normal): void
    {
        $network = $this->plan(21, 'Luca', 'TCP in tre passi', 'Dalla connessione agli esercizi d’esame.', [
            [$tcp, [
                ['Quanti segmenti servono per aprire una connessione TCP?', ['Due', 'Tre', 'Quattro'], 'Tre', 'SYN, SYN-ACK, ACK.'],
                ['Che cosa numera TCP?', ['I segmenti', 'I byte', 'I pacchetti'], 'I byte', 'Il numero di sequenza è quello del primo byte del segmento.'],
                ['Con quale fase parte il controllo di congestione?', ['Slow start', 'Fast recovery', 'Timeout'], 'Slow start', 'La finestra raddoppia a ogni RTT.'],
                ['Spiega con parole tue a cosa serve la finestra di ricezione.', null, 'Dice al mittente quanti byte può ancora spedire senza riempire il buffer di chi riceve.', null],
            ]],
            [$ip, null],
            [$exercises, null],
        ]);
        $mine = $this->plan(20, 'Giulia', 'Algoritmi: ripasso per l’esame', 'Una pagina alla volta fino al 20 gennaio.', [
            [$complexity, [
                ['Qual è il costo della ricerca binaria?', ['O(1)', 'O(log n)', 'O(n)'], 'O(log n)', null],
                ['O(n²) cresce più in fretta di O(n log n)?', ['Sì', 'No'], 'Sì', null],
                ['Il caso peggiore del quicksort è…', ['O(n log n)', 'O(n²)', 'O(n)'], 'O(n²)', null],
                ['Accedere a un elemento di un array costa…', ['O(1)', 'O(n)'], 'O(1)', null],
            ]],
            [$trees, [
                ['In un albero binario di ricerca, dove stanno i valori minori?', ['A sinistra', 'A destra'], 'A sinistra', null],
                ['Quale visita restituisce i valori in ordine?', ['Anticipata', 'Simmetrica', 'Posticipata'], 'Simmetrica', null],
                ['Il costo della ricerca dipende da…', ['L’altezza', 'Il numero di foglie'], 'L’altezza', null],
            ]],
            [$sorting, null],
        ]);
        $databases = $this->plan(16, 'Marco', 'SQL da zero', 'Prima le join, poi la normalizzazione.', [
            [$joins, [
                ['Quale join tiene tutte le righe della tabella di sinistra?', ['INNER', 'LEFT', 'CROSS'], 'LEFT', null],
                ['Una INNER JOIN restituisce…', ['Solo le righe con corrispondenza', 'Tutte le righe'], 'Solo le righe con corrispondenza', null],
            ]],
            [$normal, null],
        ]);

        foreach ([[$mine, 0, 'Giulia', [19 => 2, 18 => 3, 15 => 4, 6 => 3]], [$mine, 1, 'Giulia', [10 => 2, 3 => 3]], [$databases, 0, 'Giulia', [5 => 2]],
            [$network, 0, 'Luca', [18 => 4]], [$network, 0, 'Sara', [14 => 3]], [$network, 0, 'Marco', [11 => 2, 10 => 4]], [$network, 0, 'Elena', [4 => 3]]] as [$plan, $step, $who, $attempts]) {
            $this->study(array_key_first($attempts), $who, $plan, $step);
            foreach ($attempts as $daysAgo => $right) {
                $this->quiz($daysAgo, $who, $plan, $step, $right);
            }
        }
        foreach ([['Luca', 1, 17], ['Luca', 2, 16], ['Sara', 1, 9]] as [$who, $step, $daysAgo]) {
            $this->study($daysAgo, $who, $network, $step);
        }

        foreach ([['Sara', 5, 'Ordine giusto: arrivi agli esercizi già pronto.'], ['Marco', 4, 'Metterei una domanda in più sul secondo passaggio.']] as [$who, $rating, $comment]) {
            $this->on(7, fn () => StudyPlanReview::query()->create(['study_plan_id' => $network->id, 'user_id' => $this->people[$who]->id, 'rating' => $rating, 'comment' => $comment]));
        }

        $question = Question::query()->where('prompt', 'Quale visita restituisce i valori in ordine?')->firstOrFail();
        $this->on(2, fn () => $this->quizzes->reportQuestion($this->people['Marco'], $mine, $question, 'Nel libro la visita simmetrica si chiama anche in-order: lo aggiungerei.'));
    }

    private function discussions(): void
    {
        $network = $this->course('Reti di Telecomunicazioni');
        $slow = $this->thread(2, 'Giulia', $network, 'Perché TCP parte con lo slow start?', "Se la rete è libera, perché non spedire subito alla massima velocità?\nNegli appunti si dice solo che la finestra raddoppia.", ['tcp', 'congestione']);
        $this->reply(1, 'Sara', $slow, 'Me lo chiedevo anch’io, l’ho trovato in una domanda d’orale.');
        $this->reply(1, 'Luca', $slow, "All’inizio nessuno sa quanta banda c’è: partire al massimo riempirebbe le code dei router.\nCon lo slow start la finestra raddoppia a ogni RTT, quindi in pochi giri arrivi comunque in alto.");

        $this->thread(1, 'Elena', $network, 'Come si calcola il timeout di ritrasmissione?', 'Non mi è chiaro come si passa dal valore medio del RTT al timeout.', ['tcp']);
        $this->thread(4, 'Davide', $this->course('Algoritmi e Strutture Dati in Java'), 'Come si bilancia un albero AVL?', 'Le rotazioni doppie mi confondono: qualcuno ha un esempio?', ['alberi']);

        $join = $this->thread(9, 'Marco', $this->course('Basi di Dati e Sistemi Informativi'), 'Che differenza c’è tra LEFT JOIN e INNER JOIN?', 'Con i miei dati danno lo stesso risultato.', ['sql']);
        $answer = $this->reply(8, 'Giulia', $join, 'Danno lo stesso risultato solo se ogni riga di sinistra ha una corrispondenza. Prova ad aggiungere un cliente senza ordini: con la LEFT resta, con la INNER sparisce.');
        $this->on(8, fn () => $this->community->markReplyCorrect($this->people['Marco'], $join, $answer, true));
        $this->points->handleReplyMarkedCorrect(new ReplyMarkedCorrect($answer->id, $join->id, $this->people['Marco']->id, $this->people['Giulia']->id, $this->day(8)));

        foreach ([[$slow, 34], [$join, 58]] as [$thread, $views]) {
            $thread->forceFill(['views_count' => $views])->saveQuietly();
        }
    }

    private function accesses(): void
    {
        foreach (['Giulia' => 6, 'Luca' => 12, 'Sara' => 9, 'Marco' => 4, 'Elena' => 3, 'Davide' => 2, 'Chiara' => 2, 'Paolo' => 1] as $who => $days) {
            for ($daysAgo = $days; $daysAgo >= 1; $daysAgo--) {
                $this->points->handleUserLoggedIn(new UserLoggedIn($this->people[$who]->id, $this->day($daysAgo)));
            }
        }
        foreach (['luca.moretti', 'sara.conti', 'elena.greco'] as $username) {
            $this->on(0, fn () => $this->authentication->login("{$username}@studenti.poliba.it", self::PASSWORD, false, '192.0.2.24', 'Firefox'));
        }
        foreach ([1, 2] as $attempt) {
            try {
                $this->authentication->login('paolo.serra@studenti.poliba.it', "sbagliata-{$attempt}", false, '192.0.2.77', 'Chrome');
            } catch (ValidationException) {
                // The point is the line it leaves in the access log.
            }
        }
    }

    private function material(int $daysAgo, string $who, Course $course, string $title, MaterialType $type, string $handout, string $description, int $downloads): Material
    {
        $path = storage_path("app/tutorial/{$handout}.pdf");
        $file = new UploadedFile($path, "{$title}.pdf", 'application/pdf', test: true);
        $material = $this->on($daysAgo, fn (): Material => $this->materials->upload($this->people[$who], $course, [
            'title' => $title, 'description' => $description, 'type' => $type->value, 'academic_year' => '2026/2027',
        ], $file));
        $material->forceFill(['download_count' => $downloads])->saveQuietly();
        $this->points->handleMaterialUploaded(new MaterialUploaded($material->id, $course->id, $this->people[$who]->id, $this->day($daysAgo)));

        return $material;
    }

    /**
     * @param  list<array{Material, list<array{string, list<string>|null, string, string|null}>|null}>  $steps
     */
    private function plan(int $daysAgo, string $who, string $title, string $description, array $steps): StudyPlan
    {
        return $this->on($daysAgo, fn (): StudyPlan => $this->plans->create($this->people[$who], [
            'course_id' => $steps[0][0]->course_id,
            'title' => $title,
            'description' => $description,
            'items' => array_map(static fn (array $step): array => [
                'material_id' => $step[0]->id,
                'quiz' => $step[1] === null ? null : [
                    'title' => "Verifica: {$step[0]->title}",
                    'questions' => array_map(static fn (array $question): array => array_filter([
                        'type' => ($question[1] === null ? QuestionType::OpenEnded : QuestionType::MultipleChoice)->value,
                        'prompt' => $question[0],
                        'options' => $question[1],
                        'correct_answer' => $question[2],
                        'explanation' => $question[3],
                    ], static fn (mixed $value): bool => $value !== null), $step[1]),
                ],
            ], $steps),
        ])->load('items.quiz.questions.questionOptions'));
    }

    private function study(int $daysAgo, string $who, StudyPlan $plan, int $step): void
    {
        $item = $plan->items[$step]->loadMissing('material.storedFile');
        $lastPage = $this->files->pageCount($item->material->storedFile->storage_path);
        $this->on($daysAgo, fn () => $this->progress->completeItem($this->people[$who], $plan, $item, $lastPage));
        $this->points->handleStudyFileCompleted(new StudyFileCompleted($this->people[$who]->id, $plan->id, $item->id, $this->day($daysAgo)));
    }

    private function quiz(int $daysAgo, string $who, StudyPlan $plan, int $step, int $right): void
    {
        $item = $plan->items[$step];
        $quiz = $item->quiz ?? throw new RuntimeException("Il passaggio {$step} non ha un quiz.");
        $answers = [];

        foreach ($quiz->questions as $index => $question) {
            $answers[$question->id] = match (true) {
                $question->isOpenEnded() => ['response' => 'Per non riempire il buffer di chi riceve.', 'self_verified_correct' => $index < $right],
                $index < $right => $question->resolvedCorrectAnswer(),
                default => $question->questionOptions->firstWhere('is_correct', false)?->label,
            };
        }

        $attempt = $this->on($daysAgo, fn (): array => $this->quizzes->submitAttempt($this->people[$who], $plan, $item, $answers))['attempt'];
        $this->points->handleQuizCompleted(new QuizCompleted($this->people[$who]->id, $plan->id, $quiz->id, $attempt->id, (float) $attempt->score_percentage, $attempt->passed, $this->day($daysAgo)));
    }

    /**
     * @param  list<string>  $tags
     */
    private function thread(int $daysAgo, string $who, Course $course, string $title, string $body, array $tags): Thread
    {
        $thread = $this->on($daysAgo, fn (): array => $this->community->createThread($this->people[$who], $course, $title, $body, $tags))['thread'];
        $this->points->handleThreadCreated(new ThreadCreated($thread->id, $course->id, $this->people[$who]->id, $this->day($daysAgo)));

        return $thread;
    }

    private function reply(int $daysAgo, string $who, Thread $thread, string $body): Reply
    {
        $reply = $this->on($daysAgo, fn (): array => $this->community->createReply($this->people[$who], $thread, $body))['reply'];
        $this->points->handleReplyCreated(new ReplyCreated($reply->id, $thread->id, (int) $thread->author_id, $this->people[$who]->id, $this->day($daysAgo)));

        return $reply;
    }

    private function course(string $name): Course
    {
        return Course::query()->where('name', $name)->orderBy('id')->firstOrFail();
    }

    private function day(int $daysAgo): DateTimeImmutable
    {
        return Carbon::now()->subDays($daysAgo)->setTime(17, 20)->toImmutable();
    }

    /**
     * @template T
     *
     * @param  callable(): T  $act
     * @return T
     */
    private function on(int $daysAgo, callable $act): mixed
    {
        Carbon::setTestNow($daysAgo === 0 ? null : $this->day($daysAgo));

        try {
            return $act();
        } finally {
            Carbon::setTestNow();
        }
    }
}
