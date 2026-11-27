<?php

return [
    // Pendant la maintenance, seule la connexion reste ouverte : un administrateur doit pouvoir entrer pour la couper.
    'open_paths' => ['/login', '/verify', '/api/auth/login', '/api/auth/verify', '/api/auth/resend', '/api/auth/logout'],
];
