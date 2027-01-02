<?php
/**
 * My Enquiries -- every enquiry linked to the logged-in customer
 * (see includes/enquiry-db.php's customer_id column), with search and
 * the filters the brief asks for. Every query here is scoped to
 * customer_id = $customerId; there is no path in this file that can
 * return another customer's row (see TEST 11 in the brief).
 *
 * Same split list/detail layout as My Applications, reusing
 * includes/customer-application-panel.php -- an "enquiry" and an
 * "application" are the same underlying row, just at different status
 * stages, so they share one detail panel rather than two near-duplicates.
 */
require_once __DIR__ . '/includes/enquiry-db.php';

$CP_PAGE_TITLE = 'My Enquiries';
$CP_ACTIVE_NAV = 'enquiries';
$CP_BREADCRUMB = [['label' => 'My Enquiries']];
require_once __DIR__ . '/includes/customer-portal-top.php';
require_once __DIR__ . '/includes/customer-application-panel.php';

$customerId = (int) $cpCustomer['id'];

$search = trim((string) ($_GET['q'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$destFilter = trim((string) ($_GET['destination'] ?? ''));

$where = ['customer_id = ?'];
$params = [$customerId];
if ($search !== '') {
    $where[] = '(enquiry_ref LIKE ? OR tracking_code LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($statusFilter !== '' && in_array($statusFilter, CRM_STATUSES, true)) {
    $where[] = 'status = ?';
    $params[] = $statusFilter;
}
if ($destFilter !== '') {
    $where[] = 'destination_country = ?';
    $params[] = $destFilter;
}

$sql = 'SELECT * FROM enquiries WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$enquiries = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Summary counts are computed from the customer's FULL set (unaffected
// by the filters above), matching the brief's "Total/Open/In Progress/
// Responded/Closed" summary strip.
$allStmt = $pdo->prepare('SELECT status FROM enquiries WHERE customer_id = ?');
$allStmt->execute([$customerId]);
$allStatuses = $allStmt->fetchAll(PDO::FETCH_COLUMN);
$totalCount = count($allStatuses);
$openCount = count(array_filter($allStatuses, fn($s) => $s === 'New Enquiry'));
$respondedCount = count(array_filter($allStatuses, fn($s) => $s === 'Contacted'));
$closedCount = count(array_filter($allStatuses, fn($s) => in_array($s, CRM_CLOSED_STATUSES, true)));
$inProgressCount = count(array_filter($allStatuses, fn($s) => in_array($s, CRM_APPLICATION_STAGE_STATUSES, true) && !in_array($s, CRM_CLOSED_STATUSES, true)));

$destinationsStmt = $pdo->prepare('SELECT DISTINCT destination_country FROM enquiries WHERE customer_id = ? ORDER BY destination_country');
$destinationsStmt->execute([$customerId]);
$destinations = $destinationsStmt->fetchAll(PDO::FETCH_COLUMN);

$filterQuery = http_build_query(array_filter(['q' => $search, 'status' => $statusFilter, 'destination' => $destFilter]));

$requestedRef = trim((string) ($_GET['ref'] ?? ''));
$selected = null;
if ($enquiries) {
    foreach ($enquiries as $e) {
        if ($e['enquiry_ref'] === $requestedRef) { $selected = $e; break; }
    }
    if (!$selected) { $selected = $enquiries[0]; }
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
        <h1>My Enquiries</h1>
        <p>View, track and manage all your enquiries submitted to VISA AGENCY.</p>
    </div>
    <a href="contact" class="cp-btn cp-btn-primary"><i class="fa-solid fa-plus"></i> New Enquiry</a>
</div>

<div class="cp-summary-grid">
    <div class="cp-summary-card" style="cursor:default;"><div class="cp-summary-icon"><i class="fa-solid fa-layer-group"></i></div><div><div class="cp-summary-count"><?php echo $totalCount; ?></div><div class="cp-summary-label">Total Enquiries</div></div></div>
    <div class="cp-summary-card" style="cursor:default;"><div class="cp-summary-icon"><i class="fa-solid fa-hourglass-half"></i></div><div><div class="cp-summary-count"><?php echo $openCount; ?></div><div class="cp-summary-label">Open</div></div></div>
    <div class="cp-summary-card" style="cursor:default;"><div class="cp-summary-icon"><i class="fa-solid fa-spinner"></i></div><div><div class="cp-summary-count"><?php echo $inProgressCount; ?></div><div class="cp-summary-label">In Progress</div></div></div>
    <div class="cp-summary-card" style="cursor:default;"><div class="cp-summary-icon"><i class="fa-solid fa-check"></i></div><div><div class="cp-summary-count"><?php echo $respondedCount; ?></div><div class="cp-summary-label">Contacted</div></div></div>
    <div class="cp-summary-card" style="cursor:default;"><div class="cp-summary-icon"><i class="fa-solid fa-flag"></i></div><div><div class="cp-summary-count"><?php echo $closedCount; ?></div><div class="cp-summary-label">Closed</div></div></div>
</div>

<div class="cp-card">
    <form method="get" style="display:flex;flex-wrap:wrap;gap:10px;">
        <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by Reference No. or Tracking Code..." style="flex:1;min-width:220px;padding:10px 14px;border-radius:8px;border:1px solid var(--border);font-size:13px;">
        <select name="destination" style="padding:10px 14px;border-radius:8px;border:1px solid var(--border);font-size:13px;">
            <option value="">All Destinations</option>
            <?php foreach ($destinations as $d): ?><option value="<?php echo htmlspecialchars($d); ?>" <?php echo $destFilter === $d ? 'selected' : ''; ?>><?php echo htmlspecialchars($d); ?></option><?php endforeach; ?>
        </select>
        <select name="status" style="padding:10px 14px;border-radius:8px;border:1px solid var(--border);font-size:13px;">
            <option value="">All Status</option>
            <?php foreach (CRM_STATUSES as $s): ?><option value="<?php echo htmlspecialchars($s); ?>" <?php echo $statusFilter === $s ? 'selected' : ''; ?>><?php echo htmlspecialchars($s); ?></option><?php endforeach; ?>
        </select>
        <button type="submit" class="cp-btn cp-btn-secondary"><i class="fa-solid fa-filter"></i> Filter</button>
        <?php if ($search || $statusFilter || $destFilter): ?><a href="customer-enquiries.php" class="cp-btn cp-btn-secondary">Clear</a><?php endif; ?>
    </form>
</div>

<?php if (!$enquiries): ?>
<div class="cp-card"><div class="cp-empty"><i class="fa-solid fa-inbox"></i><?php echo ($search || $statusFilter || $destFilter) ? 'No enquiries match your filters.' : 'No enquiries yet.'; ?></div></div>
<?php else: ?>
<div class="cp-split-layout">
    <div class="cp-split-list">
        <?php foreach ($enquiries as $e): $flag = crm_country_flag($pdo, $e['destination_country']); ?>
        <a href="customer-enquiries.php?<?php echo $filterQuery ? $filterQuery . '&' : ''; ?>ref=<?php echo urlencode($e['enquiry_ref']); ?>" class="cp-split-list-item <?php echo $selected && $selected['enquiry_ref'] === $e['enquiry_ref'] ? 'is-selected' : ''; ?>">
            <div class="cp-split-list-item-head">
                <div class="cp-flag-badge small"><?php echo $flag ? $flag : '<i class="fa-solid fa-earth-americas"></i>'; ?></div>
                <div class="cp-split-list-item-title"><?php echo htmlspecialchars($e['destination_country']); ?> &ndash; <?php echo htmlspecialchars($e['visa_type']); ?></div>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                <span class="cp-status-pill <?php echo crm_status_badge_class($e['status']); ?>" style="font-size:10.5px;padding:4px 10px;"><?php echo htmlspecialchars($e['status']); ?></span>
                <span class="cp-split-list-item-meta"><?php echo htmlspecialchars(gmdate('d M Y', strtotime($e['created_at']))); ?></span>
            </div>
            <div class="cp-split-list-item-meta" style="margin-top:4px;"><?php echo htmlspecialchars($e['enquiry_ref']); ?></div>
        </a>
        <?php endforeach; ?>
    </div>
    <div class="cp-split-detail">
        <?php if ($selected): ?>
        <?php render_customer_application_panel($pdo, $selected, $selectedDocuments, $selectedStatusHistory, $selectedHasChecklist, $site_whatsapp_url, $site_phone_e164, 'enquiry'); ?>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/customer-portal-bottom.php'; ?>
