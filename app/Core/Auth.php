<?php
class Auth{
    public static function csrfToken(): string
    {
        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrfToken($token): bool
    {
        $sessionToken = $_SESSION['csrf_token'] ?? null;

        return is_string($token)
            && is_string($sessionToken)
            && hash_equals($sessionToken, $token);
    }

    public static function check(): bool
    {
        return isset($_SESSION['user']['id']);
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            header('Location: ' . APP_BASE_URL . '/login');
            exit;
        }
    }

    public static function requireRole($role){
        self::requireLogin();

        $userRole = $_SESSION['user']['role'] ?? null;

        if (!is_string($userRole) || $userRole != $role) {
            http_response_code(403);
            exit('Forbidden');
        }
    }
}
