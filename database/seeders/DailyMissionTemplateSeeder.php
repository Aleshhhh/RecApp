<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\GamificationEventType;
use App\Models\DailyMissionTemplate;
use Illuminate\Database\Seeder;

class DailyMissionTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'slug' => 'complete-study-file',
                'title' => 'Completa un materiale',
                'description' => 'Porta a termine la lettura di 1 file in un piano di studio oggi.',
                'event_type' => GamificationEventType::FileCompleted,
                'target_count' => 1,
                'reward_points' => 15,
                'icon_key' => 'file-text',
            ],
            [
                'slug' => 'complete-two-files',
                'title' => 'Sessione intensiva',
                'description' => 'Completa 2 file nei tuoi piani di studio nella giornata di oggi.',
                'event_type' => GamificationEventType::FileCompleted,
                'target_count' => 2,
                'reward_points' => 30,
                'icon_key' => 'book-open',
            ],
            [
                'slug' => 'pass-quiz',
                'title' => 'Verifica attiva',
                'description' => 'Supera almeno 1 quiz di autovalutazione raggiungendo la soglia minima.',
                'event_type' => GamificationEventType::QuizCompleted,
                'target_count' => 1,
                'reward_points' => 25,
                'icon_key' => 'circle-help',
            ],
            [
                'slug' => 'help-community-reply',
                'title' => 'Aiuta un collega',
                'description' => 'Pubblica 1 risposta utile in una discussione altrui nella community.',
                'event_type' => GamificationEventType::ReplyPublished,
                'target_count' => 1,
                'reward_points' => 20,
                'icon_key' => 'message-circle',
            ],
            [
                'slug' => 'publish-community-thread',
                'title' => 'Apri un confronto',
                'description' => 'Pubblica 1 nuova domanda nella community di un tuo insegnamento.',
                'event_type' => GamificationEventType::ThreadPublished,
                'target_count' => 1,
                'reward_points' => 15,
                'icon_key' => 'messages-square',
            ],
            [
                'slug' => 'share-material',
                'title' => 'Condividi appunti',
                'description' => 'Carica 1 nuovo materiale didattico valido per i tuoi compagni di corso.',
                'event_type' => GamificationEventType::MaterialUploaded,
                'target_count' => 1,
                'reward_points' => 25,
                'icon_key' => 'upload',
            ],
        ];

        foreach ($templates as $template) {
            DailyMissionTemplate::query()->updateOrCreate(
                ['slug' => $template['slug']],
                [
                    'title' => $template['title'],
                    'description' => $template['description'],
                    'event_type' => $template['event_type'],
                    'target_count' => $template['target_count'],
                    'reward_points' => $template['reward_points'],
                    'icon_key' => $template['icon_key'],
                    'is_active' => true,
                ],
            );
        }
    }
}
