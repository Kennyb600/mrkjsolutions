<?php

declare(strict_types=1);

/**
 * Session-based authentication and role/ownership authorization helper.
 */
class Auth
{
    private const SESSION_KEY = 'auth_user';

    public static function loginUser(array $user): void
    {
        // Prevent session fixation by regenerating the session ID after login
        session_regenerate_id(true);

        $_SESSION[self::SESSION_KEY] = [
            'id' => (int) $user['id'],
            'client_id' => (int) ($user['client_id'] ?? 0),
            'name' => $user['name'],
            'email' => $user['email'],
            'company_name' => $user['company_name'],
            'role' => $user['role'],
        ];
    }

    public static function logout(): void
    {
        unset($_SESSION[self::SESSION_KEY]);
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

        session_destroy();
    }

    public static function check(): bool
    {
        return isset($_SESSION[self::SESSION_KEY]['id']);
    }

    public static function user(): ?array
    {
        return $_SESSION[self::SESSION_KEY] ?? null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION[self::SESSION_KEY]['id'])
            ? (int) $_SESSION[self::SESSION_KEY]['id']
            : null;
    }

    public static function clientId(): ?int
    {
        return isset($_SESSION[self::SESSION_KEY]['client_id'])
            ? (int) $_SESSION[self::SESSION_KEY]['client_id']
            : null;
    }

    public static function isAdmin(): bool
    {
        return (($_SESSION[self::SESSION_KEY]['role'] ?? '') === 'admin');
    }

    public static function isTechnician(): bool
    {
        return (($_SESSION[self::SESSION_KEY]['role'] ?? '') === 'technician');
    }

    /**
     * Returns true for Technicians and Help Desk Administrators.
     */
    public static function isStaff(): bool
    {
        return in_array($_SESSION[self::SESSION_KEY]['role'] ?? '', ['technician', 'admin'], true);
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            Flash::set('warning', 'Please sign in to access the support portal.');
            header('Location: ' . base_url('login'));
            exit;
        }
    }

    public static function requireStaff(): void
    {
        self::requireLogin();
        if (!self::isStaff()) {
            http_response_code(403);
            Flash::set('danger', 'Access denied. Technician or Help Desk Administration privileges are required.');
            header('Location: ' . base_url('tickets'));
            exit;
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            http_response_code(403);
            Flash::set('danger', 'Access denied. Help Desk Administration privileges are required.');
            header('Location: ' . base_url('tickets'));
            exit;
        }
    }

    /**
     * Regular users may access tickets belonging to their company; Technicians and Help Desk Admins may access all tickets.
     */
    public static function canAccessTicket(array $ticket): bool
    {
        if (!self::check()) {
            return false;
        }

        if (self::isStaff()) {
            return true;
        }

        $clientId = self::clientId();
        if ($clientId !== null && $clientId > 0 && isset($ticket['client_id'])) {
            return (int) $ticket['client_id'] === $clientId;
        }

        return (int) ($ticket['user_id'] ?? 0) === self::id();
    }
}

