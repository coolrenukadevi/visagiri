<?php
/**
 * My Applications -- the same enquiries table as My Enquiries, filtered to
 * CRM_APPLICATION_STAGE_STATUSES (an "application" is just an enquiry
 * whose status has progressed past the initial enquiry stage; see
 * includes/enquiry-db.php). Rendered as a split list/detail view: a
 * compact list on the left (flag + status), full detail -- stepper,
 * tabs, document upload, timeline -- on the right for whichever one is
 * selected, reusing includes/customer-application-panel.php (the same
 * panel customer-enquiry-detail.php's standalone page is built from).
 *
 * The selected application is only ever looked up inside the array this
 * page already fetched with "customer_id = ?" -- never a second,
 * separately-scoped query keyed off the raw ?ref= -- so a foreign ref
 * just falls back to the first real application rather than ever
 * rendering another customer's data.
 */
require_once __DIR__ . '/includes/enquiry-db.php';

$CP_PAGE_TITLE = 'My Applications';
$CP_ACTIVE_NAV = 'applications';
$CP_BREADCRUMB = [['label' => 'My Applications']];
require_once __DIR__ . '/includes/customer-portal-top.php';
require_once __DIR__ . '/includes/customer-application-panel.php';

$customerId = (int) $cpCustomer['id'];
$statusFilter = trim((string) ($_GET['status'] ?? ''));

$appPlaceholders = implode(',', array_fill(0, count(CRM_APPLICATION_STAGE_STATUSES), '?'));
$where = ["customer_id = ?", "status IN ($appPlaceholders)"];
$params = array_merge([$customerId], CRM_APPLICATION_STAGE_STATUSES);
if ($statusFilter !== '' && in_array($statusFilter, CRM_APPLICATION_STAGE_STATUSES, true)) {
    $where[] = 'status = ?';
    $params[] = $statusFilter;
}

$stmt = $pdo->prepare('SELECT * FROM enquiries WHERE ' . implode(' AND ', $where) . ' ORDER BY updated_at DESC, created_at DESC');
$stmt->execute($params);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Summary counts from the customer's full application set (unaffected by
// the status-chip filter), same convention as My Enquiries' summary strip.
$allAppStmt = $pdo->prepare("SELECT status FROM enquiries WHERE customer_id = ? AND status IN ($appPlaceholders)");
$allAppStmt->execute(array_merge([$customerId], CRM_APPLICATION_STAGE_STATUSES));
$allAppStatuses = $allAppStmt->fetchAll(PDO::FETCH_COLUMN);
$totalApps = count($allAppStatuses);
$activeApps = count(array_filter($allAppStatuses, fn($s) => !in_array($s, CRM_CLOSED_STATUSES, true)));
$approvedApps = count(array_filter($allAppStatuses, fn($s) => $s === 'Visa Approved'));
$needsActionApps = count(array_filter($allAppStatuses, fn($s) => in_array($s, ['Documents Pending', 'Additional Documents Required', 'Payment Pending'], true)));

$requestedRef = trim((string) ($_GET['ref'] ?? ''));
$selected = null;
if ($applications) {
    foreach ($applications as $a) {
        if ($a['enquiry_ref'] === $requestedRef) { $selected = $a; break; }
    }
    if (!$selected) { $selected = $applications[0]; }
}

if ($selected) {
    $docsStmt = $pdo->prepare('SELECT * FROM enquiry_documents WHERE enquiry_id = ? ORDER BY uploaded_at DESC');
    $docsStmt->execute([$selected['id']]);
    $selectedDocuments = $docsStmt->fetchAll(PDO::FETCH_ASSOC);

    $statusStmt = $pdo->prepare('SELECT * FROM status_updates WHERE enquiry_id = ? ORDER BY created_at ASC');
    $statusStmt->execute([$selected['id']]);
    $selectedStatusHistory = $statusStmt->fetchAll(PDO::FETCH_ASSOC);

    $selectedHasChecklist = crm_find_checklist_for_enquiry($pdo, $selected['destination_country'], $selected['visa_type']) !== null;
}
?>
<div class="cp-page-head">
    <div>
        <h1>My Applications</h1>
        <p>Track every visa application currently in progress, from document review to visa-ready.</p>
    </div>
    <a href="contact" class="cp-btn cp-btn-primary"><i class="fa-solid fa-plus"></i> New Enquiry</a>
