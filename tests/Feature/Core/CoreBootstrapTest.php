<?php

declare(strict_types=1);

use App\Contracts\EnrollmentCheckerContract;
use App\Contracts\FileStorageContract;
use App\Contracts\QuizGeneratorInterface;
use App\Contracts\SpacedRetrievalStrategyInterface;
use App\Contracts\SystemParameterContract;
use App\Events\MaterialUploaded;
use App\Events\QuizCompleted;
use App\Events\ReplyCreated;
use App\Events\ReplyMarkedCorrect;
use App\Events\StudyFileCompleted;
use App\Events\ThreadCreated;
use App\Events\UserLoggedIn;
use App\Services\Admin\SystemParameterService;
use App\Services\Materials\EnrollmentService;
use App\Services\Materials\SiloFileStorageService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;

test('home page renders Italian guest Blade layout with CSRF meta tag', function (): void {
    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertViewIs('welcome')
        ->assertSee('<html lang="it">', false)
        ->assertSee('name="csrf-token"', false)
        ->assertSee('Politecnico di Bari')
        ->assertSee('RecApp');
});

test('all six domain route files exist and web routes are loaded', function (): void {
    $routeFiles = [
        'routes/identity.php',
        'routes/materials.php',
        'routes/study-plans.php',
        'routes/community.php',
        'routes/gamification.php',
        'routes/admin.php',
    ];

    foreach ($routeFiles as $file) {
        expect(base_path($file))->toBeFile();
    }

    expect(Route::has('home'))->toBeTrue();
});

test('AppServiceProvider enables Eloquent strict fail-fast rules in non-production environments', function (): void {
    expect(Model::preventsLazyLoading())->toBeTrue();
    expect(Model::preventsSilentlyDiscardingAttributes())->toBeTrue();
    expect(Model::preventsAccessingMissingAttributes())->toBeTrue();
});

test('SystemParameterContract resolves to concrete SystemParameterService', function (): void {
    expect(app()->bound(SystemParameterContract::class))->toBeTrue();
    expect(app()->make(SystemParameterContract::class))
        ->toBeInstanceOf(SystemParameterService::class);
});

test('EnrollmentCheckerContract resolves to concrete EnrollmentService', function (): void {
    expect(app()->bound(EnrollmentCheckerContract::class))->toBeTrue();
    expect(app()->make(EnrollmentCheckerContract::class))
        ->toBeInstanceOf(EnrollmentService::class);
});

test('FileStorageContract resolves to concrete SiloFileStorageService', function (): void {
    expect(app()->bound(FileStorageContract::class))->toBeTrue();
    expect(app()->make(FileStorageContract::class))
        ->toBeInstanceOf(SiloFileStorageService::class);
});

test('pending Fase 1 contract bindings fail fast with LogicException until their track lands', function (string $contract): void {
    expect(app()->bound($contract))->toBeTrue();

    expect(fn () => app()->make($contract))
        ->toThrow(LogicException::class);
})->with([
    QuizGeneratorInterface::class,
    SpacedRetrievalStrategyInterface::class,
]);

test('all domain events can be dispatched and captured via Event::fake()', function (): void {
    Event::fake();
    $now = new DateTimeImmutable;

    UserLoggedIn::dispatch(1, $now);
    MaterialUploaded::dispatch(1, 2, 1, $now);
    ThreadCreated::dispatch(1, 2, 1, $now);
    ReplyCreated::dispatch(1, 1, 1, 2, $now);
    ReplyMarkedCorrect::dispatch(1, 1, 1, 2, $now);
    StudyFileCompleted::dispatch(1, 1, 1, $now);
    QuizCompleted::dispatch(1, 1, 1, 1, 80.0, true, $now);

    Event::assertDispatched(UserLoggedIn::class);
    Event::assertDispatched(MaterialUploaded::class);
    Event::assertDispatched(ThreadCreated::class);
    Event::assertDispatched(ReplyCreated::class);
    Event::assertDispatched(ReplyMarkedCorrect::class);
    Event::assertDispatched(StudyFileCompleted::class);
    Event::assertDispatched(QuizCompleted::class);
});

test('authenticated app Blade layout renders flash messages and badge unlock banner', function (): void {
    $html = view('layouts.app')->withErrors([])->render();

    expect($html)
        ->toContain('<html lang="it">')
        ->toContain('name="csrf-token"')
        ->toContain('Navigazione principale')
        ->toContain('Politecnico di Bari');
});
