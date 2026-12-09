<?php

declare(strict_types=1);

final class Auth
{
    private const MAX_FAILS = 8;
    private const MAX_IP_FAILS = 30;
    private const WINDOW_MINUTES = 15;
    private const DUMMY_HASH = '$2y$10$0MpvTtZpXqAk2Atllu1Ure8grk.Bl.d3fWcz4o0wFYv/A4yVyIO7q';

    private static ?array $user = null;
    private static bool $resolved = false;

    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$user;
        }
        self::$resolved = true;
        $id = (int) ($_SESSION['uid'] ?? 0);
        if ($id <= 0) {
            return null;
        }
        $stmt = Database::pdo()->prepare('SELECT id, username, display_name, is_admin FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if (!$user) {
            self::clearSession();

            return null;
        }
        self::$user = $user;

        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function requireLogin(): void
    {
        require_installed();
        if (!self::check()) {
            $next = (string) ($_SERVER['REQUEST_URI'] ?? '');
            redirect('login.php?next=' . rawurlencode($next));
        }
    }

    public static function attempt(string $username, string $password): string
    {
        $username = trim($username);
        $ip = client_ip();
        if (self::tooManyAttempts($ip, $username)) {
            self::record($ip, $username, false);

            return 'locked';
        }
        $stmt = Database::pdo()->prepare('SELECT id, password_hash FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $row = $stmt->fetch();
        $hash = $row['password_hash'] ?? self::DUMMY_HASH;
        $ok = is_string($hash) && password_verify($password, $hash);
        if (!$row || !$ok) {
            self::record($ip, $username, false);

            return 'invalid';
        }
        self::record($ip, $username, true);
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $row['id'];
        self::$resolved = false;
        self::$user = null;
        if (random_int(1, 20) === 1) {
            Database::pdo()->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 2 DAY)');
        }

        return 'ok';
    }

    public static function logout(): void
    {
        self::clearSession();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $p['path'] ?: '/',
                'secure' => (bool) $p['secure'],
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        session_destroy();
    }

    public static function changePassword(int $id, string $current, string $new, string $confirm): string
    {
        if (mb_strlen($new) < 10) {
            return 'password_short';
        }
        if ($new !== $confirm) {
            return 'password_mismatch';
        }
        $stmt = Database::pdo()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $hash = $stmt->fetchColumn();
        if (!is_string($hash) || !password_verify($current, $hash)) {
            return 'password_wrong';
        }
        $upd = Database::pdo()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $upd->execute([password_hash($new, PASSWORD_DEFAULT), $id]);
        session_regenerate_id(true);

        return '';
    }

    public static function createUser(string $username, string $display, string $password, bool $admin): void
    {
        $stmt = Database::pdo()->prepare('INSERT INTO users (username, password_hash, display_name, is_admin) VALUES (?, ?, ?, ?)');
        $stmt->execute([
            $username,
            password_hash($password, PASSWORD_DEFAULT),
            $display,
            $admin ? 1 : 0,
        ]);
    }

    private static function tooManyAttempts(string $ip, string $username): bool
    {
        $pdo = Database::pdo();
        $userStmt = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND username = ? AND success = 0 AND attempted_at > (NOW() - INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE)');
        $userStmt->execute([$ip, mb_substr($username, 0, 64)]);
        if ((int) $userStmt->fetchColumn() >= self::MAX_FAILS) {
            return true;
        }
        $ipStmt = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND success = 0 AND attempted_at > (NOW() - INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE)');
        $ipStmt->execute([$ip]);

        return (int) $ipStmt->fetchColumn() >= self::MAX_IP_FAILS;
    }

    private static function record(string $ip, string $username, bool $success): void
    {
        $stmt = Database::pdo()->prepare('INSERT INTO login_attempts (ip, username, success) VALUES (?, ?, ?)');
        $stmt->execute([$ip, mb_substr($username, 0, 64), $success ? 1 : 0]);
    }

    private static function clearSession(): void
    {
        unset($_SESSION['uid']);
        self::$user = null;
        self::$resolved = true;
    }
}
