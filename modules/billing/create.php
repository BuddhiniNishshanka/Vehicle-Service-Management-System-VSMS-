<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('billing');

$pageTitle = 'Generate Invoice';
$errors = [];
$jobId = (int) get('job_card_id', 0);

$job = null;
$services = [];
$parts = [];
if ($jobId) {
    $stmt = db()->prepare(
        'SELECT jc.*, c.full_name, c.phone, v.vehicle_number FROM job_cards jc
         JOIN customers c ON c.id=jc.customer_id JOIN vehicles v ON v.id=jc.vehicle_id WHERE jc.id=?'
    );
    $stmt->execute([$jobId]);
    $job = $stmt->fetch();
    if ($job) {
        $services = db()->prepare('SELECT * FROM job_card_services WHERE job_card_id=?')->execute([$jobId]) ? db()->query("SELECT * FROM job_card_services WHERE job_card_id={$jobId}")->fetchAll() : [];
        $s = db()->prepare('SELECT * FROM job_card_services WHERE job_card_id=?');
        $s->execute([$jobId]);
        $services = $s->fetchAll();
        $p = db()->prepare('SELECT jcp.*, sp.name FROM job_card_parts jcp JOIN spare_parts sp ON sp.id=jcp.part_id WHERE jcp.job_card_id=?');
        $p->execute([$jobId]);
        $parts = $p->fetchAll();
    }
}

$taxPct = (float) getSetting('tax_percentage', 18);

if (isPost()) {
    if (!verifyCsrf(post(CSRF_TOKEN_NAME))) {
        $errors[] = 'Invalid token.';
    } else {
        $customerId = (int) post('customer_id');
        $vehicleId = post('vehicle_id') ? (int) post('vehicle_id') : null;
        $jobCardId = post('job_card_id') ? (int) post('job_card_id') : null;
        $discountType = post('discount_type', 'fixed');
        $discountValue = (float) post('discount_value', 0);
        $taxPct = (float) post('tax_percentage', $taxPct);
        $payMethod = post('payment_method') ?: null;
        $paidAmount = (float) post('paid_amount', 0);
        $notes = trim((string) post('notes'));

        $itemDescs = post('item_desc', []) ?: [];
        $itemQtys = post('item_qty', []) ?: [];
        $itemPrices = post('item_price', []) ?: [];
        $itemTypes = post('item_type', []) ?: [];

        $subtotal = 0;
        $items = [];
        foreach ($itemDescs as $i => $desc) {
            $desc = trim($desc);
            if ($desc === '') continue;
            $qty = (float) ($itemQtys[$i] ?? 1);
            $price = (float) ($itemPrices[$i] ?? 0);
            $total = $qty * $price;
            $subtotal += $total;
            $items[] = ['type' => $itemTypes[$i] ?? 'other', 'desc' => $desc, 'qty' => $qty, 'price' => $price, 'total' => $total];
        }

        if (!$customerId || empty($items)) {
            $errors[] = 'Customer and at least one item required.';
        }

        if (empty($errors)) {
            $discountAmt = $discountType === 'percentage' ? ($subtotal * $discountValue / 100) : $discountValue;
            $afterDiscount = max(0, $subtotal - $discountAmt);
            $taxAmt = $afterDiscount * $taxPct / 100;
            $totalAmt = $afterDiscount + $taxAmt;
            $balance = max(0, $totalAmt - $paidAmount);
            $payStatus = $paidAmount <= 0 ? 'unpaid' : ($balance <= 0 ? 'paid' : 'partial');

            $invNo = nextCode('invoices', 'invoice_number', getSetting('invoice_prefix', 'INV'));
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO invoices (invoice_number, job_card_id, customer_id, vehicle_id, invoice_date, subtotal, discount_type, discount_value, discount_amount, tax_percentage, tax_amount, total_amount, paid_amount, balance_amount, payment_status, payment_method, notes, created_by)
                     VALUES (?,?,?,?,CURDATE(),?,?,?,?,?,?,?,?,?,?,?,?,?)'
                );
                $stmt->execute([$invNo, $jobCardId, $customerId, $vehicleId, $subtotal, $discountType, $discountValue, $discountAmt, $taxPct, $taxAmt, $totalAmt, $paidAmount, $balance, $payStatus, $payMethod, $notes ?: null, Auth::id()]);
                $invId = (int) $pdo->lastInsertId();

                $itemStmt = $pdo->prepare('INSERT INTO invoice_items (invoice_id, item_type, description, quantity, unit_price, total_price) VALUES (?,?,?,?,?,?)');
                foreach ($items as $it) {
                    $itemStmt->execute([$invId, $it['type'], $it['desc'], $it['qty'], $it['price'], $it['total']]);
                }

                if ($paidAmount > 0) {
                    $pdo->prepare('INSERT INTO payments (invoice_id, payment_date, amount, payment_method, received_by) VALUES (?,CURDATE(),?,?,?)')
                        ->execute([$invId, $paidAmount, $payMethod ?: 'cash', Auth::id()]);
                }

                // Loyalty points
                $rate = (float) getSetting('loyalty_points_rate', 1);
                $pts = (int) floor($paidAmount * $rate / 100);
                if ($pts > 0) {
                    $pdo->prepare('UPDATE customers SET loyalty_points = loyalty_points + ? WHERE id=?')->execute([$pts, $customerId]);
                }

                if ($jobCardId) {
                    $pdo->prepare('UPDATE job_cards SET status="delivered" WHERE id=? AND status="completed"')->execute([$jobCardId]);
                }

                $pdo->commit();
                logActivity('create', 'billing', $invId, "Invoice {$invNo} created");
                flash('success', "Invoice {$invNo} generated.");
                redirect('view.php?id=' . $invId);
            } catch (Throwable $ex) {
                $pdo->rollBack();
                $errors[] = 'Failed: ' . $ex->getMessage();
            }
        }
    }
}

