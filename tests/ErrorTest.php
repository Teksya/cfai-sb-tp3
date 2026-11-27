<?php

declare(strict_types=1);

use App\Facades\DB;
use App\Facades\Log;

// Simule une panne de base de données en cachant une table le temps d'une requête.
function withoutTable(string $table, callable $request): array
{
    DB::connection()->exec("ALTER TABLE {$table} RENAME TO {$table}_hidden");

    try {
        return $request();
    } finally {
        DB::connection()->exec("ALTER TABLE {$table}_hidden RENAME TO {$table}");
    }
}

function todayLog(): string
{
    return (string) file_get_contents(app()->basePath('storage/logs/test-') . date('Y-m-d') . '.log');
}

return [
    "une erreur affiche une page 500 générique et détaille l'erreur dans le journal" => function () {
        $response = withoutTable('articles', fn () => (new Browser())->get('/creations'));

        assertSame(500, $response['status']);
        assertTrue(str_contains($response['body'], 'Une erreur est survenue'), 'Page 500 attendue.');
        assertTrue(!str_contains($response['body'], 'SQLSTATE') && !str_contains($response['body'], 'no such table'), "La page ne doit rien révéler de l'erreur.");
        assertTrue(str_contains(todayLog(), 'no such table: articles'), "L'erreur doit être journalisée.");
    },

    "une erreur dans l'API renvoie un JSON 500 générique" => function () {
        $response = withoutTable('messages', fn () => (new Browser())->json('/api/contact', ['name' => 'Camille', 'email' => 'camille@example.test', 'message' => 'Bonjour, un devis ?']));

        assertSame(500, $response['status']);
        assertSame(['error' => 'Une erreur interne est survenue. Réessayez dans quelques instants.'], $response['json']);
    },

    'le journal remplace les {clés} du message par le contexte' => function () {
        $marker = 'repère-' . random_int(1, PHP_INT_MAX);
        Log::info('Test du journal : {marker}', ['marker' => $marker]);

        assertTrue(str_contains(todayLog(), "INFO Test du journal : {$marker}"), 'Ligne de journal attendue.');
    },
];
