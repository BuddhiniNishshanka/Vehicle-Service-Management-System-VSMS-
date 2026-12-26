<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('jobcards');

$apptId = (int) get('appointment_id');
if ($apptId) {
    redirect(APP_URL . '/modules/jobcards/create.php?appointment_id=' . $apptId);
}
redirect(APP_URL . '/modules/jobcards/create.php');
