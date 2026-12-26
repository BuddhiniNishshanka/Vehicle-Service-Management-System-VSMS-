<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';

if (Auth::check()) {
    redirect(APP_URL . '/index.php');
}

$error = '';

if (isPost()) {
    if (!verifyCsrf(post(CSRF_TOKEN_NAME))) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $username = trim((string) post('username'));
        $password = (string) post('password');

        if ($username === '' || $password === '') {
            $error = 'Please enter username and password.';
        } elseif (Auth::attempt($username, $password)) {
            redirect(APP_URL . '/index.php');
        } else {
            $error = 'Invalid credentials or account locked. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | VSMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="login-page">
    <div class="login-card">
        <div class="login-logo">
            <i class="bi bi-gear-wide-connected"></i>
            <h2>VSMS</h2>
            <p>Vehicle Service Management System</p>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger py-2"><?= e($error) ?></div>
        <?php endif; ?>

        <?php
        $flash = getFlash();
        if ($flash):
        ?>
        <div class="alert alert-<?= e($flash['type']) ?> py-2"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <form method="POST" action="" autocomplete="off">
            <?= csrfField() ?>
            <div class="mb-3">
                <label class="form-label">Username or Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" name="username" class="form-control" placeholder="Enter username"
                           value="<?= e(post('username', '')) ?>" required autofocus>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="Enter password" required>
                </div>
            </div>
            <div class="d-grid mb-3">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
                </button>
            </div>
        </form>

        <div class="text-center text-muted small">
            <p class="mb-1">Demo credentials (password: <code>password</code>)</p>
            <p class="mb-0">owner / manager / advisor / tech1 / cashier</p>
        </div>
    </div>
</div>
</body>
</html>
