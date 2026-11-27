<?php

declare(strict_types=1);

namespace App\Services;

use App\Facades\Log;
use App\Models\Setting;
use Core\View;
use RuntimeException;

final class Mailer
{
    public function __construct(private readonly View $view)
    {
    }

    // Envoi par le serveur SMTP réglé dans le panel (Stalwart) ; sans serveur, le mail va dans le journal.
    public function transport(): string
    {
        return (Setting::get('smtp_host') ?? '') === '' ? 'log' : 'smtp';
    }

    public function send(string $toEmail, string $toName, string $subject, string $template, array $data = []): bool
    {
        $html = $this->view->render("emails.{$template}", $data + ['appUrl' => config('app.url')]);

        if ($this->transport() === 'log') {
            Log::info('Mail non envoyé à {to} (aucun serveur SMTP réglé) : {subject} — {text}', [
                'to' => $toEmail,
                'subject' => $subject,
                'text' => trim(preg_replace('/\s+/', ' ', strip_tags($html))),
            ]);
            return false;
        }

        // Les fonctions de socket signalent un échec par un avertissement PHP : il devient une exception, journalisée ci-dessous.
        set_error_handler(fn (int $level, string $message) => throw new RuntimeException($message));

        try {
            $this->sendSmtp($toEmail, $toName, $subject, $html);
        } catch (RuntimeException $exception) {
            Log::error("Échec d'envoi SMTP à {to} : {error}", ['to' => $toEmail, 'error' => $exception->getMessage()]);
            return false;
        } finally {
            restore_error_handler();
        }

        return true;
    }

    // Client SMTP minimal (AUTH LOGIN, SSL implicite ou STARTTLS) pour ne pas ajouter de librairie.
    private function sendSmtp(string $toEmail, string $toName, string $subject, string $html): void
    {
        $encryption = Setting::get('smtp_encryption') ?? 'ssl';
        $from = Setting::get('smtp_username') ?? '';

        // Les adresses vont telles quelles dans les commandes SMTP : un retour à la ligne y injecterait une commande.
        if (filter_var($toEmail, FILTER_VALIDATE_EMAIL) === false || filter_var($from, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Adresse du destinataire ou de l\'expéditeur invalide.');
        }

        $address = ($encryption === 'ssl' ? 'ssl' : 'tcp') . '://' . Setting::get('smtp_host') . ':' . (int) Setting::get('smtp_port');
        $socket = stream_socket_client($address, $errorCode, $errorMessage, 10);

        if ($socket === false) {
            throw new RuntimeException("Connexion à {$address} impossible : {$errorMessage}");
        }

        stream_set_timeout($socket, 10);

        $command = function (?string $line, int $expected) use ($socket): void {
            if ($line !== null) {
                fwrite($socket, "{$line}\r\n");
            }

            $response = '';

            while (($row = fgets($socket, 515)) !== false) {
                $response .= $row;

                // Une réponse sur plusieurs lignes se termine par « 250 » suivi d'un espace, et non d'un tiret.
                if (($row[3] ?? ' ') === ' ') {
                    break;
                }
            }

            if ((int) substr($response, 0, 3) !== $expected) {
                throw new RuntimeException(trim($response) ?: 'Le serveur SMTP ne répond pas.');
            }
        };

        $hostname = parse_url(config('app.url'), PHP_URL_HOST) ?: 'localhost';
        $command(null, 220);
        $command("EHLO {$hostname}", 250);

        if ($encryption === 'tls') {
            $command('STARTTLS', 220);

            if (stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                throw new RuntimeException('Échec du chiffrement STARTTLS.');
            }

            $command("EHLO {$hostname}", 250);
        }

        $command('AUTH LOGIN', 334);
        $command(base64_encode($from), 334);
        $command(base64_encode(Setting::get('smtp_password') ?? ''), 235);
        $command("MAIL FROM:<{$from}>", 250);
        $command("RCPT TO:<{$toEmail}>", 250);
        $command('DATA', 354);

        $headers = [
            'From: =?UTF-8?B?' . base64_encode(config('mail.from_name')) . "?= <{$from}>",
            'To: =?UTF-8?B?' . base64_encode($toName) . "?= <{$toEmail}>",
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'Date: ' . date('r'),
            'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . substr(strrchr($from, '@'), 1) . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];

        // Corps en base64 : aucune ligne ne peut commencer par « . » et couper le message.
        $command(implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($html)) . '.', 250);
        $command('QUIT', 221);
        fclose($socket);
    }
}
