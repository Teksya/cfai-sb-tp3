<?php

declare(strict_types=1);

use App\Facades\DB;
use App\Models\LoginAttempt;
use App\Models\Message;

return [
    "les dates sont enregistrées à l'heure de PHP (Paris), heure d'été comprise" => function () {
        LoginAttempt::record('horloge@example.test', '127.0.0.1');
        Message::create('Horloge', 'horloge@example.test', 'Quelle heure est-il ?');

        assertSame(date('Y-m-d H:i'), substr((string) DB::connection()->query('SELECT created_at FROM login_attempts')->fetchColumn(), 0, 16));
        assertSame(date('Y-m-d H:i'), substr((string) DB::connection()->query('SELECT date_envoi FROM messages')->fetchColumn(), 0, 16));
    },
];
