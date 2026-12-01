<?php

declare(strict_types=1);

namespace App\Core;

class Auth
{
    private const USER_KEY = 'auth_user';
    private const LAST_ACTIVITY_KEY = 'last_activity_at';
    private const FLASH_KEY = '_flash_messages';

    public static function initSession(int $idleTimeoutSeconds = 1800): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? null) == 443);

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_name('MERIDIAN_PORTAL_SESSID');
        session_start();

        if (isset($_SESSION[self::USER_KEY])) {
            $lastActivity = (int) ($_SESSION[self::LAST_ACTIVITY_KEY] ?? 0);
            if ($lastActivity > 0 && (time() - $lastActivity) > $idleTimeoutSeconds) {
                self::logout();
                self::initSession($idleTimeoutSeconds);
                self::flash('warning', 'Your session expired after 30 minutes of inactivity. Please sign in again.');
                return;
            }
            $_SESSION[self::LAST_ACTIVITY_KEY] = time();
        }
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        Csrf::regenerate();

        $_SESSION[self::USER_KEY] = [
            'id' => (int) $user['id'],
            'name' => (string) $user['name'],
            'email' => (string) $user['email'],
            'role' => (string) $user['role'],
        ];
        $_SESSION[self::LAST_ACTIVITY_KEY] = time();
    }

    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function check(): bool
    {
        return isset($_SESSION[self::USER_KEY]['id']);
    }

    public static function user(): ?array
    {
        return $_SESSION[self::USER_KEY] ?? null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION[self::USER_KEY]['id']) ? (int) $_SESSION[self::USER_KEY]['id'] : null;
    }

    public static function role(): ?string
    {
        return $_SESSION[self::USER_KEY]['role'] ?? null;
    }

    public static function hasRole(string|array $roles): bool
    {
        $currentRole = self::role();
        if ($currentRole === null) {
            return false;
        }
        $allowed = is_array($roles) ? $roles : [$roles];
        return in_array($currentRole, $allowed, true);
    }

    public static function dashboardUrl(?string $role = null): string
    {
        $role = $role ?? self::role();
        return match ($role) {
            'admin' => '/admin/dashboard',
            'sales_rep' => '/sales/dashboard',
            'credit_manager' => '/credit/dashboard',
            'warehouse' => '/warehouse/dashboard',
            default => '/login',
        };
    }

    public static function roleLabel(string $role): string
    {
        return match ($role) {
            'admin' => 'Administrator',
            'sales_rep' => 'Sales Representative',
            'credit_manager' => 'Credit Manager',
            'warehouse' => 'Warehouse Dispatcher',
            default => ucfirst($role),
        };
    }

    public static function flash(string $type, string $message): void
    {
        if (!isset($_SESSION[self::FLASH_KEY])) {
            $_SESSION[self::FLASH_KEY] = [];
        }
        $_SESSION[self::FLASH_KEY][] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    public static function consumeFlashes(): array
    {
        $messages = $_SESSION[self::FLASH_KEY] ?? [];
        unset($_SESSION[self::FLASH_KEY]);
        return $messages;
    }
}
