<?php

declare(strict_types=1);

/** The names of the events in the log of the admin panel (system_event_logs.event_type). */
return [
    'admin' => [
        'course_archived' => 'Insegnamento archiviato',
        'course_restored' => 'Insegnamento ripristinato',
    ],
    'identity' => [
        'gdpr_account_deleted' => 'Account eliminato',
        'logged_out' => 'Uscita',
        'password_reset_completed' => 'Password cambiata',
        'password_reset_requested' => 'Nuova password richiesta',
        'profile_updated' => 'Profilo modificato',
        'registered' => 'Registrazione completata',
        'registration_pending' => 'Registrazione da confermare',
        'user_logged_in' => 'Accesso',
    ],
    'materials' => [
        'uploaded' => 'Materiale caricato',
    ],
    'study_plans' => [
        'question_reported' => 'Domanda segnalata',
    ],
    'system_parameter' => [
        'updated' => 'Parametro modificato',
    ],
];
