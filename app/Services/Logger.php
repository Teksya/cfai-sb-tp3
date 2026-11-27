<?php

declare(strict_types=1);

namespace App\Services;

final class Logger
{
    public function error(string $message, array $context = []): void
    {
        $this->write('ERROR', $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->write('INFO', $message, $context);
    }

    // Comme PSR-3 : chaque {clé} du message est remplacée par la valeur du contexte.
    private function write(string $level, string $message, array $context): void
    {
        $replacements = [];

        foreach ($context as $key => $value) {
            $replacements["{{$key}}"] = (string) $value;
        }

        $folder = app()->basePath('storage/logs');

        if (!is_dir($folder)) {
            mkdir($folder, 0775, true);
        }

        // Un fichier par jour ; les tests ont le leur pour ne pas mêler leurs traces à celles du site.
        $channel = config('app.env') === 'test' ? 'test' : 'app';
        $line = '[' . date('Y-m-d H:i:s') . "] {$level} " . strtr($message, $replacements) . PHP_EOL;
        file_put_contents("{$folder}/{$channel}-" . date('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
    }
}