</div>

<div class="cp-summary-grid">
    <a href="customer-applications.php" class="cp-summary-card"><div class="cp-summary-icon"><i class="fa-solid fa-passport"></i></div><div><div class="cp-summary-count"><?php echo $totalApps; ?></div><div class="cp-summary-label">All</div></div></a>
    <div class="cp-summary-card" style="cursor:default;"><div class="cp-summary-icon"><i class="fa-solid fa-spinner"></i></div><div><div class="cp-summary-count"><?php echo $activeApps; ?></div><div class="cp-summary-label">Active</div></div></div>
    <div class="cp-summary-card" style="cursor:default;"><div class="cp-summary-icon"><i class="fa-solid fa-circle-exclamation"></i></div><div><div class="cp-summary-count"><?php echo $needsActionApps; ?></div><div class="cp-summary-label">Needs Your Action</div></div></div>
    <div class="cp-summary-card" style="cursor:default;"><div class="cp-summary-icon"><i class="fa-solid fa-circle-check"></i></div><div><div class="cp-summary-count"><?php echo $approvedApps; ?></div><div class="cp-summary-label">Approved</div></div></div>
</div>

<div class="cp-card" style="padding:14px 20px;">
    <div style="display:flex;flex-wrap:wrap;gap:8px;">
        <a href="customer-applications.php" class="cp-status-pill <?php echo $statusFilter === '' ? 'cp-status-progress' : 'cp-status-closed'; ?>" style="text-decoration:none;">All</a>
        <?php foreach (CRM_APPLICATION_STAGE_STATUSES as $s): ?>
        <a href="customer-applications.php?status=<?php echo urlencode($s); ?>" class="cp-status-pill <?php echo $statusFilter === $s ? crm_status_badge_class($s) : 'cp-status-closed'; ?>" style="text-decoration:none;"><?php echo htmlspecialchars($s); ?></a>
        <?php endforeach; ?>
    </div>
</div>

<?php if (!$applications): ?>
<div class="cp-card"><div class="cp-empty"><i class="fa-solid fa-passport"></i><?php echo $statusFilter ? 'No applications with this status.' : 'No applications yet. An enquiry becomes an application once document processing begins.'; ?></div></div>
<?php else: ?>
<div class="cp-split-layout">
    <div class="cp-split-list">
        <?php foreach ($applications as $a): $flag = crm_country_flag($pdo, $a['destination_country']); ?>
        <a href="customer-applications.php?ref=<?php echo urlencode($a['enquiry_ref']); ?><?php echo $statusFilter ? '&status=' . urlencode($statusFilter) : ''; ?>" class="cp-split-list-item <?php echo $selected && $selected['enquiry_ref'] === $a['enquiry_ref'] ? 'is-selected' : ''; ?>">
            <div class="cp-split-list-item-head">
                <div class="cp-flag-badge small"><?php echo $flag ? $flag : '<i class="fa-solid fa-earth-americas"></i>'; ?></div>
                <div class="cp-split-list-item-title"><?php echo htmlspecialchars($a['destination_country']); ?> &ndash; <?php echo htmlspecialchars($a['visa_type']); ?></div>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                <span class="cp-status-pill <?php echo crm_status_badge_class($a['status']); ?>" style="font-size:10.5px;padding:4px 10px;"><?php echo htmlspecialchars($a['status']); ?></span>
                <span class="cp-split-list-item-meta"><?php echo htmlspecialchars(gmdate('d M Y', strtotime($a['updated_at'] ?: $a['created_at']))); ?></span>
            </div>
            <div class="cp-split-list-item-meta" style="margin-top:4px;"><?php echo htmlspecialchars($a['enquiry_ref']); ?></div>
        </a>
        <?php endforeach; ?>
    </div>
    <div class="cp-split-detail">
        <?php if ($selected): ?>
        <?php render_customer_application_panel($pdo, $selected, $selectedDocuments, $selectedStatusHistory, $selectedHasChecklist, $site_whatsapp_url, $site_phone_e164); ?>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/customer-portal-bottom.php'; ?>
