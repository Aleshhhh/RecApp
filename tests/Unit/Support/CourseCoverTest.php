<?php

declare(strict_types=1);

use App\Support\CourseCover;
use Tests\TestCase;

uses(TestCase::class);

it('draws a course after its subject', function (string $course, string $motif): void {
    expect(CourseCover::motif($course))->toBe($motif);
})->with([
    ['Analisi Matematica', 'curve'],
    ['PROBABILITÀ E STATISTICA', 'curve'],
    ['Fisica Generale', 'incline'],
    ['Fisica Tecnica Ambientale', 'cycle'],
    ['Chimica Ambientale', 'molecule'],
    ['Reti di Telecomunicazioni', 'network'],
    ['Reti Idrauliche', 'contour'],
    ['Teoria dei Segnali e Reti', 'wave'],
    ['Calcolatori Elettronici', 'chip'],
    ['Elettrotecnica', 'circuit'],
    ['Fondamenti di Automatica', 'loop'],
    ['Algoritmi e Strutture Dati in Java', 'tree'],
    ['Ingegneria del SW e Fondamenti Web', 'uml'],
    ['Scienza delle Costruzioni', 'truss'],
    ['Compatibilità Elettromagnetica e Tecniche di Misura', 'gauge'],
    ['Edilizia Sostenibile + Impianti per Efficienza Energetica', 'solid'],
    ['Economia ed Organizzazione Aziendale', 'bars'],
    ['Seminario', 'arcs'],
]);

it('has a drawing for every motif', function (): void {
    foreach (CourseCover::motifs() as $motif) {
        expect(trim(Blade::render('<x-recapp.course-motif :$motif />', ['motif' => $motif])))
            ->toMatch('/<svg[^>]*>\s*<(path|circle|rect|ellipse)/');
    }
});

it('gives neighbouring courses different colours', function (): void {
    $tones = array_map(CourseCover::tone(...), range(16, 23));

    expect(array_unique($tones))->toHaveCount(CourseCover::TONES);
});
