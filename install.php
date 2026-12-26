<?php
/**
 * VSMS One-time Install Helper
 * Run once after importing schema.sql to set proper password hashes.
 * DELETE this file after use.
 */
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

$defaultPassword = 'password';
$hash = password_hash($defaultPassword, PASSWORD_BCRYPT, ['cost' => 12]);

try {
    $stmt = db()->prepare('UPDATE users SET password = ?');
    $stmt->execute([$hash]);
    $count = $stmt->rowCount();
    echo "<h2>VSMS Install Complete</h2>";
    echo "<p>Updated password hash for <strong>{$count}</strong> users.</p>";
    echo "<p>Default password for all demo accounts: <code>{$defaultPassword}</code></p>";
    echo "<p><strong>Delete this file (install.php) immediately.</strong></p>";
    echo "<p><a href='modules/auth/login.php'>Go to Login</a></p>";
} catch (Throwable $e) {
    echo "<h2>Error</h2><p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Make sure you have imported database/schema.sql and configured config/config.php</p>";
}
