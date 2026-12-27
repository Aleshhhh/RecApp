<?php

declare(strict_types=1);

use App\Contracts\FileStorageContract;
use App\Enums\MaterialType;
use App\Mail\Identity\VerifyRegistrationMail;
use App\Models\Course;
use App\Models\CourseArchive;
use App\Models\CourseEnrollment;
use App\Models\DegreeProgram;
use App\Models\Material;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Reply;
use App\Models\StoredFile;
use App\Models\StudentProfile;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Models\SystemEventLog;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('admin archive and restore routes enforce authorization matrix and record audit logs', function (): void {
    $course = Course::factory()->create(['code' => 'INF-ARC1']);
    $student = User::factory()->create();
    $inactiveAdmin = User::factory()->admin()->inactive()->create();
    $activeAdmin = User::factory()->admin()->create();

    // Guest redirected
    $this->post(route('admin.courses.archive', $course))->assertRedirect(route('identity.login'));
    $this->delete(route('admin.courses.restore', $course))->assertRedirect(route('identity.login'));

    // Student & inactive admin forbidden
    $this->actingAs($student)->post(route('admin.courses.archive', $course))->assertForbidden();
    $this->actingAs($inactiveAdmin)->post(route('admin.courses.archive', $course))->assertForbidden();

    // Active admin archives course
    $this->actingAs($activeAdmin)
        ->postJson(route('admin.courses.archive', $course), ['reason' => 'Chiusura A.A. 2025/2026'])
        ->assertCreated()
        ->assertJsonPath('archived', true)
        ->assertJsonPath('reason', 'Chiusura A.A. 2025/2026');

    expect($course->fresh()->isArchived())->toBeTrue();
    expect(SystemEventLog::query()->ofType('admin.course_archived')->where('actor_user_id', $activeAdmin->id)->exists())->toBeTrue();

    // Duplicate archive rejected cleanly
    $this->actingAs($activeAdmin)
        ->postJson(route('admin.courses.archive', $course))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('course');

    // Admin panel renders archived status
    $this->actingAs($activeAdmin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Gestione archiviazione insegnamenti (RNF-2.5)')
        ->assertSee('INF-ARC1')
        ->assertSee('Archiviato');

    // Student & inactive admin cannot restore
    $this->actingAs($student)->delete(route('admin.courses.restore', $course))->assertForbidden();
    $this->actingAs($inactiveAdmin)->delete(route('admin.courses.restore', $course))->assertForbidden();

    // Active admin restores course
    $this->actingAs($activeAdmin)
        ->deleteJson(route('admin.courses.restore', $course))
        ->assertOk()
        ->assertJsonPath('archived', false);

    expect($course->fresh()->isArchived())->toBeFalse();
    expect(SystemEventLog::query()->ofType('admin.course_restored')->where('actor_user_id', $activeAdmin->id)->exists())->toBeTrue();

    // Restoring non-archived course fails with 422
    $this->actingAs($activeAdmin)
        ->deleteJson(route('admin.courses.restore', $course))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('course');
});

test('archived course preserves historical read-only access for enrolled students and blocks every mutation', function (): void {
    $fileStorage = Mockery::mock(FileStorageContract::class);
    $fileStorage->shouldReceive('temporaryUrl')->andReturn('https://silo.local/signed-historical.pdf');
    $this->app->instance(FileStorageContract::class, $fileStorage);

    $program = DegreeProgram::factory()->create();
    $course = Course::factory()->create(['degree_program_id' => $program->id, 'name' => 'Algoritmi Storici']);
    $activeCourse = Course::factory()->create(['degree_program_id' => $program->id, 'name' => 'Algoritmi Attivi']);

    $author = User::factory()->create();
    $peer = User::factory()->create();
    $outsider = User::factory()->create();
    $admin = User::factory()->admin()->create();

    foreach ([$author, $peer] as $enrolledUser) {
        StudentProfile::factory()->create(['user_id' => $enrolledUser->id, 'degree_program_id' => $program->id]);
        CourseEnrollment::factory()->create(['user_id' => $enrolledUser->id, 'course_id' => $course->id, 'is_elective' => true]);
        CourseEnrollment::factory()->create(['user_id' => $enrolledUser->id, 'course_id' => $activeCourse->id, 'is_elective' => false]);
    }

    $storedFile = StoredFile::factory()->create(['uploader_id' => $author->id]);
    $material = Material::factory()->create([
        'course_id' => $course->id,
        'author_id' => $author->id,
        'stored_file_id' => $storedFile->id,
        'title' => 'Dispensa Storica',
    ]);
    $plan = StudyPlan::factory()->create([
        'course_id' => $course->id,
        'author_id' => $author->id,
        'is_public' => true,
        'title' => 'Piano Storico',
    ]);
    $item = StudyPlanItem::factory()->create([
        'study_plan_id' => $plan->id,
        'material_id' => $material->id,
        'position' => 1,
    ]);
    $quiz = Quiz::factory()->create(['study_plan_item_id' => $item->id]);
    $question = Question::factory()->withOptions(['A', 'B'], 'A')->create(['quiz_id' => $quiz->id]);

    $thread = Thread::factory()->create([
        'course_id' => $course->id,
        'author_id' => $author->id,
        'stored_file_id' => $storedFile->id,
        'title' => 'Discussione Storica',
    ]);
    $reply = Reply::factory()->create([
        'thread_id' => $thread->id,
        'author_id' => $peer->id,
    ]);

    CourseArchive::factory()->create([
        'course_id' => $course->id,
        'archived_by_user_id' => $admin->id,
        'reason' => 'Corso sostituito nel nuovo ordinamento',
    ]);

    // READS succeed for enrolled student
    $this->actingAs($author)
        ->get(route('materials.subjects', ['scope' => 'enrolled']))
        ->assertOk()
        ->assertSee('Algoritmi Storici')
        ->assertSee('Archiviato · Sola lettura');

    $this->actingAs($author)
        ->get(route('materials.subjects', ['scope' => 'all']))
        ->assertOk()
        ->assertSee('Algoritmi Attivi')
        ->assertDontSee('Algoritmi Storici');

    $this->actingAs($author)
        ->get(route('materials.subjects', ['scope' => 'archived']))
        ->assertOk()
        ->assertSee('Algoritmi Storici')
        ->assertDontSee('Algoritmi Attivi');

    $this->actingAs($author)
        ->get(route('materials.subject', $course))
        ->assertOk()
        ->assertSee('Corso sostituito nel nuovo ordinamento')
        ->assertSee('Dispensa Storica');

    $this->actingAs($author)
        ->getJson(route('materials.download', $material))
        ->assertOk()
        ->assertJsonPath('url', 'https://silo.local/signed-historical.pdf');

    $this->actingAs($peer)
        ->get(route('study-plans.show', $plan))
        ->assertOk()
        ->assertSee('Piano Storico')
        ->assertSee('sola lettura storica');

    $this->actingAs($peer)
        ->getJson(route('study-plans.items.pdf-url', ['studyPlan' => $plan, 'item' => $item]))
        ->assertOk()
        ->assertJsonPath('url', 'https://silo.local/signed-historical.pdf');

    $this->actingAs($peer)
        ->get(route('community.show', $thread))
        ->assertOk()
        ->assertSee('Discussione Storica')
        ->assertSee('sola lettura storica');

    $this->actingAs($peer)
        ->getJson(route('community.threads.attachment', $thread))
        ->assertOk()
        ->assertJsonPath('url', 'https://silo.local/signed-historical.pdf');

    // MUTATIONS blocked server-side
    $this->actingAs($outsider)
        ->postJson(route('materials.courses.enroll', $course))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('course');

    $this->actingAs($author)
        ->deleteJson(route('materials.courses.unenroll', $course))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('course');

    $fakePdf = UploadedFile::fake()->createWithContent('test.pdf', '%PDF-1.4 content');
    $this->actingAs($author)
        ->postJson(route('materials.store'), [
            'course_id' => $course->id,
            'title' => 'Nuovo File Vietato',
            'type' => MaterialType::Notes->value,
            'academic_year' => '2026/2027',
            'file' => $fakePdf,
        ])
        ->assertForbidden();

    $this->actingAs($author)
        ->deleteJson(route('materials.destroy', $material))
        ->assertForbidden();

    $this->actingAs($author)
        ->postJson(route('study-plans.store'), [
            'course_id' => $course->id,
            'title' => 'Nuovo Piano Vietato',
            'items' => [['material_id' => $material->id]],
        ])
        ->assertForbidden();

    $this->actingAs($author)
        ->patch(route('study-plans.update', $plan), ['title' => 'Modifica Vietata'])
        ->assertForbidden();

    $this->actingAs($author)
        ->delete(route('study-plans.destroy', $plan))
        ->assertForbidden();

    $this->actingAs($peer)
        ->post(route('study-plans.clone', $plan))
        ->assertForbidden();

    $this->actingAs($author)
        ->postJson(route('study-plans.items.page', ['studyPlan' => $plan, 'item' => $item]), ['page' => 2])
        ->assertForbidden();

    $this->actingAs($author)
        ->postJson(route('study-plans.items.complete', ['studyPlan' => $plan, 'item' => $item]), ['page' => 2])
        ->assertForbidden();

    $this->actingAs($author)
        ->postJson(route('study-plans.quiz.submit', ['studyPlan' => $plan, 'item' => $item]), [
            'answers' => [$question->id => 'A'],
        ])
        ->assertForbidden();

    $this->actingAs($author)
        ->postJson(route('study-plans.questions.report', ['studyPlan' => $plan, 'question' => $question]), [
            'reason' => 'Errore storico',
        ])
        ->assertForbidden();

    $this->actingAs($author)
        ->postJson(route('community.store'), [
            'course_id' => $course->id,
            'title' => 'Thread Vietato',
            'body' => 'Non dovrebbe essere consentito aprire thread.',
        ])
        ->assertForbidden();

    $this->actingAs($peer)
        ->postJson(route('community.reply', $thread), [
            'body' => 'Risposta vietata su corso archiviato.',
        ])
        ->assertForbidden();

    $this->actingAs($author)
        ->patchJson(route('community.close', $thread))
        ->assertForbidden();

    $this->actingAs($author)
        ->patchJson(route('community.replies.mark-correct', ['thread' => $thread, 'reply' => $reply]))
        ->assertForbidden();

    // Restoring re-enables mutations
    $this->actingAs($admin)->deleteJson(route('admin.courses.restore', $course))->assertOk();
    $this->actingAs($peer)
        ->postJson(route('community.reply', $thread), [
            'body' => 'Risposta nuovamente consentita dopo il ripristino.',
        ])
        ->assertCreated();
});

test('newly registered student is not auto-enrolled into archived courses of their degree program', function (): void {
    $program = DegreeProgram::factory()->create(['is_active' => true]);
    $activeCourse = Course::factory()->create(['degree_program_id' => $program->id, 'year_of_study' => 1, 'is_active' => true]);
    $archivedCourse = Course::factory()->create(['degree_program_id' => $program->id, 'year_of_study' => 1, 'is_active' => true]);
    CourseArchive::factory()->create(['course_id' => $archivedCourse->id]);

    Mail::fake();

    $this->post(route('identity.register.submit'), [
        'first' => 'Giulia',
        'last' => 'Verdi',
        'username' => 'giulia.verdi.r2',
        'email' => 'giulia.verdi.r2@studenti.poliba.it',
        'password' => 'Sicura2026!',
        'password_confirmation' => 'Sicura2026!',
        'degree_program_id' => $program->id,
        'year_of_study' => 1,
    ])->assertRedirect(route('identity.login'));

    $verificationUrl = '';
    Mail::assertSent(VerifyRegistrationMail::class, static function (VerifyRegistrationMail $mail) use (&$verificationUrl): bool {
        $verificationUrl = $mail->verificationUrl;

        return true;
    });

    $this->get($verificationUrl)->assertRedirect(route('dashboard'));

    $student = User::query()->where('username', 'giulia.verdi.r2')->firstOrFail();
    $enrolledIds = CourseEnrollment::query()->where('user_id', $student->id)->pluck('course_id')->all();

    expect($enrolledIds)->toContain($activeCourse->id)
        ->and($enrolledIds)->not->toContain($archivedCourse->id);
});
