<?php

declare(strict_types=1);

use App\Enums\MaterialType;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Material;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('combined search filters intersect course, type, academic year, author, title, and date range accurately', function (): void {
    $courseA = Course::factory()->create(['name' => 'Analisi Matematica I']);
    $courseB = Course::factory()->create(['name' => 'Fisica I']);

    $authorAlice = User::factory()->create(['name' => 'Alice Bianchi', 'username' => 'alice.bianchi']);
    $authorBob = User::factory()->create(['name' => 'Bob Verdi', 'username' => 'bob.verdi']);
    $viewer = User::factory()->create();

    CourseEnrollment::factory()->create(['user_id' => $viewer->id, 'course_id' => $courseA->id]);
    CourseEnrollment::factory()->create(['user_id' => $viewer->id, 'course_id' => $courseB->id]);

    $target = Material::factory()->create([
        'course_id' => $courseA->id,
        'author_id' => $authorAlice->id,
        'title' => 'Esercizi Serie di Fourier',
        'type' => MaterialType::SolvedExercises,
        'academic_year' => '2025/2026',
        'download_count' => 50,
        'created_at' => '2026-12-10 10:00:00',
    ]);

    // Decoys differing on one criterion each
    Material::factory()->create([
        'course_id' => $courseB->id,
        'author_id' => $authorAlice->id,
        'title' => 'Esercizi Serie di Fourier',
        'type' => MaterialType::SolvedExercises,
        'academic_year' => '2025/2026',
        'created_at' => '2026-12-10 10:00:00',
    ]);
    Material::factory()->create([
        'course_id' => $courseA->id,
        'author_id' => $authorBob->id,
        'title' => 'Esercizi Serie di Fourier',
        'type' => MaterialType::SolvedExercises,
        'academic_year' => '2025/2026',
        'created_at' => '2026-12-10 10:00:00',
    ]);
    Material::factory()->create([
        'course_id' => $courseA->id,
        'author_id' => $authorAlice->id,
        'title' => 'Dispensa Serie di Fourier',
        'type' => MaterialType::Handouts,
        'academic_year' => '2025/2026',
        'created_at' => '2026-12-10 10:00:00',
    ]);
    Material::factory()->create([
        'course_id' => $courseA->id,
        'author_id' => $authorAlice->id,
        'title' => 'Esercizi Serie di Fourier',
        'type' => MaterialType::SolvedExercises,
        'academic_year' => '2024/2025',
        'created_at' => '2026-12-10 10:00:00',
    ]);
    Material::factory()->create([
        'course_id' => $courseA->id,
        'author_id' => $authorAlice->id,
        'title' => 'Esercizi Serie di Fourier',
        'type' => MaterialType::SolvedExercises,
        'academic_year' => '2025/2026',
        'created_at' => '2026-11-01 10:00:00',
    ]);

    $this->actingAs($viewer)
        ->getJson(route('materials.index', [
            'course' => $courseA->id,
            'type' => MaterialType::SolvedExercises->value,
            'academic_year' => '2025/2026',
            'author' => 'Alice',
            'q' => 'Fourier',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-20',
            'sort' => 'downloads',
        ]))
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('materials.0.id', $target->id);

    $this->actingAs($viewer)
        ->get(route('materials.index', ['course' => $courseA->id, 'q' => 'Fourier']))
        ->assertOk()
        ->assertSee('Esercizi Serie di Fourier');

    // mine=1 shows only viewer's own uploads
    $ownMaterial = Material::factory()->create([
        'course_id' => $courseA->id,
        'author_id' => $viewer->id,
        'title' => 'Miei Appunti Personali',
    ]);

    $this->actingAs($viewer)
        ->getJson(route('materials.index', ['mine' => '1']))
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('materials.0.id', $ownMaterial->id);
});

test('enforces course enrollment isolation on search and authenticated Silo download while incrementing download_count', function (): void {
    Storage::fake('s3');
    Storage::disk('s3')->buildTemporaryUrlsUsing(
        fn (string $path, DateTimeInterface $expiration): string => sprintf(
            'https://silo.local/recapp/%s?expires=%d&X-Amz-Signature=dltest',
            ltrim($path, '/'),
            $expiration->getTimestamp(),
        ),
    );

    $enrolledCourse = Course::factory()->create();
    $otherCourse = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $enrolledCourse->id]);

    $visibleMaterial = Material::factory()->create([
        'course_id' => $enrolledCourse->id,
        'title' => 'Dispensa Visibile',
        'download_count' => 0,
    ]);
    $hiddenMaterial = Material::factory()->create([
        'course_id' => $otherCourse->id,
        'title' => 'Dispensa Nascosta',
    ]);

    $this->actingAs($student)
        ->get(route('materials.index'))
        ->assertOk()
        ->assertSee($visibleMaterial->title)
        ->assertDontSee($hiddenMaterial->title);

    $this->actingAs($student)
        ->getJson(route('materials.index', ['course' => $otherCourse->id]))
        ->assertForbidden();

    $this->actingAs($student)
        ->getJson(route('materials.download', $hiddenMaterial))
        ->assertForbidden();

    $this->actingAs($student)
        ->getJson(route('materials.download', $visibleMaterial))
        ->assertOk()
        ->assertJsonPath('download_count', 1)
        ->assertJsonStructure(['url', 'original_name', 'download_count']);

    $this->actingAs($student)
        ->get(route('materials.download', $visibleMaterial))
        ->assertRedirect();

    expect($visibleMaterial->refresh()->download_count)->toBe(2);
});

