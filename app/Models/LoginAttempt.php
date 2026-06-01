<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class LoginAttempt
{
    public static function record(string $email, string $ip, bool $success): void
    {
        Database::execute(
            'INSERT INTO login_attempts (ip, email, success) VALUES (:ip, :e, :s)',
            [':ip' => $ip, ':e' => strtolower(trim($email)), ':s' => $success ? 1 : 0]
        );
    }

    public static function recentFailures(string $email, string $ip, int $windowMinutes = 15): int
    {
        $row = Database::fetch(
            'SELECT COUNT(*) AS c FROM login_attempts
             WHERE email = :e AND ip = :ip AND success = 0
               AND created_at >= (NOW() - INTERVAL :w MINUTE)',
            [':e' => strtolower(trim($email)), ':ip' => $ip, ':w' => $windowMinutes]
        );
        return (int) ($row['c'] ?? 0);
    }
}
