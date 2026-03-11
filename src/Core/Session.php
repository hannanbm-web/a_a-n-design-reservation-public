<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Session Management Class
 *
 * NOTE: WordPressのセッションとは完全に分離されています。
 * セッション名は 'RSV_' プレフィックスを使用し、
 * WordPress の 'wordpress_*' とは衝突しません。
 */
class Session
{
    private string $name;
    private bool $autoStart;

    /**
     * @param array{
     *     name?: string,
     *     auto_start?: bool
     * } $config
     */
    public function __construct(array $config = [])
    {
        // WordPress との衝突を避けるため RSV_ プレフィックスを使用
        $this->name = $config['name'] ?? 'RSV_SESSION_ID';
        $this->autoStart = $config['auto_start'] ?? true;

        if ($this->autoStart && session_status() === PHP_SESSION_NONE) {
            $this->start();
        }
    }

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name($this->name);

        // Secure session settings
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Get a value from session
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Set a value in session
     *
     * @param string $key
     * @param mixed $value
     */
    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    /**
     * Check if a key exists in session
     */
    public function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    /**
     * Remove a key from session
     */
    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Set a flash message (available only for next request)
     */
    public function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash'][$key] = $value;
    }

    /**
     * Get and remove a flash message
     */
    public function getFlash(string $key, mixed $default = null): mixed
    {
        $value = $_SESSION['_flash'][$key] ?? $default;
        unset($_SESSION['_flash'][$key]);
        return $value;
    }

    /**
     * Regenerate session ID (call after login for security)
     */
    public function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /**
     * Destroy the session
     */
    public function destroy(): void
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
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }

    /**
     * Get all session data
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $_SESSION ?? [];
    }
}
