<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('customers');

$id = (int) get('id');
$stmt = db()->prepare('SELECT * FROM customers WHERE id = ?');
$stmt->execute([$id]);
$customer = $stmt->fetch();
if (!$customer) {
    flash('danger', 'Customer not found.');
    redirect('index.php');
}

$pageTitle = 'Edit Customer';
$errors = [];

if (isPost()) {
    if (!verifyCsrf(post(CSRF_TOKEN_NAME))) {
        $errors[] = 'Invalid security token.';
    } else {
        $name  = trim((string) post('full_name'));
        $phone = trim((string) post('phone'));
        $email = trim((string) post('email'));
        $address = trim((string) post('address'));
        $city = trim((string) post('city'));
        $notes = trim((string) post('notes'));
        $status = post('status', 'active');
        $points = (int) post('loyalty_points', 0);

        if ($name === '') $errors[] = 'Full name is required.';
        if ($phone === '') $errors[] = 'Phone number is required.';

        $chk = db()->prepare('SELECT id FROM customers WHERE phone = ? AND id != ?');
        $chk->execute([$phone, $id]);
        if ($chk->fetch()) $errors[] = 'Phone number already used by another customer.';

        if (empty($errors)) {
            $upd = db()->prepare(
                'UPDATE customers SET full_name=?, phone=?, email=?, address=?, city=?, notes=?, status=?, loyalty_points=? WHERE id=?'
            );
            $upd->execute([$name, $phone, $email ?: null, $address ?: null, $city ?: null, $notes ?: null, $status, $points, $id]);
            logActivity('update', 'customers', $id, "Updated customer {$customer['customer_code']}");
            flash('success', 'Customer updated successfully.');
            redirect('view.php?id=' . $id);
        }
    }
} else {
    $_POST = $customer;
}

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Edit Customer — <?= e($customer['customer_code']) ?></div>
            <div class="card-body">
                <?php if ($errors): ?>
                <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <form method="POST">
                    <?= csrfField() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="full_name" class="form-control" value="<?= e(post('full_name')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone *</label>
                            <input type="text" name="phone" class="form-control" value="<?= e(post('phone')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= e(post('email')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control" value="<?= e(post('city')) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2"><?= e(post('address')) ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Loyalty Points</label>
                            <input type="number" name="loyalty_points" class="form-control" value="<?= (int)post('loyalty_points') ?>" min="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <?php foreach (['active','inactive','blacklisted'] as $s): ?>
                                <option value="<?= $s ?>" <?= post('status') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2"><?= e(post('notes')) ?></textarea>
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Update</button>
                        <a href="view.php?id=<?= $id ?>" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
