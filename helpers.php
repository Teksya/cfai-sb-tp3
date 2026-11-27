<?php

declare(strict_types=1);

use Core\Application;
use Core\HttpResponseException;
use Core\Request;
use Core\Response;
use Core\Router;
use Core\View;

function app(?string $id = null): mixed
{
    $app = Application::getInstance();

    return $id === null ? $app : $app->make($id);
}

// Variables d'environnement : .env (ignoré par git), puis .env.testing pendant les tests. Le vrai environnement passe avant.
function env(string $key, mixed $default = null): mixed
{
    static $variables = null;

    if ($variables === null) {
        $variables = [];
        $files = getenv('APP_ENV') === 'test' ? ['.env', '.env.testing'] : ['.env'];

        foreach ($files as $file) {
            $path = app()->basePath($file);

            if (!is_file($path)) {
                continue;
            }

            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
                    continue;
                }

                [$name, $value] = array_map('trim', explode('=', $line, 2));
                $variables[$name] = trim($value, '"\'');
            }
        }
    }

    $value = getenv($key);

    return $value !== false ? $value : ($variables[$key] ?? $default);
}

// config('mail.from_name') lit la clé from_name du fichier config/mail.php.
function config(string $key, mixed $default = null): mixed
{
    static $files = [];

    $segments = explode('.', $key);
    $file = array_shift($segments);

    if (!array_key_exists($file, $files)) {
        $path = app()->basePath("config/{$file}.php");
        $files[$file] = is_file($path) ? require $path : [];
    }

    $value = $files[$file];

    foreach ($segments as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }

        $value = $value[$segment];
    }

    return $value;
}

function request(): Request
{
    return app(Request::class);
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path): string
{
    return request()->basePath() . $path;
}

function asset(string $path): string
{
    return url('/assets/' . ltrim($path, '/'));
}

function route(string $name, array $parameters = []): string
{
    return url(app(Router::class)->url($name, $parameters));
}

function price(float|string $amount): string
{
    return number_format((float) $amount, 2, ',', "\u{00A0}") . "\u{00A0}€";
}

// Taille lisible en français : 1 536 → « 1,5 Ko ». (Pas « fileSize » : PHP confondrait avec filesize().)
function humanSize(int $bytes): string
{
    foreach (['Go' => 1024 ** 3, 'Mo' => 1024 ** 2, 'Ko' => 1024] as $unit => $size) {
        if ($bytes >= $size) {
            return number_format($bytes / $size, 1, ',', "\u{00A0}") . "\u{00A0}{$unit}";
        }
    }

    return "{$bytes}\u{00A0}octets";
}

function view(string $view, array $data = [], int $status = 200): Response
{
    $response = Response::html(app(View::class)->render($view, $data), $status);

    // Le message d'un formulaire envoyé sans JavaScript ne s'affiche qu'une fois.
    unset($_SESSION['flash']);

    return $response;
}

function json(array $data, int $status = 200): never
{
    if (request()->isForm()) {
        formResponse($data);
    }

    throw new HttpResponseException(Response::json($data, $status));
}

// Après une action du panel : la page de destination affiche le message de succès (vert), une seule fois.
function redirectWithMessage(string $path, string $message): never
{
    $_SESSION['flash'] = ['form' => $path, 'message' => $message];
    json(['redirect' => $path]);
}

function redirect(string $path, int $status = 302): never
{
    throw new HttpResponseException(Response::redirect(url($path), $status));
}

// Formulaire envoyé sans JavaScript : on renvoie vers une page (303) au lieu de répondre en JSON,
// et le message d'erreur ou de succès est gardé en session pour cette page.
function formResponse(array $data): never
{
    if (isset($data['redirect'])) {
        redirect($data['redirect'], 303);
    }

    $form = substr(request()->path(), strlen('/api'));
    $_SESSION['flash'] = ['form' => $form] + array_intersect_key($data, ['error' => true, 'message' => true]);
    $back = substr((string) parse_url(request()->header('Referer') ?? '', PHP_URL_PATH), strlen(request()->basePath()));

    // Seul un chemin interne simple est repris du Referer, pour ne jamais rediriger hors du site.
    redirect(preg_match('#^(/[\w-]+)+$#', $back) ? $back : '/', 303);
}

function csrfToken(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function flash(string $form): array
{
    $flash = $_SESSION['flash'] ?? [];

    return ($flash['form'] ?? null) === $form ? $flash : [];
}
