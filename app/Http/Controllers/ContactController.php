<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Message;
use Core\Request;
use Core\Response;

final class ContactController
{
    private const MESSAGE_MIN_LENGTH = 10;
    private const MESSAGE_MAX_LENGTH = 2000;

    public function __construct(private readonly Request $request)
    {
    }

    public function store(): Response
    {
        $data = $this->request->input();
        $name = trim((string) ($data['name'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $message = trim((string) ($data['message'] ?? ''));

        if ($name === '' || mb_strlen($name) > 100) {
            json(['error' => 'Indiquez votre nom (100 caractères maximum).'], 422);
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            json(['error' => 'Adresse e-mail invalide.'], 422);
        }

        if (mb_strlen($message) < self::MESSAGE_MIN_LENGTH || mb_strlen($message) > self::MESSAGE_MAX_LENGTH) {
            json(['error' => 'Votre message doit faire entre 10 et 2 000 caractères.'], 422);
        }

        Message::create($name, $email, $message);

        json(['message' => 'Merci, votre message a bien été envoyé. Nous vous répondons sous 48 h.']);
    }
}
