<?php
/**
 * B2B Settings -- every field here edits a real row in b2b_settings, the
 * same key-value table b2b_setting()/b2b_set_setting() already read from
 * throughout the B2B module (quotation creation, invoice generation,
 * document upload validation, the expiry cron). This page was the
 * missing piece, not a new settings model: nothing here is newly
 * invented, it's the first UI over values the code already consults.
 */
$ADMIN_PAGE_TITLE = 'B2B Settings';
$ADMIN_ACTIVE_NAV = 'b2b-settings';
$ADMIN_BREADCRUMB = ['CRM', 'B2B Partner Management', 'Settings'];
require __DIR__ . '/includes/layout-top.php';

if (!b2b_can_manage_settings()) {
    http_response_code(403);
    echo '<div class="crm-card">You do not have permission to manage B2B settings.</div>';
    require __DIR__ . '/includes/layout-bottom.php';
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    b2b_csrf_require_or_403();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_quotation_invoice') {
        $validityDays = filter_var($_POST['quotation_validity_days'] ?? '15', FILTER_VALIDATE_INT);
        $threshold = filter_var($_POST['quotation_approval_threshold_inr'] ?? '100000', FILTER_VALIDATE_FLOAT);
        $quotePrefix = strtoupper(trim($_POST['quotation_ref_prefix'] ?? 'B2B-QT'));
        $invoicePrefix = strtoupper(trim($_POST['invoice_number_prefix'] ?? 'B2B-INV'));
        $dueDays = filter_var($_POST['invoice_due_days'] ?? '15', FILTER_VALIDATE_INT);

        if ($validityDays === false || $validityDays < 1 || $threshold === false || $threshold < 0 || $quotePrefix === '' || $invoicePrefix === '' || $dueDays === false || $dueDays < 1) {
            $error = 'Please provide valid values for all fields.';
        } else {
            b2b_set_setting($pdo, 'quotation_validity_days', (string) $validityDays);
            b2b_set_setting($pdo, 'quotation_approval_threshold_inr', (string) $threshold);
            b2b_set_setting($pdo, 'quotation_ref_prefix', $quotePrefix);
            b2b_set_setting($pdo, 'invoice_number_prefix', $invoicePrefix);
            b2b_set_setting($pdo, 'invoice_due_days', (string) $dueDays);
            b2b_log_audit($pdo, null, null, admin_name(), admin_role(), 'Updated B2B quotation/invoice settings');
            $message = 'Quotation & invoice settings updated.';
        }
    } elseif ($action === 'save_refs') {
        $appPrefix = strtoupper(trim($_POST['application_ref_prefix'] ?? 'B2B'));
        $enqPrefix = strtoupper(trim($_POST['enquiry_ref_prefix'] ?? 'ENQ-B2B'));
        if ($appPrefix === '' || $enqPrefix === '') {
            $error = 'Please provide both reference prefixes.';
        } else {
            b2b_set_setting($pdo, 'application_ref_prefix', $appPrefix);
            b2b_set_setting($pdo, 'enquiry_ref_prefix', $enqPrefix);
            b2b_log_audit($pdo, null, null, admin_name(), admin_role(), 'Updated B2B reference prefixes');
            $message = 'Reference prefixes updated. Existing reference numbers are never changed retroactively.';
        }
    } elseif ($action === 'save_uploads') {
        $typesRaw = trim($_POST['allowed_file_types'] ?? '');
        $types = array_values(array_filter(array_map('trim', explode(',', strtolower($typesRaw)))));
        $maxSize = filter_var($_POST['max_upload_size_mb'] ?? '10', FILTER_VALIDATE_INT);
        if (!$types || $maxSize === false || $maxSize < 1) {
            $error = 'Please provide at least one file extension and a valid max size.';
        } else {
            b2b_set_setting($pdo, 'allowed_file_types', json_encode($types));
            b2b_set_setting($pdo, 'max_upload_size_mb', (string) $maxSize);
            b2b_log_audit($pdo, null, null, admin_name(), admin_role(), 'Updated B2B document upload settings');
            $message = 'Upload settings updated.';
        }
    } elseif ($action === 'rotate_cron_token') {
        $newToken = bin2hex(random_bytes(20));
        b2b_set_setting($pdo, 'cron_secret_token', $newToken);
        b2b_log_audit($pdo, null, null, admin_name(), admin_role(), 'Rotated B2B cron secret token');
        $message = 'Cron secret token regenerated. Update your cron command with the new token below.';
    }
}

