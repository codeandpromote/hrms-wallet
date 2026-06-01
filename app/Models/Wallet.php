<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Wallet
{
    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM wallets WHERE id = :id', [':id' => $id]);
    }

    public static function findByNumber(string $number): ?array
    {
        $clean = preg_replace('/\D/', '', $number);
        return Database::fetch('SELECT * FROM wallets WHERE wallet_number = :n', [':n' => $clean]);
    }

    public static function forUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT * FROM wallets WHERE user_id = :u ORDER BY created_at DESC',
            [':u' => $userId]
        );
    }

    public static function create(int $userId, ?string $label): array
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $number = self::generateNumber();
            try {
                Database::execute(
                    'INSERT INTO wallets (user_id, wallet_number, label, balance, currency, status)
                     VALUES (:u, :n, :l, 0, "INR", "active")',
                    [':u' => $userId, ':n' => $number, ':l' => $label ?: null]
                );
                $id = (int) Database::lastInsertId();
                return self::find($id);
            } catch (\PDOException $e) {
                if ($e->getCode() !== '23000') throw $e;
            }
        }
        throw new \RuntimeException('Could not generate a unique wallet number after 5 attempts.');
    }

    public static function delete(int $walletId): void
    {
        Database::execute('DELETE FROM wallets WHERE id = :id', [':id' => $walletId]);
    }

    public static function updateLabel(int $walletId, ?string $label): void
    {
        Database::execute('UPDATE wallets SET label = :l WHERE id = :id', [
            ':l'  => $label ?: null,
            ':id' => $walletId,
        ]);
    }

    public static function totalInCirculation(): string
    {
        return (string) (Database::fetch('SELECT COALESCE(SUM(balance), 0) AS s FROM wallets')['s'] ?? '0');
    }

    public static function count(): int
    {
        return (int) Database::fetch('SELECT COUNT(*) AS c FROM wallets')['c'];
    }

    /**
     * Generate a 16-digit numeric wallet number with a Luhn check digit.
     * First digit is fixed to '8' so all numbers look the same visual length.
     */
    public static function generateNumber(): string
    {
        $raw = '8';
        for ($i = 0; $i < 14; $i++) {
            $raw .= (string) random_int(0, 9);
        }
        $check = self::luhnCheckDigit($raw);
        return $raw . $check;
    }

    public static function luhnCheckDigit(string $digits): string
    {
        $sum = 0;
        $double = true;
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $d = (int) $digits[$i];
            if ($double) {
                $d *= 2;
                if ($d > 9) $d -= 9;
            }
            $sum += $d;
            $double = !$double;
        }
        return (string) ((10 - ($sum % 10)) % 10);
    }
}
