<?php
/**
 * Authentication & Authorization
 */

declare(strict_types=1);

class Auth
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_samesite', 'Strict');
            ini_set('session.use_strict_mode', '1');
            if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
                ini_set('session.cookie_secure', '1');
            }
            session_name(SESSION_NAME);
            session_start();
        }
    }

    public static function attempt(string $username, string $password): bool
    {
        $stmt = db()->prepare(
            'SELECT u.*, r.name AS role_name, r.permissions
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE (u.username = ? OR u.email = ?) AND u.status = "active"
             LIMIT 1'
        );
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        if (!$user) {
            return false;
        }

        // Check lockout
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            return false;
        }

        if (!password_verify($password, $user['password'])) {
            $attempts = (int) $user['login_attempts'] + 1;
            $locked = $attempts >= 5 ? date('Y-m-d H:i:s', time() + 900) : null;
            $upd = db()->prepare('UPDATE users SET login_attempts = ?, locked_until = ? WHERE id = ?');
            $upd->execute([$attempts, $locked, $user['id']]);
            return false;
        }

        // Success
        $upd = db()->prepare('UPDATE users SET login_attempts = 0, locked_until = NULL, last_login = NOW() WHERE id = ?');
        $upd->execute([$user['id']]);

        session_regenerate_id(true);
        $_SESSION['user_id']    = (int) $user['id'];
        $_SESSION['username']   = $user['username'];
        $_SESSION['full_name']  = $user['full_name'];
        $_SESSION['role_id']    = (int) $user['role_id'];
        $_SESSION['role_name']  = $user['role_name'];
        $_SESSION['permissions'] = json_decode($user['permissions'] ?? '[]', true) ?: [];
        $_SESSION['avatar']     = $user['avatar'];
        $_SESSION['logged_in']  = true;
        $_SESSION['login_time'] = time();

        logActivity('login', 'auth', (int) $user['id'], 'User logged in');
        return true;
    }

    public static function check(): bool
    {
        if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
            return false;
        }
        // Session timeout
        if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > SESSION_LIFETIME) {
            self::logout();
            return false;
        }
        return true;
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }
        return [
            'id'          => $_SESSION['user_id'],
            'username'    => $_SESSION['username'],
            'full_name'   => $_SESSION['full_name'],
            'role_id'     => $_SESSION['role_id'],
            'role_name'   => $_SESSION['role_name'],
            'permissions' => $_SESSION['permissions'],
            'avatar'      => $_SESSION['avatar'] ?? null,
        ];
    }

    public static function id(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }

    public static function hasPermission(string $permission): bool
    {
        $perms = $_SESSION['permissions'] ?? [];
        if (in_array('*', $perms, true)) {
            return true;
        }
        // Exact match
        if (in_array($permission, $perms, true)) {
            return true;
        }
        // Module level (e.g. "billing" allows "billing.view")
        $module = explode('.', $permission)[0];
        if (in_array($module, $perms, true)) {
            return true;
        }
        return false;
    }

    public static function requirePermission(string $permission): void
    {
        if (!self::hasPermission($permission)) {
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
            }
            flash('danger', 'You do not have permission to access this resource.');
            redirect(APP_URL . '/index.php');
        }
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            flash('warning', 'Please login to continue.');
            redirect(APP_URL . '/modules/auth/login.php');
        }
    }

    public static function logout(): void
    {
        if (isset($_SESSION['user_id'])) {
            logActivity('logout', 'auth', (int) $_SESSION['user_id'], 'User logged out');
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function isRole(string ...$roles): bool
    {
        return in_array($_SESSION['role_name'] ?? '', $roles, true);
    }
}
