<?php

declare(strict_types=1);

namespace App\Models;

use App\Facades\DB;

final class Setting
{
    public static function get(string $name): ?string
    {
        $statement = DB::connection()->prepare('SELECT value FROM settings WHERE name = ?');
        $statement->execute([$name]);
        $value = $statement->fetchColumn();

        return $value === false ? null : $value;
    }

    public static function set(string $name, string $value): void
    {
        DB::connection()
            ->prepare('INSERT INTO settings (name, value) VALUES (?, ?) ON CONFLICT (name) DO UPDATE SET value = excluded.value')
            ->execute([$name, $value]);
    }
}