$currentValidityDays = b2b_setting($pdo, 'quotation_validity_days', '15');
$currentThreshold = b2b_setting($pdo, 'quotation_approval_threshold_inr', '100000');
$currentQuotePrefix = b2b_setting($pdo, 'quotation_ref_prefix', 'B2B-QT');
$currentInvoicePrefix = b2b_setting($pdo, 'invoice_number_prefix', 'B2B-INV');
$currentDueDays = b2b_setting($pdo, 'invoice_due_days', '15');
$currentAppPrefix = b2b_setting($pdo, 'application_ref_prefix', 'B2B');
$currentEnqPrefix = b2b_setting($pdo, 'enquiry_ref_prefix', 'ENQ-B2B');
$currentTypes = json_decode(b2b_setting($pdo, 'allowed_file_types', '["pdf","jpg","jpeg","png","doc","docx"]'), true) ?: [];
$currentMaxSize = b2b_setting($pdo, 'max_upload_size_mb', '10');
$cronToken = b2b_setting($pdo, 'cron_secret_token', '');
$cronUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'yourdomain.in') . '/b2b-cron-expiry-check.php';
?>
<div class="crm-page-header">
    <div>
        <h1 class="crm-page-title">B2B Settings</h1>
        <p class="crm-page-subtitle">Quotation, invoice, reference and upload rules — nothing here is hard-coded, all editable by authorised B2B staff.</p>
    </div>
</div>

<?php if ($message): ?><div style="background:var(--c-green-bg);color:var(--c-green);padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:14px;"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div style="background:var(--c-red-bg);color:var(--c-red);padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:14px;"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="crm-two-col">
    <div class="crm-card">
        <h3>Quotations &amp; Invoices</h3>
        <form method="post">
            <?php echo b2b_csrf_field(); ?>
            <input type="hidden" name="action" value="save_quotation_invoice">
            <div class="crm-form-grid">
                <div class="crm-form-field"><label>Quotation Validity (days)</label><input type="number" min="1" name="quotation_validity_days" value="<?php echo htmlspecialchars($currentValidityDays); ?>" required>
                    <small style="color:var(--c-muted);">A quotation left Sent/Viewed past this many days auto-expires (via the daily cron check).</small>
                </div>
                <div class="crm-form-field"><label>Approval Threshold (₹)</label><input type="number" step="0.01" min="0" name="quotation_approval_threshold_inr" value="<?php echo htmlspecialchars($currentThreshold); ?>" required>
                    <small style="color:var(--c-muted);">Quotations above this total stay in Draft for internal approval instead of auto-sending.</small>
                </div>
                <div class="crm-form-field"><label>Quotation Ref Prefix</label><input type="text" name="quotation_ref_prefix" value="<?php echo htmlspecialchars($currentQuotePrefix); ?>" maxlength="16" required></div>
                <div class="crm-form-field"><label>Invoice Number Prefix</label><input type="text" name="invoice_number_prefix" value="<?php echo htmlspecialchars($currentInvoicePrefix); ?>" maxlength="16" required></div>
                <div class="crm-form-field"><label>Invoice Due (days)</label><input type="number" min="1" name="invoice_due_days" value="<?php echo htmlspecialchars($currentDueDays); ?>" required></div>
            </div>
            <button type="submit" class="crm-btn crm-btn-primary" style="margin-top:10px;">Save Settings</button>
        </form>
    </div>

    <div class="crm-card">
        <h3>Reference Number Prefixes</h3>
        <form method="post">
            <?php echo b2b_csrf_field(); ?>
            <input type="hidden" name="action" value="save_refs">
            <div class="crm-form-grid">
                <div class="crm-form-field"><label>Partner Application Ref Prefix</label><input type="text" name="application_ref_prefix" value="<?php echo htmlspecialchars($currentAppPrefix); ?>" maxlength="16" required></div>
                <div class="crm-form-field"><label>Partner Enquiry Ref Prefix</label><input type="text" name="enquiry_ref_prefix" value="<?php echo htmlspecialchars($currentEnqPrefix); ?>" maxlength="16" required></div>
            </div>
            <p class="crm-page-subtitle" style="margin:8px 0 0;font-size:12px;">Existing reference numbers already issued are never changed retroactively.</p>
            <button type="submit" class="crm-btn crm-btn-ghost" style="margin-top:10px;">Save</button>
        </form>
    </div>