$customers = db()->query('SELECT id, full_name, phone FROM customers WHERE status="active" ORDER BY full_name')->fetchAll();
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-10">
<div class="card"><div class="card-header"><i class="bi bi-receipt me-2"></i>Generate Invoice</div>
<div class="card-body">
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST"><?= csrfField() ?>
<input type="hidden" name="job_card_id" value="<?= $jobId ?>">
<input type="hidden" name="customer_id" value="<?= $job['customer_id'] ?? '' ?>">
<input type="hidden" name="vehicle_id" value="<?= $job['vehicle_id'] ?? '' ?>">

<?php if ($job): ?>
<div class="alert alert-info py-2">
    Job: <strong><?= e($job['job_number']) ?></strong> |
    Customer: <strong><?= e($job['full_name']) ?></strong> |
    Vehicle: <strong><?= e($job['vehicle_number']) ?></strong>
</div>
<?php else: ?>
<div class="mb-3">
    <label class="form-label">Customer *</label>
    <select name="customer_id" class="form-select" required>
        <option value="">Select</option>
        <?php foreach ($customers as $c): ?>
        <option value="<?= $c['id'] ?>"><?= e($c['full_name'].' — '.$c['phone']) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<?php endif; ?>

<h6 class="mt-3">Line Items</h6>
<div class="table-responsive mb-3">
<table class="table table-sm" id="itemsTable">
<thead><tr><th>Type</th><th>Description</th><th width="80">Qty</th><th width="120">Unit Price</th><th width="40"></th></tr></thead>
<tbody>
<?php
$preItems = [];
foreach ($services as $s) $preItems[] = ['type'=>'service','desc'=>$s['service_name'],'qty'=>$s['quantity'],'price'=>$s['unit_price']];
foreach ($parts as $p) $preItems[] = ['type'=>'part','desc'=>$p['name'],'qty'=>$p['quantity'],'price'=>$p['unit_price']];
if (empty($preItems)) $preItems[] = ['type'=>'service','desc'=>'','qty'=>1,'price'=>0];
foreach ($preItems as $it):
?>
<tr>
    <td><select name="item_type[]" class="form-select form-select-sm"><option value="service" <?= $it['type']==='service'?'selected':'' ?>>Service</option><option value="part" <?= $it['type']==='part'?'selected':'' ?>>Part</option><option value="other">Other</option></select></td>
    <td><input type="text" name="item_desc[]" class="form-control form-control-sm" value="<?= e($it['desc']) ?>" required></td>
    <td><input type="number" name="item_qty[]" class="form-control form-control-sm" value="<?= $it['qty'] ?>" min="0.01" step="0.01"></td>
    <td><input type="number" name="item_price[]" class="form-control form-control-sm" value="<?= $it['price'] ?>" min="0" step="0.01"></td>
    <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove()"><i class="bi bi-trash"></i></button></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<button type="button" class="btn btn-sm btn-outline-secondary mb-3" onclick="addItemRow()"><i class="bi bi-plus"></i> Add Item</button>

<div class="row g-3">
    <div class="col-md-3">
        <label class="form-label">Discount Type</label>
        <select name="discount_type" class="form-select"><option value="fixed">Fixed (Rs.)</option><option value="percentage">Percentage (%)</option></select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Discount Value</label>
        <input type="number" name="discount_value" class="form-control" value="0" min="0" step="0.01">
    </div>
    <div class="col-md-3">
        <label class="form-label">Tax %</label>
        <input type="number" name="tax_percentage" class="form-control" value="<?= $taxPct ?>" min="0" step="0.01">
    </div>
    <div class="col-md-3">
        <label class="form-label">Payment Method</label>
        <select name="payment_method" class="form-select">
            <option value="">— Select —</option>
            <option value="cash">Cash</option>
            <option value="card">Card</option>
            <option value="bank_transfer">Bank Transfer</option>
            <option value="mobile_payment">Mobile / UPI</option>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Amount Paid Now (Rs.)</label>
        <input type="number" name="paid_amount" class="form-control" value="0" min="0" step="0.01">
    </div>
    <div class="col-md-8">
        <label class="form-label">Notes</label>
        <input type="text" name="notes" class="form-control">
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Generate Invoice</button>
    <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
</div>
</form>
</div></div></div></div>
<?php
$extraJs = '<script>
function addItemRow() {
    const tbody = document.querySelector("#itemsTable tbody");
    const tr = document.createElement("tr");
    tr.innerHTML = `<td><select name="item_type[]" class="form-select form-select-sm"><option value="service">Service</option><option value="part">Part</option><option value="other">Other</option></select></td>
        <td><input type="text" name="item_desc[]" class="form-control form-control-sm" required></td>
        <td><input type="number" name="item_qty[]" class="form-control form-control-sm" value="1" min="0.01" step="0.01"></td>
        <td><input type="number" name="item_price[]" class="form-control form-control-sm" value="0" min="0" step="0.01"></td>
        <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest(\'tr\').remove()"><i class="bi bi-trash"></i></button></td>`;
    tbody.appendChild(tr);
}
</script>';
require_once dirname(__DIR__, 2) . '/includes/footer.php';
?>
