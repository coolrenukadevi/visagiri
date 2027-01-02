<?php
/**
 * Name Amendments: a staff-logged record that an applicant's name on file
 * needs correcting (data-entry typo, or mismatch against the passport
 * found during document verification), with supporting images attached
 * per request as evidence for the change.
 */
$ADMIN_PAGE_TITLE = 'Name Amendments';
$ADMIN_ACTIVE_NAV = 'name-amendments';
$ADMIN_BREADCRUMB = ['CRM', 'Name Amendments'];
require __DIR__ . '/includes/layout-top.php';
require_once __DIR__ . '/includes/admin-charts.php';
require_once __DIR__ . '/../includes/name-amendments-db.php';
name_amendments_db();

$CAN_MANAGE = ['Super Admin', 'Admin', 'Visa Manager', 'Operations Executive', 'Visa Consultant'];
$CAN_DECIDE = ['Super Admin', 'Admin', 'Visa Manager'];
if (!in_array(admin_role(), $CAN_MANAGE, true)) {
    http_response_code(403);
    echo '<div class="crm-card">You do not have permission to view Name Amendments.</div>';
    require __DIR__ . '/includes/layout-bottom.php';
    exit;
}
$canDecide = in_array(admin_role(), $CAN_DECIDE, true);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_request') {
        $enqRef = trim($_POST['enquiry_ref'] ?? '');
        $newName = trim($_POST['new_name'] ?? '');
        $reason = trim($_POST['reason'] ?? '');

        $enqStmt = $pdo->prepare('SELECT id, full_name FROM enquiries WHERE enquiry_ref = ?');
        $enqStmt->execute([$enqRef]);
        $enquiry = $enqStmt->fetch(PDO::FETCH_ASSOC);

        if (!$enquiry) {
            $error = 'No enquiry found with that reference number.';
        } elseif ($newName === '') {
            $error = 'Please enter the corrected name.';
        } elseif (strcasecmp($newName, $enquiry['full_name']) === 0) {
            $error = 'The corrected name is identical to the name already on file.';
        } else {
            $now = gmdate('c');
            $pdo->prepare('INSERT INTO name_amendment_requests (enquiry_id, enquiry_ref, old_name, new_name, reason, status, requested_by, requested_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$enquiry['id'], $enqRef, $enquiry['full_name'], $newName, $reason, 'Pending', admin_name(), $now]);
            crm_log_activity($pdo, (int) $enquiry['id'], admin_name(), 'logged a name amendment request', "\"{$enquiry['full_name']}\" -> \"$newName\"");
            $message = 'Name amendment request logged.';
        }
    } elseif ($action === 'upload_image') {
        $requestId = (int) ($_POST['request_id'] ?? 0);
        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $allowedExt = ['jpg', 'jpeg', 'png'];
            $allowedMime = ['image/jpeg', 'image/png'];
            $name = $_FILES['image']['name'];
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $mime = crm_detect_mime_type($_FILES['image']['tmp_name']);
            if (in_array($ext, $allowedExt, true) && in_array($mime, $allowedMime, true) && $_FILES['image']['size'] <= 5 * 1024 * 1024) {
                $targetDir = __DIR__ . '/../uploads/name-amendments/' . $requestId;
                if (!is_dir($targetDir)) mkdir($targetDir, 0770, true);
                $stored = bin2hex(random_bytes(10)) . '.' . $ext;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $targetDir . '/' . $stored)) {
                    $pdo->prepare('INSERT INTO name_amendment_images (request_id, original_filename, stored_filename, file_size, uploaded_by, uploaded_at)
                        VALUES (?, ?, ?, ?, ?, ?)')->execute([$requestId, $name, $stored, $_FILES['image']['size'], admin_name(), gmdate('c')]);
                    $message = 'Image uploaded.';
                } else {
                    $error = 'Could not save the uploaded image.';
                }
            } else {
                $error = 'Please upload a JPG or PNG image up to 5MB.';
            }
        } else {
            $error = 'Please choose an image to upload.';
        }
    } elseif ($action === 'update_status' && $canDecide) {
        $id = (int) ($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        $notes = trim($_POST['reviewer_notes'] ?? '');
        if (in_array($status, NAME_AMENDMENT_STATUSES, true)) {
            $pdo->prepare('UPDATE name_amendment_requests SET status = ?, reviewed_by = ?, reviewed_at = ?, reviewer_notes = ? WHERE id = ?')
                ->execute([$status, admin_name(), gmdate('c'), $notes, $id]);
            $reqRow = $pdo->prepare('SELECT enquiry_id FROM name_amendment_requests WHERE id = ?');
            $reqRow->execute([$id]);
            if ($enqId = $reqRow->fetchColumn()) {
                crm_log_activity($pdo, (int) $enqId, admin_name(), "marked a name amendment request as $status", $notes);
            }
            $message = "Request marked as $status.";
        }
    }
}

