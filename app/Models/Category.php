<?php

declare(strict_types=1);

namespace App\Models;

use App\Facades\DB;

final class Category
{
    public static function all(): array
    {
        return DB::connection()->query('SELECT id, nom FROM categories ORDER BY nom')->fetchAll();
    }
}
