<?php

declare(strict_types=1);

namespace App\Models;

use App\Facades\DB;

final class AuditLog
{
    public static function record(int $userId, string $action, ?string $details = null): void
    {
        DB::connection()
            ->prepare('INSERT INTO audit_logs (user_id, action, details, ip_address, created_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([$userId, $action, $details, request()->ip(), date('Y-m-d H:i:s')]);
    }
}