$statusFilter = in_array($_GET['status'] ?? '', NAME_AMENDMENT_STATUSES, true) ? $_GET['status'] : '';

$statusCountRows = $pdo->query('SELECT status, COUNT(*) AS c FROM name_amendment_requests GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$totalRequests = array_sum($statusCountRows);
$statusColors = ['Pending' => '#D4A52C', 'Approved' => '#3355CC', 'Rejected' => '#8E2436', 'Completed' => '#16A34A'];
$donutRows = [];
foreach (NAME_AMENDMENT_STATUSES as $s) {
    if (!empty($statusCountRows[$s])) { $donutRows[] = ['label' => $s, 'c' => $statusCountRows[$s]]; }
}
$donutSegments = crm_donut_segments($donutRows, $totalRequests, array_values($statusColors), 'label');
// crm_donut_segments() cycles colors by array index, so remap by label to stay correct regardless of which statuses are present.
foreach ($donutSegments as &$seg) { $seg['color'] = $statusColors[$seg['label']] ?? '#6B7280'; }
unset($seg);
$conicGradient = crm_conic_gradient($donutSegments);

$trendWeeks = [];
for ($i = 7; $i >= 0; $i--) {
    $weekStart = gmdate('Y-m-d', strtotime("-$i weeks", strtotime('monday this week')));
    $weekEnd = gmdate('Y-m-d', strtotime($weekStart . ' +7 days'));
    $trendWeeks[] = ['start' => $weekStart, 'end' => $weekEnd, 'label' => gmdate('d M', strtotime($weekStart))];
}
$trendSeries = [];
foreach ($trendWeeks as $w) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM name_amendment_requests WHERE requested_at >= ? AND requested_at < ?');
    $stmt->execute([$w['start'], $w['end']]);
    $trendSeries[] = (int) $stmt->fetchColumn();
}
$trendMax = max(1, max($trendSeries));
$trendChartW = 520;
$trendChartH = 120;

$recentEnquiries = $pdo->query("SELECT enquiry_ref, full_name FROM enquiries WHERE archived_at IS NULL ORDER BY created_at DESC LIMIT 300")->fetchAll(PDO::FETCH_ASSOC);

