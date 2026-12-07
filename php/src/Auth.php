<?php
declare(strict_types=1);

namespace App;

final class Auth
{
    private static array|false|null $user = false;

    public static function user(): ?array
    {
        if (self::$user !== false) {
            return self::$user;
        }
        $id = $_SESSION['admin_id'] ?? null;
        if (!$id) {
            return self::$user = null;
        }
        $user = Database::one('SELECT * FROM admins WHERE id = ?', [$id]);
        if ($user === null) {
            unset($_SESSION['admin_id']);
        }
        return self::$user = $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function login(int $adminId): void
    {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $adminId;
        self::$user = false;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        self::$user = false;
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            redirect('/login');
        }
    }
}
