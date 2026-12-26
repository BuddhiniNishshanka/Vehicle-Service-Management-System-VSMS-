<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('customers');

$pageTitle = 'Add Customer';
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

        if ($name === '') $errors[] = 'Full name is required.';
        if ($phone === '') $errors[] = 'Phone number is required.';
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email.';

        // Check duplicate phone
        $chk = db()->prepare('SELECT id FROM customers WHERE phone = ?');
        $chk->execute([$phone]);
        if ($chk->fetch()) $errors[] = 'A customer with this phone number already exists.';

        if (empty($errors)) {
            $code = nextCode('customers', 'customer_code', getSetting('customer_prefix', 'CUS'));
            $stmt = db()->prepare(
                'INSERT INTO customers (customer_code, full_name, phone, email, address, city, notes, status, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$code, $name, $phone, $email ?: null, $address ?: null, $city ?: null, $notes ?: null, $status, Auth::id()]);
            $id = (int) db()->lastInsertId();
            logActivity('create', 'customers', $id, "Created customer {$code}");
            flash('success', "Customer {$code} created successfully.");
            redirect('view.php?id=' . $id);
        }
    }
}

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-person-plus me-2"></i>Register New Customer</div>
            <div class="card-body">
                <?php if ($errors): ?>
                <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <form method="POST">
                    <?= csrfField() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="full_name" class="form-control" value="<?= e(post('full_name', '')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone Number *</label>
                            <input type="text" name="phone" class="form-control" value="<?= e(post('phone', '')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= e(post('email', '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control" value="<?= e(post('city', '')) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2"><?= e(post('address', '')) ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2"><?= e(post('notes', '')) ?></textarea>
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Customer</button>
                        <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
