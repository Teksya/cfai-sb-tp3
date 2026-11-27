<?php

declare(strict_types=1);

namespace Core;

final class Request
{
    public function __construct(
        private readonly string $method,
        private readonly string $uri,
        private readonly array $query,
        private readonly array $post,
        private readonly array $server,
        private readonly string $body,
    ) {
    }

    public static function capture(): self
    {
        return new self($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/', $_GET, $_POST, $_SERVER, (string) file_get_contents('php://input'));
    }

    public function method(): string
    {
        return strtoupper($this->method);
    }

    // Préfixe du site dans l'URL (« /cfai-tp3 » sous WAMP, vide avec le serveur PHP intégré).
    public function basePath(): string
    {
        $base = rtrim(str_replace('\\', '/', dirname($this->server['SCRIPT_NAME'] ?? '/')), '/');
        $uriPath = parse_url($this->uri, PHP_URL_PATH) ?: '/';

        // Servi depuis la racine du projet, le .htaccess réécrit vers public/ : « /public » n'apparaît pas dans l'URL.
        if (str_ends_with($base, '/public') && !str_starts_with($uriPath . '/', $base . '/')) {
            return substr($base, 0, -strlen('/public'));
        }

        return $base;
    }

    public function path(): string
    {
        $path = substr(parse_url($this->uri, PHP_URL_PATH) ?: '/', strlen($this->basePath()));

        return rtrim($path, '/') ?: '/';
    }

    public function query(string $key, mixed $default = null): mixed
    {
        $value = $this->query[$key] ?? $default;

        // Un paramètre envoyé en tableau (?tri[]=x) est ignoré : les contrôleurs attendent du texte.
        return is_array($value) ? $default : $value;
    }

    public function hasQuery(string $key): bool
    {
        return array_key_exists($key, $this->query);
    }

    // Corps de la requête : formulaire classique (sans JavaScript) ou JSON envoyé par app.js.
    public function input(): array
    {
        if ($this->isForm()) {
            return $this->post;
        }

        $data = json_decode($this->body, true);

        return is_array($data) ? $data : [];
    }

    public function header(string $name): ?string
    {
        return $this->server['HTTP_' . strtoupper(str_replace('-', '_', $name))] ?? null;
    }

    public function ip(): string
    {
        return $this->server['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    public function isForm(): bool
    {
        return str_starts_with($this->server['CONTENT_TYPE'] ?? '', 'application/x-www-form-urlencoded');
    }

    public function isApi(): bool
    {
        return str_starts_with($this->path(), '/api/');
    }

    public function isSecure(): bool
    {
        return ($this->server['HTTPS'] ?? 'off') !== 'off';
    }
}