</div>

<div class="crm-two-col">
    <div class="crm-card">
        <h3>Document Uploads</h3>
        <form method="post">
            <?php echo b2b_csrf_field(); ?>
            <input type="hidden" name="action" value="save_uploads">
            <div class="crm-form-grid">
                <div class="crm-form-field crm-form-field-full"><label>Allowed File Types</label><input type="text" name="allowed_file_types" value="<?php echo htmlspecialchars(implode(', ', $currentTypes)); ?>" required>
                    <small style="color:var(--c-muted);">Comma-separated extensions, no dots (e.g. pdf, jpg, png).</small>
                </div>
                <div class="crm-form-field"><label>Max Upload Size (MB)</label><input type="number" min="1" name="max_upload_size_mb" value="<?php echo htmlspecialchars($currentMaxSize); ?>" required></div>
            </div>
            <button type="submit" class="crm-btn crm-btn-ghost" style="margin-top:10px;">Save</button>
        </form>
    </div>

    <div class="crm-card">
        <h3>Automation &amp; Cron</h3>
        <p class="crm-page-subtitle" style="margin-top:-4px;">Powers the daily document and quotation expiry check (<code>b2b-cron-expiry-check.php</code>). A real CLI cron needs no token; a shared host's "cron via URL" fallback needs this one so the endpoint isn't left open to the public internet.</p>
        <?php if ($cronToken === ''): ?>
        <div style="background:var(--c-amber-bg);color:var(--c-amber);padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:12px;">No token set yet — the URL-based cron fallback will reject every request until one is generated.</div>
        <?php else: ?>
        <div class="crm-form-field" style="margin-bottom:12px;">
            <label>Current Token</label>
            <input type="text" value="<?php echo htmlspecialchars($cronToken); ?>" readonly onclick="this.select();" style="font-family:monospace;">
        </div>
        <div class="crm-form-field" style="margin-bottom:12px;">
            <label>Cron URL (wget/curl fallback)</label>
            <input type="text" value="<?php echo htmlspecialchars($cronUrl . '?token=' . $cronToken); ?>" readonly onclick="this.select();" style="font-family:monospace;font-size:11.5px;">
        </div>
        <?php endif; ?>
        <form method="post" onsubmit="return confirm('Rotating the token invalidates any cron job already using the old one. You will need to update it with the new URL shown after rotating.');">
            <?php echo b2b_csrf_field(); ?>
            <input type="hidden" name="action" value="rotate_cron_token">
            <button type="submit" class="crm-btn crm-btn-ghost crm-btn-sm"><?php echo $cronToken === '' ? 'Generate Token' : 'Rotate Token'; ?></button>
        </form>
        <p class="crm-page-subtitle" style="margin:12px 0 0;font-size:12px;">Preferred — real CLI cron, once daily, needs no token:<br><code>0 6 * * * /usr/bin/php /home/USERNAME/public_html/b2b-cron-expiry-check.php</code></p>
    </div>
</div>

<?php require __DIR__ . '/includes/layout-bottom.php'; ?>
