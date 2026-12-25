<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Course;
use App\Models\DegreeProgram;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DegreeProgramCatalogSeeder extends Seeder
{
    public const string PROGRAM_AUTOMAZIONE_CODE = 'L8-INF-AUT';

    public const string PROGRAM_SISTEMI_CODE = 'L8-INF-SAI';

    /**
     * Seed Politecnico di Bari L-8 Ingegneria Informatica curricula and their courses idempotently.
     */
    public function run(): void
    {
        $programs = [];

        foreach ($this->degreeProgramDefinitions() as $definition) {
            $program = DegreeProgram::query()->updateOrCreate(
                ['code' => $definition['code']],
                [
                    'name' => $definition['name'],
                    'slug' => Str::slug($definition['name']),
                    'department' => $definition['department'],
                    'duration_years' => $definition['duration_years'],
                    'is_active' => true,
                ],
            );

            $programs[$definition['code']] = $program;
        }

        foreach ($this->courseDefinitions() as $definition) {
            $programIds = array_map(
                static fn (string $programCode): int => $programs[$programCode]->id,
                $definition['programs'],
            );

            $course = Course::query()->updateOrCreate(
                ['code' => $definition['code']],
                [
                    'degree_program_id' => $programIds[0],
                    'name' => $definition['name'],
                    'slug' => Str::slug($definition['name']),
                    'description' => $definition['description'],
                    'credits' => $definition['credits'],
                    'year_of_study' => $definition['year_of_study'],
                    'semester' => $definition['semester'],
                    'is_active' => true,
                ],
            );

            $course->degreePrograms()->sync($programIds);
        }
    }

    /**
     * @return list<array{
     *     code: string,
     *     name: string,
     *     department: string,
     *     duration_years: int
     * }>
     */
    private function degreeProgramDefinitions(): array
    {
        $department = "Dipartimento di Ingegneria Elettrica e dell'Informazione (DEI)";

        return [
            [
                'code' => self::PROGRAM_AUTOMAZIONE_CODE,
                'name' => 'Ingegneria Informatica: Automazione',
                'department' => $department,
                'duration_years' => 3,
            ],
            [
                'code' => self::PROGRAM_SISTEMI_CODE,
                'name' => 'Ingegneria Informatica: Sistemi e Applicazioni Informatiche',
                'department' => $department,
                'duration_years' => 3,
            ],
        ];
    }

    /**
     * @return list<array{
     *     code: string,
     *     name: string,
     *     credits: int,
     *     year_of_study: int,
     *     semester: int,
     *     description: string,
     *     programs: non-empty-list<string>
     * }>
     */
    private function courseDefinitions(): array
    {
        $both = [
            self::PROGRAM_AUTOMAZIONE_CODE,
            self::PROGRAM_SISTEMI_CODE,
        ];

        return [
            // 1° Anno (comune a entrambi i curricula)
            [
                'code' => '2884',
                'name' => 'Algoritmi e Strutture Dati in Java',
                'credits' => 6,
                'year_of_study' => 1,
                'semester' => 2,
                'description' => '60 ore · Secondo Ciclo Semestrale',
                'programs' => $both,
            ],
            [
                'code' => '4000MATBA',
                'name' => 'Analisi Matematica',
                'credits' => 12,
                'year_of_study' => 1,
                'semester' => 1,
                'description' => '120 ore · Ciclo Annuale Unico',
                'programs' => $both,
            ],
            [
                'code' => '4000CHIBA',
                'name' => 'Chimica',
                'credits' => 6,
                'year_of_study' => 1,
                'semester' => 1,
                'description' => '60 ore · Primo Ciclo Semestrale',
                'programs' => $both,
            ],
            [
                'code' => '4000ECORBA',
                'name' => 'Economia ed Organizzazione Aziendale',
                'credits' => 6,
                'year_of_study' => 1,
                'semester' => 1,
                'description' => '60 ore · Primo Ciclo Semestrale',
                'programs' => $both,
            ],
            [
                'code' => '4000FISBA',
                'name' => 'Fisica Generale',
                'credits' => 12,
                'year_of_study' => 1,
                'semester' => 2,
                'description' => '120 ore · Secondo Ciclo Semestrale',
                'programs' => $both,
            ],
            [
                'code' => '4000GALBA',
                'name' => 'Geometria e Algebra',
                'credits' => 6,
                'year_of_study' => 1,
                'semester' => 1,
                'description' => '60 ore · Primo Ciclo Semestrale',
                'programs' => $both,
            ],
            [
                'code' => '4000INFBA',
                'name' => "Informatica per l'Ingegneria",
                'credits' => 6,
                'year_of_study' => 1,
                'semester' => 1,
                'description' => '60 ore · Primo Ciclo Semestrale',
                'programs' => $both,
            ],
            [
                'code' => '2170',
                'name' => 'Inglese',
                'credits' => 3,
                'year_of_study' => 1,
                'semester' => 2,
                'description' => '30 ore · Secondo Ciclo Semestrale',
                'programs' => $both,
            ],

            // 2° Anno (comune a entrambi i curricula)
            [
                'code' => '2185',
                'name' => 'Basi di Dati e Sistemi Informativi',
                'credits' => 9,
                'year_of_study' => 2,
                'semester' => 2,
                'description' => '90 ore · Secondo Ciclo Semestrale',
                'programs' => $both,
            ],
            [
                'code' => '2171',
                'name' => 'Calcolo Numerico',
                'credits' => 6,
                'year_of_study' => 2,
                'semester' => 1,
                'description' => '60 ore · Primo Ciclo Semestrale',
                'programs' => $both,
            ],
            [
                'code' => '2010',
                'name' => 'Elettrotecnica',
                'credits' => 9,
                'year_of_study' => 2,
                'semester' => 1,
                'description' => '90 ore · Primo Ciclo Semestrale',
                'programs' => $both,
            ],
            [
                'code' => '2933',
                'name' => "Fisica dell'Elettromagnetismo e dell'Ottica",
                'credits' => 6,
                'year_of_study' => 2,
                'semester' => 1,
                'description' => '60 ore · Primo Ciclo Semestrale',
                'programs' => $both,
            ],
            [
                'code' => '2159',
                'name' => 'Fondamenti di Automatica',
                'credits' => 12,
                'year_of_study' => 2,
                'semester' => 1,
                'description' => '120 ore · Ciclo Annuale Unico',
                'programs' => $both,
            ],
            [
                'code' => '2182',
                'name' => 'Fondamenti di Elettronica',
                'credits' => 9,
                'year_of_study' => 2,
                'semester' => 2,
                'description' => '90 ore · Secondo Ciclo Semestrale',
                'programs' => $both,
            ],
            [
                'code' => '2174',
                'name' => 'Sistemi Operativi',
                'credits' => 12,
                'year_of_study' => 2,
                'semester' => 1,
                'description' => '120 ore · Ciclo Annuale Unico',
                'programs' => $both,
            ],

            // 3° Anno (comune a entrambi i curricula)
            [
                'code' => '2329',
                'name' => 'Controllo Digitale',
                'credits' => 6,
                'year_of_study' => 3,
                'semester' => 1,
                'description' => '60 ore · Primo Ciclo Semestrale',
                'programs' => $both,
            ],
            [
                'code' => '2172',
                'name' => 'Fondamenti della Misurazione',
                'credits' => 6,
                'year_of_study' => 3,
                'semester' => 1,
                'description' => '60 ore · Primo Ciclo Semestrale',
                'programs' => $both,
            ],
            [
                'code' => '2456',
                'name' => 'Fondamenti di Telecomunicazioni',
                'credits' => 9,
                'year_of_study' => 3,
                'semester' => 1,
                'description' => '90 ore · Primo Ciclo Semestrale',
                'programs' => $both,
            ],

            // 3° Anno — Curriculum Automazione
            [
                'code' => '2633',
                'name' => 'Automazione Industriale',
                'credits' => 6,
                'year_of_study' => 3,
                'semester' => 2,
                'description' => '60 ore · Secondo Ciclo Semestrale',
                'programs' => [self::PROGRAM_AUTOMAZIONE_CODE],
            ],
            [
                'code' => '2124',
                'name' => 'Macchine Elettriche',
                'credits' => 12,
                'year_of_study' => 3,
                'semester' => 2,
                'description' => '120 ore · Secondo Ciclo Semestrale',
                'programs' => [self::PROGRAM_AUTOMAZIONE_CODE],
            ],
            [
                'code' => '2129',
                'name' => 'Meccanica Applicata',
                'credits' => 6,
                'year_of_study' => 3,
                'semester' => 1,
                'description' => '60 ore · Primo Ciclo Semestrale',
                'programs' => [self::PROGRAM_AUTOMAZIONE_CODE],
            ],

            // 3° Anno — Curriculum Sistemi e Applicazioni Informatiche
            [
                'code' => '2183',
                'name' => 'Calcolatori Elettronici',
                'credits' => 6,
                'year_of_study' => 3,
                'semester' => 2,
                'description' => '60 ore · Secondo Ciclo Semestrale',
                'programs' => [self::PROGRAM_SISTEMI_CODE],
            ],
            [
                'code' => '2887',
                'name' => 'Ingegneria del SW e Fondamenti Web',
                'credits' => 12,
                'year_of_study' => 3,
                'semester' => 1,
                'description' => '120 ore · Ciclo Annuale Unico',
                'programs' => [self::PROGRAM_SISTEMI_CODE],
            ],
            [
                'code' => '2176',
                'name' => 'Reti di Telecomunicazioni',
                'credits' => 6,
                'year_of_study' => 3,
                'semester' => 2,
                'description' => '60 ore · Secondo Ciclo Semestrale',
                'programs' => [self::PROGRAM_SISTEMI_CODE],
            ],
        ];
    }
}
