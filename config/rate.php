<?php

// Anti-brute-force de la connexion : échecs comptés sur la dernière heure.
return [
    'login' => [
        'account_limit' => 5,
        'ip_limit' => 20,
        'window_seconds' => 3600,
        // Délai au seuil, doublé à chaque nouvel échec, plafonné à max_delay_seconds.
        'first_delay_seconds' => 60,
        'max_delay_seconds' => 3600,
    ],
];
