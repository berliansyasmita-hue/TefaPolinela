<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\SecurityAlert;

class AuditService
{
    /**
     * Append an immutable audit log entry linked by SHA-256 hash chain (F54, F109).
     */
    public function log(
        ?int $userId,
        string $tableName,
        int $recordId,
        string $action,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $ipAddress = null,
    ): AuditLog {
        $prevHash = AuditLog::latest('id')->value('record_hash') ?? str_repeat('0', 64);

        $payload = json_encode([
            'prev_hash' => $prevHash,
            'user_id' => $userId,
            'table_name' => $tableName,
            'record_id' => $recordId,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
        ], JSON_THROW_ON_ERROR);

        $recordHash = hash('sha256', $payload);

        $log = AuditLog::create([
            'user_id' => $userId,
            'table_name' => $tableName,
            'record_id' => $recordId,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $ipAddress ?? request()->ip(),
            'prev_hash' => $prevHash,
            'record_hash' => $recordHash,
            'created_at' => now(),
        ]);

        if ($action === 'delete') {
            $recentDeletes = AuditLog::where('user_id', $userId)
                ->where('action', 'delete')
                ->where('created_at', '>=', now()->subMinutes(5))
                ->count();

            if ($recentDeletes >= 5) {
                SecurityAlert::create([
                    'user_id' => $userId,
                    'alert_type' => 'bulk_delete',
                    'severity' => 'high',
                    'description' => "Terdeteksi {$recentDeletes} penghapusan beruntun dalam 5 menit.",
                    'is_resolved' => false,
                    'created_at' => now(),
                ]);
            }
        }

        return $log;
    }
}
