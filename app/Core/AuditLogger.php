<?php
declare(strict_types=1);

namespace App\Core;

final class AuditLogger
{
    public static function log(string $action, ?string $targetType = null, ?int $targetId = null, array $payload = []): void
    {
        try {
            Database::execute(
                'INSERT INTO audit_logs (actor_id, action, target_type, target_id, ip, user_agent, payload_json)
                 VALUES (:actor, :action, :tt, :tid, :ip, :ua, :payload)',
                [
                    ':actor'   => Auth::id(),
                    ':action'  => $action,
                    ':tt'      => $targetType,
                    ':tid'     => $targetId,
                    ':ip'      => client_ip(),
                    ':ua'      => user_agent(),
                    ':payload' => $payload ? json_encode($payload, JSON_UNESCAPED_UNICODE) : null,
                ]
            );
        } catch (\Throwable $e) {
            error_log('[audit] ' . $e->getMessage());
        }
    }
}
