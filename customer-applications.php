<?php
/**
 * My Applications -- the same enquiries table as My Enquiries, filtered to
 * CRM_APPLICATION_STAGE_STATUSES (an "application" is just an enquiry
 * whose status has progressed past the initial enquiry stage; see
 * includes/enquiry-db.php). Rendered as cards with a compact progress
 * bar (reusing crm_timeline_stages()) rather than a plain table, to read
 * as an application tracker rather than a duplicate enquiries list.
 */
require_once __DIR__ . '/includes/enquiry-db.php';

$CP_PAGE_TITLE = 'My Applications';
$CP_ACTIVE_NAV = 'applications';
$CP_BREADCRUMB = [['label' => 'My Applications']];
require_once __DIR__ . '/includes/customer-portal-top.php';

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

$stageLabels = crm_timeline_labels();
?>
<div class="cp-page-head">
    <div>
        <h1>My Applications</h1>
        <p>Track every visa application currently in progress, from document review to visa-ready.</p>
    </div>
</div>

<div class="cp-summary-grid">
    <div class="cp-summary-card" style="cursor:default;"><div class="cp-summary-icon"><i class="fa-solid fa-passport"></i></div><div><div class="cp-summary-count"><?php echo $totalApps; ?></div><div class="cp-summary-label">Total Applications</div></div></div>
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
<?php foreach ($applications as $a): ?>
<?php $stages = crm_timeline_stages($a['status']); $doneCount = count(array_filter($stages, fn($s) => $s === 'done')); ?>
<div class="cp-card">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
        <div>
            <h2 style="margin:0 0 4px;font-size:16px;"><?php echo htmlspecialchars($a['destination_country']); ?> &ndash; <?php echo htmlspecialchars($a['visa_type']); ?></h2>
            <div style="font-size:12px;color:var(--text);"><?php echo htmlspecialchars($a['enquiry_ref']); ?> &middot; Last updated <?php echo htmlspecialchars(gmdate('d M Y', strtotime($a['updated_at'] ?: $a['created_at']))); ?></div>
        </div>
        <div style="display:flex;align-items:center;gap:12px;">
            <span class="cp-status-pill <?php echo crm_status_badge_class($a['status']); ?>"><?php echo htmlspecialchars($a['status']); ?></span>
            <a href="customer-enquiry-detail.php?ref=<?php echo urlencode($a['enquiry_ref']); ?>" class="cp-btn cp-btn-secondary">View Details &rarr;</a>
        </div>
    </div>
    <div style="display:flex;align-items:center;gap:6px;">
        <?php foreach ($stageLabels as $i => $label): ?>
        <?php $state = $stages[$i] ?? 'pending'; ?>
        <div title="<?php echo htmlspecialchars($label); ?>" style="flex:1;height:7px;border-radius:4px;background:<?php echo $state === 'done' ? 'var(--brand-gold)' : ($state === 'current' ? 'var(--theme)' : 'var(--border)'); ?>;"></div>
        <?php endforeach; ?>
    </div>
    <div style="font-size:11px;color:var(--text);margin-top:6px;"><?php echo $doneCount; ?> of <?php echo count($stageLabels); ?> stages complete</div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/customer-portal-bottom.php'; ?>
