<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\GamificationEventType;
use App\Models\Badge;
use App\Models\BadgeRule;
use Illuminate\Database\Seeder;

class BadgeSeeder extends Seeder
{
    public function run(): void
    {
        /** @var list<array{slug: string, name: string, description: string, points: int, icon_key: string, sort_order: int, event_type: GamificationEventType, metric: string, threshold: int}> $catalog */
        $catalog = [
            [
                'slug' => 'primo-passo',
                'name' => 'Primo Passo',
                'description' => 'Hai effettuato il tuo primo accesso su RecApp.',
                'points' => 10,
                'icon_key' => 'sparkles',
                'sort_order' => 1,
                'event_type' => GamificationEventType::Login,
                'metric' => BadgeRule::METRIC_COUNT,
                'threshold' => 1,
            ],
            [
                'slug' => 'costanza-5',
                'name' => 'Costanza 5',
                'description' => 'Hai mantenuto una streak di 5 giorni consecutivi di accesso.',
                'points' => 25,
                'icon_key' => 'zap',
                'sort_order' => 2,
                'event_type' => GamificationEventType::Login,
                'metric' => BadgeRule::METRIC_STREAK,
                'threshold' => 5,
            ],
            [
                'slug' => 'costanza-10',
                'name' => 'Costanza 10',
                'description' => 'Hai mantenuto una streak di 10 giorni consecutivi di accesso.',
                'points' => 50,
                'icon_key' => 'zap',
                'sort_order' => 3,
                'event_type' => GamificationEventType::Login,
                'metric' => BadgeRule::METRIC_STREAK,
                'threshold' => 10,
            ],
            [
                'slug' => 'costanza-20',
                'name' => 'Costanza 20',
                'description' => 'Hai mantenuto una streak di 20 giorni consecutivi di accesso.',
                'points' => 100,
                'icon_key' => 'zap',
                'sort_order' => 4,
                'event_type' => GamificationEventType::Login,
                'metric' => BadgeRule::METRIC_STREAK,
                'threshold' => 20,
            ],
            [
                'slug' => 'costanza-50',
                'name' => 'Costanza 50',
                'description' => 'Hai mantenuto una streak di 50 giorni consecutivi di accesso.',
                'points' => 250,
                'icon_key' => 'star',
                'sort_order' => 5,
                'event_type' => GamificationEventType::Login,
                'metric' => BadgeRule::METRIC_STREAK,
                'threshold' => 50,
            ],
            [
                'slug' => 'costanza-100',
                'name' => 'Costanza 100',
                'description' => 'Hai mantenuto una streak di 100 giorni consecutivi di accesso.',
                'points' => 500,
                'icon_key' => 'trophy',
                'sort_order' => 6,
                'event_type' => GamificationEventType::Login,
                'metric' => BadgeRule::METRIC_STREAK,
                'threshold' => 100,
            ],
            [
                'slug' => 'primo-contributo',
                'name' => 'Primo Contributo',
                'description' => 'Hai condiviso il tuo primo materiale didattico con la community.',
                'points' => 20,
                'icon_key' => 'upload',
                'sort_order' => 7,
                'event_type' => GamificationEventType::MaterialUploaded,
                'metric' => BadgeRule::METRIC_COUNT,
                'threshold' => 1,
            ],
            [
                'slug' => 'archivista',
                'name' => 'Archivista',
                'description' => 'Hai caricato 10 materiali didattici validi.',
                'points' => 100,
                'icon_key' => 'folder-open',
                'sort_order' => 8,
                'event_type' => GamificationEventType::MaterialUploaded,
                'metric' => BadgeRule::METRIC_COUNT,
                'threshold' => 10,
            ],
            [
                'slug' => 'curioso',
                'name' => 'Curioso',
                'description' => 'Hai pubblicato la tua prima discussione nella community.',
                'points' => 10,
                'icon_key' => 'message-circle',
                'sort_order' => 9,
                'event_type' => GamificationEventType::ThreadPublished,
                'metric' => BadgeRule::METRIC_COUNT,
                'threshold' => 1,
            ],
            [
                'slug' => 'collaboratore',
                'name' => 'Collaboratore',
                'description' => 'Hai pubblicato 5 risposte utili alle discussioni dei tuoi colleghi.',
                'points' => 30,
                'icon_key' => 'messages-square',
                'sort_order' => 10,
                'event_type' => GamificationEventType::ReplyPublished,
                'metric' => BadgeRule::METRIC_COUNT,
                'threshold' => 5,
            ],
            [
                'slug' => 'tutor',
                'name' => 'Tutor',
                'description' => '10 tue risposte sono state segnate come soluzione corretta.',
                'points' => 150,
                'icon_key' => 'graduation-cap',
                'sort_order' => 11,
                'event_type' => GamificationEventType::ReplyMarkedCorrect,
                'metric' => BadgeRule::METRIC_COUNT,
                'threshold' => 10,
            ],
            [
                'slug' => 'lettore-attivo',
                'name' => 'Lettore Attivo',
                'description' => 'Hai completato 5 file all\'interno dei piani di studio.',
                'points' => 30,
                'icon_key' => 'book-open',
                'sort_order' => 12,
                'event_type' => GamificationEventType::FileCompleted,
                'metric' => BadgeRule::METRIC_COUNT,
                'threshold' => 5,
            ],
            [
                'slug' => 'maestro-del-ripasso',
                'name' => 'Maestro del Ripasso',
                'description' => 'Hai superato 5 quiz di verifica nei piani di studio.',
                'points' => 50,
                'icon_key' => 'list-checks',
                'sort_order' => 13,
                'event_type' => GamificationEventType::QuizCompleted,
                'metric' => BadgeRule::METRIC_COUNT,
                'threshold' => 5,
            ],
        ];

        foreach ($catalog as $entry) {
            $badge = Badge::query()->updateOrCreate(
                ['slug' => $entry['slug']],
                [
                    'name' => $entry['name'],
                    'description' => $entry['description'],
                    'points' => $entry['points'],
                    'icon_key' => $entry['icon_key'],
                    'is_active' => true,
                    'sort_order' => $entry['sort_order'],
                ],
            );

            BadgeRule::query()->updateOrCreate(
                [
                    'badge_id' => $badge->id,
                    'event_type' => $entry['event_type']->value,
                    'metric' => $entry['metric'],
                ],
                [
                    'threshold' => $entry['threshold'],
                ],
            );
        }
    }
}
