<?php

declare(strict_types=1);

use App\Models\DegreeProgram;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

uses(RefreshDatabase::class);

test('ui select component renders custom dropdown markup backed by native select', function (): void {
    $html = Blade::render(
        <<<'BLADE'
        <x-ui.select name="course_id" id="course_picker" required>
            <option value="">Seleziona insegnamento…</option>
            <option value="1">Analisi Matematica I</option>
            <option value="2">Fondamenti di Informatica</option>
        </x-ui.select>
        BLADE,
    );

    expect($html)
        ->toContain('data-recapp-select')
        ->toContain('recappSelect(')
        ->toContain('aria-haspopup="listbox"')
        ->toContain('role="listbox"')
        ->toContain('name="course_id"')
        ->toContain('id="course_picker"')
        ->toContain('Analisi Matematica I')
        ->toContain('Fondamenti di Informatica')
        ->not->toContain('<?php');
});

test('ui select component preserves compact w-auto overrides without conflicting trigger utility classes', function (): void {
    $html = Blade::render(
        <<<'BLADE'
        <x-ui.select name="level" aria-label="Filtra per livello" class="w-auto rounded-lg py-2">
            <option value="">Tutti i livelli</option>
            <option value="info">Info</option>
        </x-ui.select>
        BLADE,
    );

    preg_match('/<button\b[^>]*x-ref="rsTrigger"[^>]*>/s', $html, $triggerMatch);

    expect($triggerMatch)->not->toBeEmpty();
    expect($html)->toContain('inline-block w-auto max-w-full');
    expect($triggerMatch[0])
        ->toContain('w-auto min-w-[10.5rem]')
        ->toContain('rounded-lg py-2')
        ->not->toContain('rounded-xl')
        ->not->toContain('py-2.5');
});

test('ui select component marks server validation errors cleanly', function (): void {
    $previousErrors = View::shared('errors');
    $errors = new ViewErrorBag;
    $errors->put('default', new MessageBag(['degree_program_id' => ['Seleziona un corso di laurea valido.']]));
    View::share('errors', $errors);

    try {
        $html = Blade::render(
            <<<'BLADE'
            <x-ui.select name="degree_program_id">
                <option value="">Seleziona...</option>
            </x-ui.select>
            BLADE,
        );
    } finally {
        View::share('errors', $previousErrors ?? new ViewErrorBag);
    }

    expect($html)
        ->toContain('hasServerError: true')
        ->toContain('aria-invalid="true"');
});

test('registration page renders custom select menus for degree program and academic years', function (): void {
    $program = DegreeProgram::factory()->create([
        'name' => 'Ingegneria Informatica',
        'code' => 'L-8-INF',
        'is_active' => true,
    ]);

    $response = $this->get(route('identity.register'));

    $response->assertOk()
        ->assertSee('data-recapp-select', false)
        ->assertSee('id="register_degree_program"', false)
        ->assertSee('id="register_year_of_study"', false)
        ->assertSee('id="register_enrollment_year"', false)
        ->assertSee($program->name);
});

test('ui select component tells screen readers the chosen value and the option the keyboard is on, and never widens its form', function (): void {
    $html = Blade::render('<x-ui.select name="course_id"><option value="1">Analisi</option></x-ui.select>');

    preg_match('/<button\b[^>]*x-ref="rsTrigger"[^>]*>/s', $html, $trigger);
    expect($trigger[0])->toContain('role="combobox"')
        ->and(substr_count($html, 'x-bind:aria-activedescendant="_rsActiveId"'))->toBe(2)
        ->and($html)->toContain('x-bind:id="`${_rsListId}-${optIdx}`"')
        ->toContain('relative block w-full contain-inline-size');
});
