<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('billing');

$pageTitle = 'Invoices & Billing';
$search = trim((string) get('q', ''));
$status = get('status', '');
$page = max(1, (int) get('page', 1));

$where = ['1=1'];
$params = [];
if ($search) {
    $where[] = '(i.invoice_number LIKE ? OR c.full_name LIKE ? OR c.phone LIKE ?)';
    $s = "%{$search}%";
    $params = array_merge($params, [$s, $s, $s]);
}
if ($status) { $where[] = 'i.payment_status = ?'; $params[] = $status; }
$whereSql = implode(' AND ', $where);

$countStmt = db()->prepare("SELECT COUNT(*) FROM invoices i JOIN customers c ON c.id=i.customer_id WHERE {$whereSql}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pager = paginate($total, $page);

$stmt = db()->prepare(
    "SELECT i.*, c.full_name, c.phone, v.vehicle_number
     FROM invoices i
     JOIN customers c ON c.id = i.customer_id
     LEFT JOIN vehicles v ON v.id = i.vehicle_id
     WHERE {$whereSql}
     ORDER BY i.invoice_date DESC, i.id DESC
     LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$invoices = $stmt->fetchAll();

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <form method="GET" class="d-flex gap-2">
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Search invoice, customer..." value="<?= e($search) ?>" style="min-width:220px">
        <select name="status" class="form-select form-select-sm" style="width:130px">
            <option value="">All</option>
            <?php foreach (['unpaid','partial','paid','refunded'] as $s): ?>
            <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
    </form>
    <a href="create.php" class="btn btn-accent btn-sm"><i class="bi bi-plus-lg me-1"></i>New Invoice</a>
</div>
<div class="card"><div class="card-body p-0"><div class="table-responsive">
<table class="table table-hover mb-0">
<thead><tr><th>Invoice #</th><th>Date</th><th>Customer</th><th>Vehicle</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th><th width="90">Actions</th></tr></thead>
<tbody>
<?php if (empty($invoices)): ?>
<tr><td colspan="9" class="text-center text-muted py-4">No invoices found</td></tr>
<?php else: foreach ($invoices as $inv): ?>
<tr>
    <td><strong><?= e($inv['invoice_number']) ?></strong></td>
    <td><?= formatDate($inv['invoice_date']) ?></td>
    <td><?= e($inv['full_name']) ?><br><small class="text-muted"><?= e($inv['phone']) ?></small></td>
    <td><?= e($inv['vehicle_number'] ?? '-') ?></td>
    <td><?= formatCurrency((float)$inv['total_amount']) ?></td>
    <td><?= formatCurrency((float)$inv['paid_amount']) ?></td>
    <td><?= formatCurrency((float)$inv['balance_amount']) ?></td>
    <td><?= statusBadge($inv['payment_status']) ?></td>
    <td>
        <a href="view.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-outline-primary btn-action"><i class="bi bi-eye"></i></a>
        <a href="print.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-outline-secondary btn-action" target="_blank"><i class="bi bi-printer"></i></a>
    </td>
</tr>
<?php endforeach; endif; ?>
</tbody>
</table>
</div></div></div>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
