<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('billing');

$id = (int) get('id');
$stmt = db()->prepare(
    'SELECT i.*, c.full_name, c.phone, c.email, c.address, c.customer_code, v.vehicle_number, v.brand, v.model
     FROM invoices i
     JOIN customers c ON c.id = i.customer_id
     LEFT JOIN vehicles v ON v.id = i.vehicle_id
     WHERE i.id = ?'
);
$stmt->execute([$id]);
$inv = $stmt->fetch();
if (!$inv) { flash('danger','Invoice not found.'); redirect('index.php'); }

$pageTitle = $inv['invoice_number'];
$items = db()->prepare('SELECT * FROM invoice_items WHERE invoice_id=?');
$items->execute([$id]);
$items = $items->fetchAll();

$payments = db()->prepare('SELECT p.*, u.full_name AS received_by_name FROM payments p LEFT JOIN users u ON u.id=p.received_by WHERE p.invoice_id=? ORDER BY p.payment_date');
$payments->execute([$id]);
$payments = $payments->fetchAll();

// Record payment
if (isPost() && post('action') === 'payment') {
    if (verifyCsrf(post(CSRF_TOKEN_NAME))) {
        $amt = (float) post('amount');
        $method = post('payment_method', 'cash');
        if ($amt > 0) {
            db()->prepare('INSERT INTO payments (invoice_id, payment_date, amount, payment_method, received_by) VALUES (?,CURDATE(),?,?,?)')
                ->execute([$id, $amt, $method, Auth::id()]);
            $newPaid = (float)$inv['paid_amount'] + $amt;
            $newBal = max(0, (float)$inv['total_amount'] - $newPaid);
            $status = $newBal <= 0 ? 'paid' : 'partial';
            db()->prepare('UPDATE invoices SET paid_amount=?, balance_amount=?, payment_status=?, payment_method=? WHERE id=?')
                ->execute([$newPaid, $newBal, $status, $method, $id]);
            logActivity('payment', 'billing', $id, "Payment of {$amt} received");
            flash('success', 'Payment recorded.');
            redirect('view.php?id=' . $id);
        }
    }
}

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex justify-content-between mb-3">
    <a href="index.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
    <div class="d-flex gap-2">
        <a href="print.php?id=<?= $id ?>" class="btn btn-sm btn-outline-primary" target="_blank"><i class="bi bi-printer me-1"></i>Print / PDF</a>
        <?php if ($inv['payment_status'] !== 'paid'): ?>
        <button class="btn btn-sm btn-accent" data-bs-toggle="modal" data-bs-target="#payModal"><i class="bi bi-cash me-1"></i>Record Payment</button>
        <?php endif; ?>
    </div>
</div>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between">
                <span>Invoice <strong><?= e($inv['invoice_number']) ?></strong></span>
                <?= statusBadge($inv['payment_status']) ?>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6 class="text-muted">Bill To</h6>
                        <strong><?= e($inv['full_name']) ?></strong><br>
                        <?= e($inv['phone']) ?><br>
                        <?= e($inv['address'] ?? '') ?>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <h6 class="text-muted">Details</h6>
                        Date: <?= formatDate($inv['invoice_date']) ?><br>
                        <?php if ($inv['vehicle_number']): ?>Vehicle: <?= e($inv['vehicle_number']) ?> (<?= e($inv['brand'].' '.$inv['model']) ?>)<br><?php endif; ?>
                    </div>
                </div>
                <table class="table">
                    <thead><tr><th>#</th><th>Description</th><th>Qty</th><th>Rate</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $i => $it): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><?= e($it['description']) ?></td>
                        <td><?= $it['quantity'] ?></td>
                        <td><?= formatCurrency((float)$it['unit_price']) ?></td>
                        <td class="text-end"><?= formatCurrency((float)$it['total_price']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="4" class="text-end">Subtotal</td><td class="text-end"><?= formatCurrency((float)$inv['subtotal']) ?></td></tr>
                        <?php if ((float)$inv['discount_amount'] > 0): ?>
                        <tr><td colspan="4" class="text-end">Discount</td><td class="text-end text-danger">-<?= formatCurrency((float)$inv['discount_amount']) ?></td></tr>
                        <?php endif; ?>
                        <tr><td colspan="4" class="text-end">Tax (<?= $inv['tax_percentage'] ?>%)</td><td class="text-end"><?= formatCurrency((float)$inv['tax_amount']) ?></td></tr>
                        <tr><td colspan="4" class="text-end fw-bold">Total</td><td class="text-end fw-bold fs-5"><?= formatCurrency((float)$inv['total_amount']) ?></td></tr>
                        <tr><td colspan="4" class="text-end">Paid</td><td class="text-end text-success"><?= formatCurrency((float)$inv['paid_amount']) ?></td></tr>
                        <tr><td colspan="4" class="text-end">Balance</td><td class="text-end <?= (float)$inv['balance_amount']>0?'text-danger':'text-success' ?> fw-bold"><?= formatCurrency((float)$inv['balance_amount']) ?></td></tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Payment History</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Date</th><th>Amount</th><th>Method</th></tr></thead>
                    <tbody>
                    <?php if (empty($payments)): ?>
                    <tr><td colspan="3" class="text-center text-muted">No payments</td></tr>
                    <?php else: foreach ($payments as $pay): ?>
                    <tr>
                        <td><?= formatDate($pay['payment_date']) ?></td>
                        <td><?= formatCurrency((float)$pay['amount']) ?></td>
                        <td><?= e(ucwords(str_replace('_',' ',$pay['payment_method']))) ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="payModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form method="POST"><?= csrfField() ?><input type="hidden" name="action" value="payment">
<div class="modal-header"><h5 class="modal-title">Record Payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
    <p>Balance due: <strong><?= formatCurrency((float)$inv['balance_amount']) ?></strong></p>
    <div class="mb-3"><label class="form-label">Amount *</label><input type="number" name="amount" class="form-control" step="0.01" max="<?= $inv['balance_amount'] ?>" value="<?= $inv['balance_amount'] ?>" required></div>
    <div class="mb-3"><label class="form-label">Method</label>
        <select name="payment_method" class="form-select">
            <option value="cash">Cash</option><option value="card">Card</option>
            <option value="bank_transfer">Bank Transfer</option><option value="mobile_payment">Mobile / UPI</option>
        </select>
    </div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Payment</button></div>
</form>
</div></div></div>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
