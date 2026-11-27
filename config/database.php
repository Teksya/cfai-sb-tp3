<?php

return [
    // Base SQLite rangée hors de public/, dans storage/database (jamais servie par Apache).
    'path' => app()->basePath('storage/database/' . env('DB_DATABASE', 'database.sqlite')),
    // Secondes d'attente quand une autre requête écrit dans la base.
    'busy_timeout' => 5,
];
