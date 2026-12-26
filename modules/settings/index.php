<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
if (!Auth::isRole('owner', 'manager')) {
    flash('danger', 'Access denied.');
    redirect(APP_URL . '/index.php');
}

$pageTitle = 'Settings';

if (isPost() && verifyCsrf(post(CSRF_TOKEN_NAME))) {
    $keys = [
        'company_name', 'company_address', 'company_city', 'company_phone', 'company_email', 'company_gstin',
        'tax_percentage', 'currency_symbol', 'invoice_prefix', 'job_prefix', 'appointment_prefix', 'customer_prefix',
        'loyalty_points_rate', 'whatsapp_api_enabled', 'whatsapp_api_url', 'whatsapp_api_token', 'theme_mode', 'items_per_page'
    ];
    $upd = db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
    foreach ($keys as $k) {
        if (isset($_POST[$k])) {
            $upd->execute([$k, trim((string) $_POST[$k])]);
        }
    }
    logActivity('update', 'settings', null, 'Settings updated');
    flash('success', 'Settings saved successfully.');
    redirect('index.php');
}

$settings = [];
$rows = db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
foreach ($rows as $r) $settings[$r['setting_key']] = $r['setting_value'];

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-8">
<form method="POST"><?= csrfField() ?>

<div class="card mb-3">
    <div class="card-header">Company Information</div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Company Name</label><input type="text" name="company_name" class="form-control" value="<?= e($settings['company_name'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label">Phone</label><input type="text" name="company_phone" class="form-control" value="<?= e($settings['company_phone'] ?? '') ?>"></div>
            <div class="col-12"><label class="form-label">Address</label><input type="text" name="company_address" class="form-control" value="<?= e($settings['company_address'] ?? '') ?>"></div>
            <div class="col-md-4"><label class="form-label">City</label><input type="text" name="company_city" class="form-control" value="<?= e($settings['company_city'] ?? '') ?>"></div>
            <div class="col-md-4"><label class="form-label">Email</label><input type="email" name="company_email" class="form-control" value="<?= e($settings['company_email'] ?? '') ?>"></div>
            <div class="col-md-4"><label class="form-label">GSTIN</label><input type="text" name="company_gstin" class="form-control" value="<?= e($settings['company_gstin'] ?? '') ?>"></div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header">Billing & Codes</div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-3"><label class="form-label">Tax %</label><input type="number" name="tax_percentage" class="form-control" step="0.01" value="<?= e($settings['tax_percentage'] ?? '18') ?>"></div>
            <div class="col-md-3"><label class="form-label">Currency</label><input type="text" name="currency_symbol" class="form-control" value="<?= e($settings['currency_symbol'] ?? 'Rs.') ?>"></div>
            <div class="col-md-3"><label class="form-label">Loyalty Rate (%)</label><input type="number" name="loyalty_points_rate" class="form-control" step="0.1" value="<?= e($settings['loyalty_points_rate'] ?? '1') ?>"></div>
            <div class="col-md-3"><label class="form-label">Items/Page</label><input type="number" name="items_per_page" class="form-control" value="<?= e($settings['items_per_page'] ?? '15') ?>"></div>
            <div class="col-md-3"><label class="form-label">Invoice Prefix</label><input type="text" name="invoice_prefix" class="form-control" value="<?= e($settings['invoice_prefix'] ?? 'INV') ?>"></div>
            <div class="col-md-3"><label class="form-label">Job Prefix</label><input type="text" name="job_prefix" class="form-control" value="<?= e($settings['job_prefix'] ?? 'JOB') ?>"></div>
            <div class="col-md-3"><label class="form-label">Appt Prefix</label><input type="text" name="appointment_prefix" class="form-control" value="<?= e($settings['appointment_prefix'] ?? 'APT') ?>"></div>
            <div class="col-md-3"><label class="form-label">Customer Prefix</label><input type="text" name="customer_prefix" class="form-control" value="<?= e($settings['customer_prefix'] ?? 'CUS') ?>"></div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header">WhatsApp Integration</div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4"><label class="form-label">Enabled</label>
                <select name="whatsapp_api_enabled" class="form-select">
                    <option value="0" <?= ($settings['whatsapp_api_enabled'] ?? '0') === '0' ? 'selected' : '' ?>>No</option>
                    <option value="1" <?= ($settings['whatsapp_api_enabled'] ?? '0') === '1' ? 'selected' : '' ?>>Yes</option>
                </select>
            </div>
            <div class="col-md-4"><label class="form-label">API URL</label><input type="text" name="whatsapp_api_url" class="form-control" value="<?= e($settings['whatsapp_api_url'] ?? '') ?>" placeholder="https://api.whatsapp..."></div>
            <div class="col-md-4"><label class="form-label">API Token</label><input type="text" name="whatsapp_api_token" class="form-control" value="<?= e($settings['whatsapp_api_token'] ?? '') ?>"></div>
        </div>
        <p class="small text-muted mt-2 mb-0">Configure your WhatsApp Business API or third-party provider (Twilio, MessageBird, etc.) to enable appointment reminders and notifications.</p>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header">UI</div>
    <div class="card-body">
        <div class="col-md-4"><label class="form-label">Default Theme</label>
            <select name="theme_mode" class="form-select">
                <option value="light" <?= ($settings['theme_mode'] ?? 'light') === 'light' ? 'selected' : '' ?>>Light</option>
                <option value="dark" <?= ($settings['theme_mode'] ?? '') === 'dark' ? 'selected' : '' ?>>Dark</option>
            </select>
        </div>
    </div>
</div>

<button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Settings</button>
</form>
</div></div>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
