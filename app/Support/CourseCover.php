<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Every course is a notebook (ADR-013): the colour comes from its id, the drawing on the cover from its subject.
 */
final class CourseCover
{
    /** Colours in resources/scss/_covers.scss. */
    public const int TONES = 8;

    /**
     * The first match wins, so the order matters: "Reti Idrauliche" is water, "Teoria dei Segnali e Reti" is waves.
     *
     * @var array<string, string>
     */
    private const array SUBJECTS = [
        'letters' => 'ingles|english|\blingua\b',
        'scales' => 'diritto|\bethics\b',
        'airfoil' => '\bvolo\b|aeronaut|aerospaz|avionic|propuls|naval',
        'solid' => 'disegno|\bcad\b|\bbim\b|rappresentazione|architett|edilizi|aided design|stampa 3d',
        'cycle' => 'fisica tecnica|termo|fluidodinam|energetic|energy systems|macchine a fluido',
        'molecule' => 'chimic|chemistry|istolog|fisiolog|metallurg|tecnologi.* dei materiali',
        'contour' => 'idraul|idric|geolog|geotec|geoing|topogra|rilevam|cartogra|territor|urbanistic|strade|mobilit|sanitaria',
        'neurons' => 'intelligenza|intelligenti|artificial intelligence|machine learning|data science',
        'cylinder' => 'basi di dati|database|bioinformatica',
        'network' => '^reti\b|network',
        'gauge' => 'misur|measure|strumentaz',
        'wave' => 'segnal|telecomunic|elettromagnet|microonde|radiazion|quantistic|\baudio\b|suono|musica',
        'film' => 'audiovis|video|game|virtual|contenuti|interattiv|mixed reality',
        'chip' => 'calcolator|sistemi operativi|embedded|cyber',
        'circuit' => 'circuit|elettrotec|elettron|elettric|electric',
        'loop' => 'automatic|automazion|controll|robotic',
        'uml' => 'software|\bsw\b|\bweb\b',
        'tree' => 'algoritm|programm|informatica|comput|strutture dati',
        'truss' => 'costruzion|struttur|cantiere|meccanica dei materiali',
        'incline' => 'fisic|physics|razionale',
        'gear' => 'meccanic|macchine|manufactur|impiant|manutenz',
        'bars' => 'econom|gestion|impresa|business|management|accounting|valutazione|estimo|leadership|qualit|operations|processi',
        'curve' => 'analisi|matemat|mathemat|algebra|geometr|calcolo|numeri|statistic|ottimizz',
    ];

    private const string OTHER = 'arcs';

    public static function tone(int $courseId): int
    {
        return $courseId % self::TONES;
    }

    public static function motif(string $courseName): string
    {
        foreach (self::SUBJECTS as $motif => $words) {
            if (preg_match("/{$words}/iu", $courseName) === 1) {
                return $motif;
            }
        }

        return self::OTHER;
    }

    /**
     * @return list<string>
     */
    public static function motifs(): array
    {
        return [...array_keys(self::SUBJECTS), self::OTHER];
    }
}