$where = $statusFilter ? 'WHERE nar.status = :status' : '';
$requestsStmt = $pdo->prepare("SELECT nar.*,
        (SELECT COUNT(*) FROM name_amendment_images nai WHERE nai.request_id = nar.id) AS image_count
    FROM name_amendment_requests nar
    $where
    ORDER BY nar.requested_at DESC LIMIT 100");
$requestsStmt->execute($statusFilter ? ['status' => $statusFilter] : []);
$requests = $requestsStmt->fetchAll(PDO::FETCH_ASSOC);

$imagesByRequest = [];
if ($requests) {
    $ids = array_column($requests, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $imgStmt = $pdo->prepare("SELECT * FROM name_amendment_images WHERE request_id IN ($placeholders) ORDER BY uploaded_at ASC");
    $imgStmt->execute($ids);
    foreach ($imgStmt->fetchAll(PDO::FETCH_ASSOC) as $img) {
        $imagesByRequest[(int) $img['request_id']][] = $img;
    }
}
?>
<div class="crm-page-header">
    <div>
        <h1 class="crm-page-title">Name Amendments</h1>
        <p class="crm-page-subtitle">Log and track corrections to an applicant's name on file, with supporting images attached as evidence for each change.</p>
    </div>
    <div class="crm-page-actions">
        <button type="button" class="crm-btn crm-btn-primary" id="naOpenNew"><i class="fa-solid fa-pen-to-square"></i> New Name Amendment</button>
    </div>
</div>

<?php if ($message): ?><div style="background:var(--c-green-bg);color:var(--c-green);padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:14px;"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div style="background:var(--c-red-bg);color:var(--c-red);padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:14px;"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="crm-kpi-grid" style="grid-template-columns:repeat(auto-fit, minmax(140px, 1fr));">
    <a href="name-amendments.php" class="crm-kpi"><div class="crm-kpi-value"><?php echo $totalRequests; ?></div><div class="crm-kpi-label">Total Requests</div></a>
    <a href="name-amendments.php?status=Pending" class="crm-kpi"><div class="crm-kpi-value" style="color:<?php echo $statusColors['Pending']; ?>;"><?php echo $statusCountRows['Pending'] ?? 0; ?></div><div class="crm-kpi-label">Pending</div></a>
    <a href="name-amendments.php?status=Approved" class="crm-kpi"><div class="crm-kpi-value" style="color:<?php echo $statusColors['Approved']; ?>;"><?php echo $statusCountRows['Approved'] ?? 0; ?></div><div class="crm-kpi-label">Approved</div></a>
    <a href="name-amendments.php?status=Rejected" class="crm-kpi"><div class="crm-kpi-value" style="color:<?php echo $statusColors['Rejected']; ?>;"><?php echo $statusCountRows['Rejected'] ?? 0; ?></div><div class="crm-kpi-label">Rejected</div></a>
    <a href="name-amendments.php?status=Completed" class="crm-kpi"><div class="crm-kpi-value" style="color:<?php echo $statusColors['Completed']; ?>;"><?php echo $statusCountRows['Completed'] ?? 0; ?></div><div class="crm-kpi-label">Completed</div></a>
</div>

<div class="crm-two-col">
    <div class="crm-card">
        <h3>Requests by Status</h3>
        <?php if ($totalRequests === 0): ?>
        <div class="crm-empty">No amendment requests yet.</div>
        <?php else: ?>
        <div style="display:flex;align-items:center;gap:24px;">
            <div style="width:130px;height:130px;border-radius:50%;background:<?php echo $conicGradient; ?>;flex-shrink:0;display:flex;align-items:center;justify-content:center;">
                <div style="width:78px;height:78px;border-radius:50%;background:var(--c-white);display:flex;flex-direction:column;align-items:center;justify-content:center;">
                    <div style="font-size:20px;font-weight:800;"><?php echo $totalRequests; ?></div>
                    <div style="font-size:10px;color:var(--c-muted);">Total</div>
                </div>
            </div>
            <div style="flex:1;">
                <?php foreach ($donutSegments as $seg): ?>
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;font-size:12.5px;">
                    <span style="width:10px;height:10px;border-radius:50%;background:<?php echo $seg['color']; ?>;flex-shrink:0;"></span>
                    <span style="flex:1;"><?php echo htmlspecialchars($seg['label']); ?></span>
                    <strong><?php echo $seg['count']; ?></strong>
                    <span style="color:var(--c-muted);width:40px;text-align:right;"><?php echo $seg['pct']; ?>%</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <div class="crm-card">
        <h3>Requests Logged <span style="font-weight:400;font-size:11.5px;color:var(--c-text);">(last 8 weeks)</span></h3>
        <svg viewBox="0 0 <?php echo $trendChartW; ?> <?php echo $trendChartH; ?>" style="width:100%;height:120px;" preserveAspectRatio="none">
            <polyline points="<?php echo crm_sparkline_points($trendSeries, $trendMax, $trendChartW, $trendChartH); ?>" fill="none" stroke="#800020" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"></polyline>
        </svg>
        <div style="display:flex;justify-content:space-between;font-size:10.5px;color:var(--c-muted);margin-top:4px;">
            <span><?php echo htmlspecialchars($trendWeeks[0]['label']); ?></span>
            <span><?php echo htmlspecialchars($trendWeeks[count($trendWeeks) - 1]['label']); ?></span>
        </div>
    </div>
</div>

<div class="crm-filter-bar" style="margin-bottom:16px;">
    <a href="name-amendments.php" class="crm-btn <?php echo $statusFilter === '' ? 'crm-btn-primary' : 'crm-btn-ghost'; ?> crm-btn-sm">All</a>
    <?php foreach (NAME_AMENDMENT_STATUSES as $s): ?>
    <a href="name-amendments.php?status=<?php echo urlencode($s); ?>" class="crm-btn <?php echo $statusFilter === $s ? 'crm-btn-primary' : 'crm-btn-ghost'; ?> crm-btn-sm"><?php echo htmlspecialchars($s); ?></a>
    <?php endforeach; ?>
</div>

<?php if (!$requests): ?>
<div class="crm-card"><div class="crm-empty">No name amendment requests match this filter.</div></div>
<?php else: ?>
<div class="na-card-grid">
    <?php foreach ($requests as $r):
        $images = $imagesByRequest[(int) $r['id']] ?? [];
    ?>
    <div class="na-card">
        <div class="na-card-top">
            <span class="crm-status-badge <?php echo name_amendment_status_class($r['status']); ?>"><?php echo htmlspecialchars($r['status']); ?></span>
            <a href="enquiry.php?ref=<?php echo urlencode($r['enquiry_ref']); ?>" class="na-card-ref"><?php echo htmlspecialchars($r['enquiry_ref']); ?></a>
        </div>
        <div class="na-card-names">
            <span class="na-old-name"><?php echo htmlspecialchars($r['old_name']); ?></span>
            <i class="fa-solid fa-arrow-right-long"></i>
            <span class="na-new-name"><?php echo htmlspecialchars($r['new_name']); ?></span>
        </div>
        <?php if ($r['reason']): ?><p class="na-reason"><?php echo htmlspecialchars($r['reason']); ?></p><?php endif; ?>
        <p class="crm-cell-sub">Requested by <?php echo htmlspecialchars($r['requested_by']); ?> &middot; <?php echo htmlspecialchars(date('j M Y, g:ia', strtotime($r['requested_at']))); ?></p>
        <?php if ($r['reviewed_by']): ?>
        <p class="crm-cell-sub"><?php echo htmlspecialchars($r['status']); ?> by <?php echo htmlspecialchars($r['reviewed_by']); ?> &middot; <?php echo htmlspecialchars(date('j M Y, g:ia', strtotime($r['reviewed_at']))); ?><?php echo $r['reviewer_notes'] ? ': "' . htmlspecialchars($r['reviewer_notes']) . '"' : ''; ?></p>
        <?php endif; ?>

        <?php if ($images): ?>
        <div class="na-image-row">
            <?php foreach ($images as $img): ?>
            <a href="../uploads/name-amendments/<?php echo (int) $r['id']; ?>/<?php echo htmlspecialchars($img['stored_filename']); ?>" target="_blank" class="na-image-thumb" title="<?php echo htmlspecialchars($img['original_filename']); ?>">
                <img src="../uploads/name-amendments/<?php echo (int) $r['id']; ?>/<?php echo htmlspecialchars($img['stored_filename']); ?>" alt="<?php echo htmlspecialchars($img['original_filename']); ?>">
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="na-upload-row">
            <input type="hidden" name="action" value="upload_image">
            <input type="hidden" name="request_id" value="<?php echo (int) $r['id']; ?>">
            <input type="file" name="image" accept="image/jpeg,image/png" required>
            <button type="submit" class="crm-btn crm-btn-ghost crm-btn-sm"><i class="fa-solid fa-upload"></i> Add Image</button>
        </form>

        <?php if ($canDecide && $r['status'] === 'Pending'): ?>
        <div class="na-decide-row">
            <form method="post" style="display:inline;"><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>"><input type="hidden" name="status" value="Approved"><button type="submit" class="crm-btn crm-btn-sm" style="background:var(--c-green-bg);color:var(--c-green);border:none;">Approve</button></form>
            <form method="post" style="display:inline;"><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>"><input type="hidden" name="status" value="Rejected"><button type="submit" class="crm-btn crm-btn-sm" style="background:var(--c-red-bg);color:var(--c-red);border:none;">Reject</button></form>
        </div>
        <?php elseif ($canDecide && $r['status'] === 'Approved'): ?>
        <div class="na-decide-row">
            <form method="post" style="display:inline;"><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>"><input type="hidden" name="status" value="Completed"><button type="submit" class="crm-btn crm-btn-sm" style="background:var(--c-cyan-bg);color:var(--c-cyan);border:none;">Mark Completed</button></form>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="crm-drawer-overlay" id="naNewDrawer">
    <div class="crm-drawer" style="max-width:440px;">
        <div class="crm-drawer-header"><h2>New Name Amendment</h2><button type="button" class="crm-drawer-close" id="naNewClose"><i class="fa-solid fa-xmark"></i></button></div>
        <div class="crm-drawer-body">
            <form method="post">
                <input type="hidden" name="action" value="create_request">
                <div class="crm-form-field" style="margin-bottom:14px;">
                    <label>Enquiry Reference</label>
                    <input type="text" name="enquiry_ref" list="naEnquiryList" placeholder="e.g. ENQ-00123" required>
                    <datalist id="naEnquiryList">
                        <?php foreach ($recentEnquiries as $e): ?>
                        <option value="<?php echo htmlspecialchars($e['enquiry_ref']); ?>"><?php echo htmlspecialchars($e['full_name']); ?></option>
                        <?php endforeach; ?>
                    </datalist>
                    <small style="color:var(--c-muted);">The name currently on file for this enquiry is captured automatically.</small>
                </div>
                <div class="crm-form-field" style="margin-bottom:14px;">
                    <label>Corrected Name</label>
                    <input type="text" name="new_name" required>
                </div>
                <div class="crm-form-field" style="margin-bottom:14px;">
                    <label>Reason</label>
                    <textarea name="reason" rows="3" placeholder="e.g. Passport spelling differs from the enquiry record"></textarea>
                </div>
                <button type="submit" class="crm-btn crm-btn-primary">Log Request</button>
            </form>
        </div>
    </div>
</div>
<script>
document.getElementById('naOpenNew').addEventListener('click', function () {
    var d = document.getElementById('naNewDrawer');
    d.hidden = false;
    requestAnimationFrame(function () { d.classList.add('is-open', 'is-visible'); });
});
document.getElementById('naNewClose').addEventListener('click', function () {
    var d = document.getElementById('naNewDrawer');
    d.classList.remove('is-visible');
    setTimeout(function () { d.classList.remove('is-open'); d.hidden = true; }, 250);
});
</script>

<?php require __DIR__ . '/includes/layout-bottom.php'; ?>
