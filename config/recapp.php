<?php

declare(strict_types=1);

return [
    'allowed_student_email_domain' => env('RECAPP_ALLOWED_STUDENT_EMAIL_DOMAIN', 'studenti.poliba.it'),

    'email_links' => [
        'secret' => env('RECAPP_MAIL_TOKEN_SECRET'),
        'ttl_minutes' => (int) env('RECAPP_MAIL_TOKEN_TTL_MINUTES', 30),
        'rate_limit_window_minutes' => 30,
        'max_requests_per_email' => 1,
        'max_requests_per_ip' => 10,
    ],

    'admin' => [
        'name' => env('RECAPP_ADMIN_NAME', 'Amministratore RecApp'),
        'username' => env('RECAPP_ADMIN_USERNAME', 'admin_recapp'),
        'email' => env('RECAPP_ADMIN_EMAIL', 'admin@poliba.it'),
        'password' => env('RECAPP_ADMIN_PASSWORD', 'ChangeMeRecApp2026!'),
    ],

    'default_system_parameters' => [
        'upload.max_file_size_mb' => [
            'value' => 100,
            'description' => 'Dimensione massima consentita per singolo file caricato in MB (RNF-2.1).',
        ],
        'upload.daily_quota_per_student' => [
            'value' => 10,
            'description' => 'Numero massimo di file caricabili da uno studente in una giornata.',
        ],
        'study_plans.quiz_pass_threshold_percent' => [
            'value' => 75.0,
            'description' => 'Percentuale minima di risposte corrette per superare un quiz e ottenere punti (RNF-7.1).',
        ],
        'gamification.points.login' => [
            'value' => 5,
            'description' => 'Punti base assegnati al primo accesso giornaliero (timezone Europe/Rome).',
        ],
        'gamification.points.material_uploaded' => [
            'value' => 20,
            'description' => 'Punti base assegnati al caricamento valido di un materiale didattico.',
        ],
        'gamification.points.thread_published' => [
            'value' => 5,
            'description' => 'Punti base assegnati alla pubblicazione di un thread nella community.',
        ],
        'gamification.points.reply_published' => [
            'value' => 10,
            'description' => 'Punti base assegnati a una risposta pubblicata su thread altrui.',
        ],
        'gamification.points.reply_marked_correct' => [
            'value' => 30,
            'description' => 'Punti base assegnati quando una risposta viene segnata come corretta.',
        ],
        'gamification.points.file_completed' => [
            'value' => 15,
            'description' => 'Punti base assegnati al completamento di un file in un piano di studio.',
        ],
        'gamification.points.quiz_completed' => [
            'value' => 25,
            'description' => 'Punti base assegnati al completamento superato di un quiz.',
        ],
        'gamification.daily_cap.material_uploaded' => [
            'value' => 5,
            'description' => 'Numero massimo giornaliero di caricamenti materiale premiati con punti.',
        ],
        'gamification.daily_cap.thread_published' => [
            'value' => 3,
            'description' => 'Numero massimo giornaliero di thread pubblicati premiati con punti.',
        ],
        'gamification.streak_bonuses' => [
            'value' => [
                '5' => 25,
                '10' => 50,
                '20' => 100,
                '50' => 250,
                '100' => 500,
            ],
            'description' => 'Mappa soglie giorni consecutivi -> punti bonus extra per la streak di accesso.',
        ],
        'gamification.daily_missions.count' => [
            'value' => 3,
            'description' => 'Numero di missioni giornaliere assegnate automaticamente ogni giorno a ciascuno studente (RF-6.6).',
        ],
        'gamification.daily_missions.all_completed_bonus' => [
            'value' => 25,
            'description' => 'Punti bonus extra assegnati al completamento di tutte le missioni giornaliere della giornata (RF-6.6).',
        ],
    ],
];
