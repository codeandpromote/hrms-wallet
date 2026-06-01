<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class User
{
    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE id = :id', [':id' => $id]);
    }

    public static function findByEmail(string $email): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE email = :e', [':e' => strtolower(trim($email))]);
    }

    public static function emailExists(string $email, ?int $exceptId = null): bool
    {
        $sql = 'SELECT id FROM users WHERE email = :e';
        $p = [':e' => strtolower(trim($email))];
        if ($exceptId !== null) {
            $sql .= ' AND id != :id';
            $p[':id'] = $exceptId;
        }
        return Database::fetch($sql, $p) !== null;
    }

    public static function create(array $data): int
    {
        Database::execute(
            'INSERT INTO users (role, name, email, password_hash, phone, address, status)
             VALUES (:role, :name, :email, :pw, :phone, :address, :status)',
            [
                ':role'    => $data['role'] ?? 'user',
                ':name'    => $data['name'],
                ':email'   => strtolower(trim($data['email'])),
                ':pw'      => password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
                ':phone'   => $data['phone'] ?? null,
                ':address' => $data['address'] ?? null,
                ':status'  => $data['status'] ?? 'active',
            ]
        );
        return (int) Database::lastInsertId();
    }

    public static function updateProfile(int $id, array $data): void
    {
        Database::execute(
            'UPDATE users SET name = :name, phone = :phone, address = :address WHERE id = :id',
            [
                ':name'    => $data['name'],
                ':phone'   => $data['phone'] ?? null,
                ':address' => $data['address'] ?? null,
                ':id'      => $id,
            ]
        );
    }

    public static function updateAvatar(int $id, ?string $path): void
    {
        Database::execute('UPDATE users SET avatar_path = :p WHERE id = :id', [
            ':p'  => $path,
            ':id' => $id,
        ]);
    }

    public static function updateEmail(int $id, string $email): void
    {
        Database::execute('UPDATE users SET email = :e WHERE id = :id', [
            ':e'  => strtolower(trim($email)),
            ':id' => $id,
        ]);
    }

    public static function updatePassword(int $id, string $newPassword): void
    {
        Database::execute('UPDATE users SET password_hash = :p WHERE id = :id', [
            ':p'  => password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]),
            ':id' => $id,
        ]);
    }

    public static function adminUpdate(int $id, array $data): void
    {
        Database::execute(
            'UPDATE users SET name = :name, phone = :phone, address = :address, role = :role, status = :status WHERE id = :id',
            [
                ':name'    => $data['name'],
                ':phone'   => $data['phone'] ?? null,
                ':address' => $data['address'] ?? null,
                ':role'    => $data['role'],
                ':status'  => $data['status'],
                ':id'      => $id,
            ]
        );
    }

    public static function paginate(int $page, int $perPage = 20, string $search = '', string $roleFilter = ''): array
    {
        $page = max(1, $page);
        $where = [];
        $params = [];
        if ($search !== '') {
            $where[] = '(name LIKE :s OR email LIKE :s)';
            $params[':s'] = '%' . $search . '%';
        }
        if ($roleFilter !== '' && in_array($roleFilter, ['admin', 'user'], true)) {
            $where[] = 'role = :r';
            $params[':r'] = $roleFilter;
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $total = (int) Database::fetch("SELECT COUNT(*) AS c FROM users {$whereSql}", $params)['c'];

        $offset = ($page - 1) * $perPage;
        $rows = Database::fetchAll(
            "SELECT id, role, name, email, phone, status, created_at
             FROM users {$whereSql}
             ORDER BY created_at DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return [
            'rows'     => $rows,
            'total'    => $total,
            'page'     => $page,
            'perPage'  => $perPage,
            'lastPage' => (int) max(1, ceil($total / $perPage)),
        ];
    }

    public static function count(): int
    {
        return (int) Database::fetch('SELECT COUNT(*) AS c FROM users')['c'];
    }

    public static function countByRole(string $role): int
    {
        return (int) Database::fetch('SELECT COUNT(*) AS c FROM users WHERE role = :r', [':r' => $role])['c'];
    }
}
