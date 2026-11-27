<?php

declare(strict_types=1);

use App\Facades\DB;
use App\Models\LoginAttempt;
use App\Models\Rental;
use App\Models\Server;

return [
    "les dates sont enregistrées à l'heure de PHP (Paris), heure d'été comprise" => function () {
        LoginAttempt::record('horloge@example.test', '127.0.0.1');

        assertSame(date('Y-m-d H:i'), substr((string) DB::connection()->query('SELECT created_at FROM login_attempts')->fetchColumn(), 0, 16));
    },

    "une location qui finit aujourd'hui (heure de Paris) est active et occupe le stock" => function () {
        $user = createUser();
        $id = Rental::create(1, $user['id'], date('Y-m-d', strtotime('-1 month')), date('Y-m-d'), 9.9);

        assertSame('active', Rental::find($id, $user['id'])['state']);
        assertSame(9, Server::find(1)['available']);
    },

    "une location finie hier est terminée et libère le stock" => function () {
        $user = createUser();
        $id = Rental::create(1, $user['id'], date('Y-m-d', strtotime('-1 month')), date('Y-m-d', strtotime('-1 day')), 9.9);

        assertSame('expired', Rental::find($id, $user['id'])['state']);
        assertSame(10, Server::find(1)['available']);
    },
];