test('course materials tab filters and renders real materials with download action', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $notes = Material::factory()->create([
        'course_id' => $course->id,
        'title' => 'Appunti Teoremi',
        'type' => MaterialType::Notes,
    ]);
    $maps = Material::factory()->create([
        'course_id' => $course->id,
        'title' => 'Mappa Concettuale Grafi',
        'type' => MaterialType::ConceptMaps,
    ]);

    $this->actingAs($student)
        ->get(route('materials.subject', ['course' => $course, 'tab' => 'materials', 'type' => MaterialType::Notes->value]))
        ->assertOk()
        ->assertSee($notes->title)
        ->assertDontSee($maps->title);
});

test('delete button exposes the destroy URL and title through data attributes', function (): void {
    $course = Course::factory()->create();
    $author = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $author->id, 'course_id' => $course->id]);
    $material = Material::factory()->create([
        'course_id' => $course->id,
        'author_id' => $author->id,
        'title' => 'Appunti "di" Rossi\'s <b>',
    ]);

    $this->actingAs($author)
        ->get(route('materials.index'))
        ->assertOk()
        ->assertDontSee('@js(', false)
        ->assertSee('data-url="'.route('materials.destroy', $material).'"', false)
        ->assertSee('data-title="'.e($material->title).'"', false);
});

test('material download asks the storage for an attachment named like the original file', function (): void {
    Storage::fake('s3');
    Storage::disk('s3')->buildTemporaryUrlsUsing(
        fn (string $path, DateTimeInterface $expiration, array $options): string => 'https://silo.local/f?'.http_build_query($options),
    );

    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    $material = Material::factory()->create(['course_id' => $course->id]);
    $material->storedFile->update(['original_name' => 'Perché "no".pdf']);

    $url = $this->actingAs($student)->getJson(route('materials.download', $material))->assertOk()->json('url');
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    expect($query['ResponseContentDisposition'])
        ->toBe('attachment; filename="Perche \\"no\\".pdf"; filename*=utf-8\'\'Perch%C3%A9%20%22no%22.pdf');
});

test('percent signs, underscores and backslashes are searched as plain text', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    foreach (['Sconto 50% sul canone', 'Nomi snake_case', 'Percorso C:\\temp', 'Appunti semplici'] as $title) {
        Material::factory()->create(['course_id' => $course->id, 'title' => $title, 'description' => null]);
    }

    foreach (['%' => 'Sconto 50% sul canone', '_' => 'Nomi snake_case', '\\' => 'Percorso C:\\temp', 'SEMPL' => 'Appunti semplici'] as $term => $title) {
        $found = $this->actingAs($student)->getJson(route('materials.index', ['q' => $term]))->assertOk()->json('materials.*.title');
        expect($found)->toBe([$title]);
    }
});

test('words are found in any order, in the title or in the description, whatever the accents and the capitals', function (): void {
    $course = Course::factory()->create(['name' => 'Reti', 'professor_name' => 'Niccolò Bianchi']);
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    $author = User::factory()->create(['name' => 'Zoé D’Aquila', 'username' => 'zoe.daquila']);
    $title = 'Complessità delle reti';
    Material::factory()->create(['course_id' => $course->id, 'author_id' => $author->id, 'title' => $title, 'description' => 'Perché serve l’algoritmo di Dijkstra']);
    Material::factory()->create(['course_id' => $course->id, 'title' => 'Altro', 'description' => null]);
    $titles = fn (array $filters): array => $this->actingAs($student)->getJson(route('materials.index', $filters))->assertOk()->json('materials.*.title');

    foreach (['reti complessita', 'COMPLESSITÀ', 'dijkstra  reti', "perche l'algoritmo", 'compl'] as $text) {
        expect($titles(['q' => $text]))->toBe([$title], $text);
    }
    expect($titles(['q' => 'reti fourier']))->toBe([])
        ->and($titles(['q' => '   ']))->toHaveCount(2)
        ->and($titles(['author' => "d'aquila zoe"]))->toBe([$title]);

    // Courses and discussions are searched in the same way.
    $this->getJson(route('materials.subjects', ['q' => 'bianchi niccolo']))->assertOk()->assertJsonCount(1, 'courses');
    $this->getJson(route('materials.subjects', ['q' => 'verdi niccolo']))->assertOk()->assertJsonCount(0, 'courses');
    $thread = Thread::factory()->create(['course_id' => $course->id, 'title' => 'Perché tre messaggi?', 'body' => 'Handshake di TCP']);
    $this->get(route('community.index', ['q' => 'tcp perche']))->assertOk()->assertSee($thread->title);
    $this->get(route('community.index', ['q' => 'udp perche']))->assertOk()->assertDontSee($thread->title);
});
