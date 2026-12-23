<?php
namespace App\Core;
class Security
{
    public static function startSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            ini_set('session.use_strict_mode', '1');
            session_set_cookie_params([
                'httponly' => true,
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'samesite' => 'Lax',
                'path' => '/',
            ]);
            session_start();
        }
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }
    public static function csrf(): string
    {
        return $_SESSION['csrf_token'] ?? '';
    }
    public static function verifyCsrf(): void
    {
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            self::abort(419, 'Your form expired. Please go back, refresh and try again.');
        }
    }
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    public static function abort(int $status, string $message): never
    {
        http_response_code($status);
        echo '<!doctype html><html><head><meta charset="utf-8"><title>CareNivo</title></head><body style="font-family:Arial;margin:4rem"><h1>' .
            self::e((string) $status) .
            '</h1><p>' .
            self::e($message) .
            '</p><p><a href="index.php">Return</a></p></body></html>';
        exit();
    }
}
