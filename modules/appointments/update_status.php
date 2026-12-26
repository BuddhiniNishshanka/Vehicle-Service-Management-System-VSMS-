<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('appointments');

$id = (int) get('id');
$status = get('status', '');
$allowed = ['pending','confirmed','in_progress','completed','cancelled','no_show'];

if ($id && in_array($status, $allowed, true)) {
    db()->prepare('UPDATE appointments SET status=? WHERE id=?')->execute([$status, $id]);
    logActivity('update_status', 'appointments', $id, "Status set to {$status}");
    flash('success', 'Appointment status updated.');
}
redirect('index.php');
