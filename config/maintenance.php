<?php

return [
    // Pendant la maintenance, seule la connexion reste ouverte : un administrateur doit pouvoir entrer pour la couper.
    'open_paths' => ['/login', '/verify', '/api/auth/login', '/api/auth/verify', '/api/auth/resend', '/api/auth/logout'],
    // Dossier vidé par « Purger storage/tmp » (vues compilées…). La base SQLite est dans storage/database, jamais ici.
    'tmp_path' => app()->basePath('storage/tmp'),
    // Sauvegardes de la base (module Maintenance → Sauvegarde), protégées comme tout storage/.
    'backup_path' => app()->basePath('storage/backups'),
];
