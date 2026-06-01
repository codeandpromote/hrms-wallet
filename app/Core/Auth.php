<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    public static function login(array $user): void
    {
        Session::regenerate();
        $_SESSION['uid']   = (int) $user['id'];
        $_SESSION['role']  = (string) $user['role'];
        $_SESSION['uname'] = (string) $user['name'];
        $_SESSION['login_at'] = time();
    }

    public static function logout(): void
    {
        Session::destroy();
    }

    public static function check(): bool
    {
        return isset($_SESSION['uid']) && isset($_SESSION['role']);
    }

    public static function id(): ?int
    {
        return isset($_SESSION['uid']) ? (int) $_SESSION['uid'] : null;
    }

    public static function role(): ?string
    {
        return $_SESSION['role'] ?? null;
    }

    public static function isAdmin(): bool
    {
        return self::check() && self::role() === 'admin';
    }

    public static function user(): ?array
    {
        if (!self::check()) return null;
        $row = Database::fetch('SELECT * FROM users WHERE id = :id', [':id' => self::id()]);
        return $row ?: null;
    }

    public static function requireAuth(): void
    {
        if (!self::check()) {
            flash_set('error', 'Please log in to continue.');
            redirect('login');
        }
    }

    public static function requireAdmin(): void
    {
        self::requireAuth();
        if (!self::isAdmin()) {
            http_response_code(403);
            echo 'Forbidden';
            exit;
        }
    }

    public static function requireUser(): void
    {
        self::requireAuth();
        if (self::isAdmin()) {
            redirect('admin');
        }
    }
}
