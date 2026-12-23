<?php

declare(strict_types=1);

namespace App\Services\Frontend;

final class DemoCatalogService
{
    public const string DEMO_EMAIL = 'giulia.rinaldi@studenti.poliba.it';

    public const string DEMO_PASSWORD = 'RecappDemo24!';

    /**
     * @return list<string>
     */
    public function degrees(): array
    {
        return [
            'Ingegneria Informatica',
            'Ingegneria Gestionale',
            'Ingegneria Elettronica',
            'Ingegneria Meccanica',
            'Ingegneria Civile',
            'Architettura',
        ];
    }

    /**
     * @return list<array{id: string, name: string, short: string, domain: string, degrees: list<string>}>
     */
    public function universities(): array
    {
        return [
            [
                'id' => 'poliba',
                'name' => 'Politecnico di Bari',
                'short' => 'POLIBA',
                'domain' => 'studenti.poliba.it',
                'degrees' => $this->degrees(),
            ],
        ];
    }

    /**
     * @return list<array{id: string, name: string, year: int, description: string, icon: string, color: string, degrees: list<int>}>
     */
    public function subjects(): array
    {
        return [
            [
                'id' => 'analisi',
                'name' => 'Analisi Matematica',
                'year' => 1,
                'description' => 'Limiti, continuità, calcolo differenziale e integrale per funzioni di una variabile.',
                'icon' => 'sigma',
                'color' => 'violet',
                'degrees' => [0, 1, 2, 3, 4, 5],
            ],
            [
                'id' => 'programmazione',
                'name' => 'Programmazione',
                'year' => 1,
                'description' => 'Algoritmi, strutture dati e fondamenti di programmazione imperativa.',
                'icon' => 'code',
                'color' => 'blue',
                'degrees' => [0, 1, 2],
            ],
            [
                'id' => 'fisica',
                'name' => 'Fisica',
                'year' => 1,
                'description' => 'Meccanica, dinamica e principi di conservazione, con esercizi guidati.',
                'icon' => 'atom',
                'color' => 'teal',
                'degrees' => [0, 1, 2, 3, 4, 5],
            ],
            [
                'id' => 'geometria',
                'name' => 'Geometria',
                'year' => 1,
                'description' => 'Spazi vettoriali, matrici e geometria analitica del piano e dello spazio.',
                'icon' => 'shapes',
                'color' => 'orange',
                'degrees' => [0, 1, 2, 3, 4, 5],
            ],
            [
                'id' => 'algebra',
                'name' => 'Algebra',
                'year' => 1,
                'description' => 'Strutture algebriche, relazioni e aritmetica modulare.',
                'icon' => 'layers',
                'color' => 'pink',
                'degrees' => [0, 1, 2, 4],
            ],
            [
                'id' => 'reti',
                'name' => 'Reti di Calcolatori',
                'year' => 2,
                'description' => 'Architetture di rete, protocolli Internet e modelli di comunicazione.',
                'icon' => 'network',
                'color' => 'blue',
                'degrees' => [0, 2],
            ],
        ];
    }

    /**
     * @return array{id: string, name: string, year: int, description: string, icon: string, color: string, degrees: list<int>}|null
     */
    public function subjectById(string $id): ?array
    {
        foreach ($this->subjects() as $subject) {
            if ($subject['id'] === $id) {
                return $subject;
            }
        }

        return null;
    }

    /**
     * @return list<array{key: string, label: string}>
     */
    public function subjectTabs(): array
    {
        return [
            ['key' => '', 'label' => 'Panoramica'],
            ['key' => 'leaderboard', 'label' => 'Leaderboard'],
            ['key' => 'plans', 'label' => 'Piani di studio'],
            ['key' => 'materials', 'label' => 'Materiale didattico'],
            ['key' => 'community', 'label' => 'Community'],
        ];
    }

    public function defaultDemoEmail(): string
    {
        return self::DEMO_EMAIL;
    }
}
