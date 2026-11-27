<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Facades\Auth;
use App\Models\AuditLog;
use App\Models\Message;
use Core\Response;

// Module « Messages de contact » du panel (routes protégées par « auth » et « admin »).
final class AdminMessageController
{
    public function index(): Response
    {
        return view('admin.messages.index', [
            'title' => 'Messages',
            'messages' => Message::all(),
            'unread' => Message::unreadCount(),
        ]);
    }

    // Ouvrir un message le marque comme lu.
    public function show(string $id): Response
    {
        $message = Message::find((int) $id);

        if ($message === null) {
            return view('errors.404', ['title' => 'Page introuvable'], 404);
        }

        Message::markRead($message['id']);

        return view('admin.messages.show', [
            'title' => "Message de {$message['nom']}",
            'message' => $message,
        ]);
    }

    public function delete(string $id): Response
    {
        $message = Message::find((int) $id) ?? json(['error' => 'Message introuvable.'], 404);
        Message::delete($message['id']);
        AuditLog::record(Auth::id(), 'message_deleted', "n° {$message['id']} de {$message['email']}");

        redirectWithMessage('/admin/messages', "Message de {$message['nom']} supprimé.");
    }
}
