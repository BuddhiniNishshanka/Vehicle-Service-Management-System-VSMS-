<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::logout();
flash('success', 'You have been logged out successfully.');
redirect(APP_URL . '/modules/auth/login.php');
