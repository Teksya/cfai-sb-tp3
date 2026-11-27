<?php

return [
    'roles' => ['user', 'admin'],
    'password_min_length' => 8,
    // Images des articles : 2 Mo au plus, type réel du fichier → extension enregistrée (pas de SVG, qui peut contenir du script).
    'upload_max_bytes' => 2 * 1024 * 1024,
    'upload_types' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
];
