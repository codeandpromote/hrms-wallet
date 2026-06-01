<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class AppMeta
{
    public static function get(string $key): ?string
    {
        $row = Database::fetch('SELECT meta_value FROM app_meta WHERE meta_key = :k', [':k' => $key]);
        return $row['meta_value'] ?? null;
    }

    public static function set(string $key, string $value): void
    {
        Database::execute(
            'INSERT INTO app_meta (meta_key, meta_value) VALUES (:k, :v)
             ON DUPLICATE KEY UPDATE meta_value = VALUES(meta_value)',
            [':k' => $key, ':v' => $value]
        );
    }

    public static function isInstalled(): bool
    {
        try {
            return self::get('installed') === '1';
        } catch (\Throwable $e) {
            return false;
        }
    }
}
