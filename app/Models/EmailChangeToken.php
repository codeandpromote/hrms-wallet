<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class EmailChangeToken
{
    public static function issue(int $userId, string $newEmail, int $ttlMinutes = 60): string
    {
        $raw = bin2hex(random_bytes(32));
        $hash = hash('sha256', $raw);
        $expires = (new \DateTimeImmutable('+' . $ttlMinutes . ' minutes'))->format('Y-m-d H:i:s');
        Database::execute(
            'INSERT INTO email_change_tokens (user_id, new_email, token_hash, expires_at)
             VALUES (:u, :e, :t, :exp)',
            [':u' => $userId, ':e' => strtolower(trim($newEmail)), ':t' => $hash, ':exp' => $expires]
        );
        return $raw;
    }

    public static function consume(string $rawToken): ?array
    {
        $hash = hash('sha256', $rawToken);
        $row = Database::fetch(
            'SELECT * FROM email_change_tokens
             WHERE token_hash = :t AND used_at IS NULL AND expires_at > NOW()
             LIMIT 1',
            [':t' => $hash]
        );
        if (!$row) return null;
        Database::execute(
            'UPDATE email_change_tokens SET used_at = NOW() WHERE id = :id',
            [':id' => $row['id']]
        );
        return $row;
    }
}
