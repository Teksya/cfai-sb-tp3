<?php

// Le serveur SMTP (Stalwart) se règle dans le panel, module E-mails : réglages gardés dans la table settings.
return [
    'from_name' => env('MAIL_FROM_NAME', "L'Atelier du Gier"),
];
