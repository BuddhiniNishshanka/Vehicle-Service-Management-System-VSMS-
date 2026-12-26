<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/init.php';
Auth::requireLogin();

$customerId = (int) get('customer_id');
$stmt = db()->prepare('SELECT id, vehicle_number, brand, model FROM vehicles WHERE customer_id = ? AND status = "active" ORDER BY vehicle_number');
$stmt->execute([$customerId]);
jsonResponse(['vehicles' => $stmt->fetchAll()]);
