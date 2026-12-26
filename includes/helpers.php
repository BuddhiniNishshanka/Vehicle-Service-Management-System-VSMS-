<?php
/**
 * Global Helper Functions
 */

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function jsonResponse(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function generateCode(string $prefix, int $length = 4): string
{
    return $prefix . '-' . str_pad((string) random_int(1, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);
}

function formatCurrency(float $amount, string $symbol = 'Rs.'): string
{
    return $symbol . number_format($amount, 2);
}

function formatDate(?string $date, string $format = 'd M Y'): string
{
    if (empty($date) || $date === '0000-00-00') {
        return '-';
    }
    return date($format, strtotime($date));
}

function formatDateTime(?string $datetime): string
{
    if (empty($datetime)) {
        return '-';
    }
    return date('d M Y, h:i A', strtotime($datetime));
}

function timeAgo(string $datetime): string
{
    $time = strtotime($datetime);
    $diff = time() - $time;
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hrs ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return formatDate($datetime);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function csrfToken(): string
{
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function csrfField(): string
{
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(?string $token): bool
{
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token ?? '');
}

function isPost(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function input(string $key, mixed $default = null): mixed
{
    return $_POST[$key] ?? $_GET[$key] ?? $default;
}

function post(string $key, mixed $default = null): mixed
{
    return $_POST[$key] ?? $default;
}

function get(string $key, mixed $default = null): mixed
{
    return $_GET[$key] ?? $default;
}

function paginate(int $total, int $page, int $perPage = ITEMS_PER_PAGE): array
{
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = max(1, min($page, $totalPages));
    $offset = ($page - 1) * $perPage;
    return [
        'total'       => $total,
        'per_page'    => $perPage,
        'current'     => $page,
        'total_pages' => $totalPages,
        'offset'      => $offset,
        'has_prev'    => $page > 1,
        'has_next'    => $page < $totalPages,
    ];
}

function statusBadge(string $status): string
{
    $map = [
        'active'      => 'success',
        'inactive'    => 'secondary',
        'pending'     => 'warning',
        'confirmed'   => 'info',
        'in_progress' => 'primary',
        'completed'   => 'success',
        'delivered'   => 'success',
        'cancelled'   => 'danger',
        'paid'        => 'success',
        'unpaid'      => 'danger',
        'partial'     => 'warning',
        'suspended'   => 'danger',
        'blacklisted' => 'dark',
        'no_show'     => 'secondary',
        'waiting_parts' => 'warning',
        'on_leave'    => 'info',
    ];
    $color = $map[strtolower($status)] ?? 'secondary';
    $label = ucwords(str_replace('_', ' ', $status));
    return '<span class="badge bg-' . $color . '">' . e($label) . '</span>';
}

function logActivity(string $action, ?string $module = null, ?int $recordId = null, ?string $description = null): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO activity_logs (user_id, action, module, record_id, description, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $_SESSION['user_id'] ?? null,
            $action,
            $module,
            $recordId,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? null,
            substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
        ]);
    } catch (Throwable $e) {
        // Silent fail for logging
    }
}

function getSetting(string $key, mixed $default = null): mixed
{
    static $cache = [];
    if (!isset($cache[$key])) {
        $stmt = db()->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        $cache[$key] = $row ? $row['setting_value'] : $default;
    }
    return $cache[$key] ?? $default;
}

function nextCode(string $table, string $column, string $prefix): string
{
    $stmt = db()->query("SELECT MAX(CAST(SUBSTRING({$column}, LENGTH('{$prefix}-') + 1) AS UNSIGNED)) AS max_num FROM {$table} WHERE {$column} LIKE '{$prefix}-%'");
    $row = $stmt->fetch();
    $next = ((int) ($row['max_num'] ?? 0)) + 1;
    return $prefix . '-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
}
