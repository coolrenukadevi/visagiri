<?php
/**
 * Documents -- a central view across every enquiry's uploaded documents,
 * instead of having to open each enquiry separately (customer-enquiry-
 * detail.php already has the per-enquiry upload/download, which this
 * reuses rather than duplicating). Real rows only: this queries
 * enquiry_documents joined to the customer's own enquiries, nothing
 * fabricated for an empty account.
 */
require_once __DIR__ . '/includes/enquiry-db.php';

$CP_PAGE_TITLE = 'Documents';
$CP_ACTIVE_NAV = 'documents';
$CP_BREADCRUMB = [['label' => 'Documents']];
require_once __DIR__ . '/includes/customer-portal-top.php';

$customerId = (int) $cpCustomer['id'];

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$enquiryFilter = trim((string) ($_GET['enquiry'] ?? ''));

$where = ['e.customer_id = ?'];
$params = [$customerId];
if ($statusFilter !== '' && in_array($statusFilter, CRM_DOC_STATUSES, true)) {
    $where[] = 'd.status = ?';
    $params[] = $statusFilter;
}
if ($enquiryFilter !== '') {
    $where[] = 'e.enquiry_ref = ?';
    $params[] = $enquiryFilter;
}

$stmt = $pdo->prepare('SELECT d.*, e.enquiry_ref, e.destination_country, e.visa_type
    FROM enquiry_documents d JOIN enquiries e ON e.id = d.enquiry_id
    WHERE ' . implode(' AND ', $where) . ' ORDER BY d.uploaded_at DESC');
$stmt->execute($params);
$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

$enquiriesStmt = $pdo->prepare('SELECT enquiry_ref, destination_country, visa_type FROM enquiries WHERE customer_id = ? ORDER BY created_at DESC');
$enquiriesStmt->execute([$customerId]);
$enquiries = $enquiriesStmt->fetchAll(PDO::FETCH_ASSOC);

function cp_doc_status_class(string $status): string
{
    $map = ['Uploaded' => 'cp-status-open', 'Verified' => 'cp-status-approved', 'Rejected' => 'cp-status-refused', 'Pending' => 'cp-status-new'];
    return $map[$status] ?? 'cp-status-open';
}
?>
<div class="cp-page-head">
    <div>
        <h1>Documents</h1>
        <p>Every document you've uploaded, across all your enquiries, in one place.</p>
    </div>
</div>

<?php if ($enquiries): ?>
<div class="cp-card">
    <div class="cp-profile-section-title" style="font-size:14px;">Upload a Document</div>
    <div class="cp-form-banner" id="docUploadAlert" style="display:none;"></div>
    <form id="docUploadForm" method="post" enctype="multipart/form-data" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <select name="enquiry_ref" class="cp-form-input" style="max-width:280px;" required>
            <option value="">Select enquiry</option>
            <?php foreach ($enquiries as $e): ?>
            <option value="<?php echo htmlspecialchars($e['enquiry_ref']); ?>"><?php echo htmlspecialchars($e['enquiry_ref']); ?> &ndash; <?php echo htmlspecialchars($e['destination_country']); ?> (<?php echo htmlspecialchars($e['visa_type']); ?>)</option>
            <?php endforeach; ?>
        </select>
        <select name="category" class="cp-form-input" style="max-width:220px;">
            <?php foreach (CRM_DOC_CATEGORIES as $c): ?><option value="<?php echo htmlspecialchars($c); ?>"><?php echo htmlspecialchars($c); ?></option><?php endforeach; ?>
        </select>
        <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" required style="font-size:12.5px;">
        <button type="submit" class="cp-btn cp-btn-primary"><i class="fa-solid fa-cloud-arrow-up"></i> Upload</button>
    </form>
</div>
<?php endif; ?>

<div class="cp-card">
    <form method="get" style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px;">
        <select name="enquiry" class="cp-form-input" style="max-width:260px;">
            <option value="">All Enquiries</option>
            <?php foreach ($enquiries as $e): ?>
            <option value="<?php echo htmlspecialchars($e['enquiry_ref']); ?>" <?php echo $enquiryFilter === $e['enquiry_ref'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($e['enquiry_ref']); ?> &ndash; <?php echo htmlspecialchars($e['destination_country']); ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="cp-form-input" style="max-width:200px;">
            <option value="">All Status</option>
            <?php foreach (CRM_DOC_STATUSES as $s): ?><option value="<?php echo htmlspecialchars($s); ?>" <?php echo $statusFilter === $s ? 'selected' : ''; ?>><?php echo htmlspecialchars($s); ?></option><?php endforeach; ?>
        </select>
        <button type="submit" class="cp-btn cp-btn-secondary"><i class="fa-solid fa-filter"></i> Filter</button>
        <?php if ($statusFilter || $enquiryFilter): ?><a href="customer-documents.php" class="cp-btn cp-btn-secondary">Clear</a><?php endif; ?>
    </form>

    <div class="cp-card-head"><h2>Documents (<?php echo count($documents); ?>)</h2></div>
    <?php if (!$documents): ?>
    <div class="cp-empty"><i class="fa-solid fa-folder-open"></i><?php echo $enquiries ? 'No documents match your filters.' : 'No documents yet. Submit an enquiry first to start uploading.'; ?></div>
    <?php else: ?>
    <div class="cp-table-wrap">
    <table class="cp-table">
        <thead><tr><th>Document</th><th>Enquiry</th><th>Category</th><th>Uploaded</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($documents as $doc): ?>
            <tr>
                <td><?php echo htmlspecialchars($doc['original_filename']); ?></td>
                <td><a href="customer-enquiry-detail.php?ref=<?php echo urlencode($doc['enquiry_ref']); ?>" class="cp-row-link"><?php echo htmlspecialchars($doc['enquiry_ref']); ?></a> &middot; <?php echo htmlspecialchars($doc['destination_country']); ?></td>
                <td><?php echo htmlspecialchars($doc['category']); ?></td>
                <td><?php echo htmlspecialchars(gmdate('d M Y', strtotime($doc['uploaded_at']))); ?></td>
                <td><span class="cp-status-pill <?php echo cp_doc_status_class($doc['status']); ?>"><?php echo htmlspecialchars($doc['status']); ?></span></td>
                <td><a href="customer-document-download.php?id=<?php echo (int) $doc['id']; ?>" class="cp-row-link">Download</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<script>
var docForm = document.getElementById('docUploadForm');
if (docForm) {
    docForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var alertEl = document.getElementById('docUploadAlert');
        var submitBtn = docForm.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        fetch('customer-document-upload-handler.php', { method: 'POST', body: new FormData(docForm) })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                submitBtn.disabled = false;
                alertEl.className = 'cp-form-banner is-' + (data.success ? 'success' : 'error');
                alertEl.textContent = data.message;
                alertEl.style.display = 'block';
                if (data.success) { setTimeout(function () { window.location.reload(); }, 900); }
            })
            .catch(function () {
                submitBtn.disabled = false;
                alertEl.className = 'cp-form-banner is-error';
                alertEl.textContent = 'Something went wrong. Please try again.';
                alertEl.style.display = 'block';
            });
    });
}
</script>

<?php require_once __DIR__ . '/includes/customer-portal-bottom.php'; ?>
