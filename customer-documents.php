<?php
/**
 * Documents -- a central view across every enquiry's uploaded documents,
 * instead of having to open each enquiry separately (customer-enquiry-
 * detail.php already has the per-enquiry upload/download, which this
 * reuses rather than duplicating). Real rows only: this queries
 * enquiry_documents joined to the customer's own enquiries, nothing
 * fabricated for an empty account.
 *
 * No storage-quota meter: there's no real storage limit enforced
 * anywhere in this system, so rather than invent one, the one real
 * number available (the actual bytes uploaded so far) is shown plainly
 * instead of a fake "X of Y MB used" bar.
 *
 * The upload form's "application" field is required, not optional --
 * unlike the reference mockup, a document here always belongs to one
 * of the customer's own enquiries (enquiry_documents.enquiry_id is not
 * nullable), so making it look optional would misrepresent what
 * actually happens when the field is left blank.
 */
require_once __DIR__ . '/includes/enquiry-db.php';

$CP_PAGE_TITLE = 'Documents';
$CP_ACTIVE_NAV = 'documents';
$CP_BREADCRUMB = [['label' => 'Documents']];
require_once __DIR__ . '/includes/customer-portal-top.php';

$customerId = (int) $cpCustomer['id'];

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$enquiryFilter = trim((string) ($_GET['enquiry'] ?? ''));
$categoryFilter = trim((string) ($_GET['category'] ?? ''));
$search = trim((string) ($_GET['q'] ?? ''));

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
if ($categoryFilter !== '' && in_array($categoryFilter, CRM_DOC_CATEGORIES, true)) {
    $where[] = 'd.category = ?';
    $params[] = $categoryFilter;
}
if ($search !== '') {
    $where[] = 'd.original_filename LIKE ?';
    $params[] = '%' . $search . '%';
}

$stmt = $pdo->prepare('SELECT d.*, e.enquiry_ref, e.destination_country, e.visa_type
    FROM enquiry_documents d JOIN enquiries e ON e.id = d.enquiry_id
    WHERE ' . implode(' AND ', $where) . ' ORDER BY d.uploaded_at DESC');
$stmt->execute($params);
$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

$enquiriesStmt = $pdo->prepare('SELECT enquiry_ref, destination_country, visa_type FROM enquiries WHERE customer_id = ? ORDER BY created_at DESC');
$enquiriesStmt->execute([$customerId]);
$enquiries = $enquiriesStmt->fetchAll(PDO::FETCH_ASSOC);

// Unfiltered counts for the stat row and category sidebar -- always the
// customer's full real set, independent of whatever filter is applied.
$allStmt = $pdo->prepare('SELECT d.status, d.category, d.file_size FROM enquiry_documents d JOIN enquiries e ON e.id = d.enquiry_id WHERE e.customer_id = ?');
$allStmt->execute([$customerId]);
$allDocs = $allStmt->fetchAll(PDO::FETCH_ASSOC);
$totalCount = count($allDocs);
$countByStatus = array_fill_keys(CRM_DOC_STATUSES, 0);
foreach ($allDocs as $d) { $countByStatus[$d['status']] = ($countByStatus[$d['status']] ?? 0) + 1; }
$totalBytes = array_sum(array_column($allDocs, 'file_size'));
$countByCategory = [];
foreach ($allDocs as $d) { $countByCategory[$d['category']] = ($countByCategory[$d['category']] ?? 0) + 1; }

function cp_doc_status_class(string $status): string
{
    $map = ['Uploaded' => 'cp-status-open', 'Verified' => 'cp-status-approved', 'Rejected' => 'cp-status-refused', 'Pending' => 'cp-status-new'];
    return $map[$status] ?? 'cp-status-open';
}
function cp_doc_status_label(string $status): string
{
    return $status === 'Rejected' ? 'Correction Required' : $status;
}
function cp_human_filesize(int $bytes): string
{
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024) . ' KB';
    return $bytes . ' B';
}
?>
<div class="cp-page-head">
    <div>
        <h1>Documents</h1>
        <p>Upload, store and manage all your documents for your enquiries and visa applications.</p>
    </div>
</div>

<div class="cp-summary-grid">
    <a href="customer-documents.php" class="cp-summary-card"><div class="cp-summary-icon"><i class="fa-solid fa-layer-group"></i></div><div><div class="cp-summary-count"><?php echo $totalCount; ?></div><div class="cp-summary-label">Total Documents</div></div></a>
    <a href="customer-documents.php?status=Uploaded" class="cp-summary-card"><div class="cp-summary-icon"><i class="fa-solid fa-cloud-arrow-up"></i></div><div><div class="cp-summary-count"><?php echo $countByStatus['Uploaded']; ?></div><div class="cp-summary-label">Uploaded</div></div></a>
    <a href="customer-documents.php?status=Pending" class="cp-summary-card"><div class="cp-summary-icon"><i class="fa-solid fa-hourglass-half"></i></div><div><div class="cp-summary-count"><?php echo $countByStatus['Pending']; ?></div><div class="cp-summary-label">Pending</div></div></a>
    <a href="customer-documents.php?status=Verified" class="cp-summary-card"><div class="cp-summary-icon"><i class="fa-solid fa-circle-check"></i></div><div><div class="cp-summary-count"><?php echo $countByStatus['Verified']; ?></div><div class="cp-summary-label">Verified</div></div></a>
    <a href="customer-documents.php?status=Rejected" class="cp-summary-card"><div class="cp-summary-icon"><i class="fa-solid fa-rotate"></i></div><div><div class="cp-summary-count"><?php echo $countByStatus['Rejected']; ?></div><div class="cp-summary-label">Correction Required</div></div></a>
</div>

<div class="cp-split-layout cp-split-layout-docs">
    <div>
        <?php if ($enquiries): ?>
        <div class="cp-card">
            <div class="cp-profile-section-title" style="font-size:14px;">Upload a Document</div>
            <div class="cp-form-banner" id="docUploadAlert" style="display:none;"></div>
            <form id="docUploadForm" method="post" enctype="multipart/form-data">
                <div id="dropZone" class="cp-dropzone">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    <div><strong>Drag &amp; drop a file here or click to upload</strong></div>
                    <div class="cp-form-hint">PDF, JPG, JPEG, PNG &middot; Maximum 5 MB per file</div>
                    <input type="file" name="document" id="docFileInput" accept=".pdf,.jpg,.jpeg,.png" required>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:14px;">
                    <select name="enquiry_ref" class="cp-form-input" style="max-width:280px;" required>
                        <option value="">Select application / enquiry</option>
                        <?php foreach ($enquiries as $e): ?>
                        <option value="<?php echo htmlspecialchars($e['enquiry_ref']); ?>"><?php echo htmlspecialchars($e['enquiry_ref']); ?> &ndash; <?php echo htmlspecialchars($e['destination_country']); ?> (<?php echo htmlspecialchars($e['visa_type']); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <select name="category" class="cp-form-input" style="max-width:220px;">
                        <?php foreach (CRM_DOC_CATEGORIES as $c): ?><option value="<?php echo htmlspecialchars($c); ?>"><?php echo htmlspecialchars($c); ?></option><?php endforeach; ?>
                    </select>
                    <button type="submit" class="cp-btn cp-btn-primary" id="docUploadSubmit"><i class="fa-solid fa-cloud-arrow-up"></i> Upload</button>
                </div>
                <div class="cp-form-hint" id="docFileName" style="margin-top:8px;"></div>
            </form>
        </div>
        <?php endif; ?>

        <div class="cp-card">
            <form method="get" style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
                <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by document name..." class="cp-form-input" style="flex:1;min-width:180px;">
                <select name="enquiry" class="cp-form-input" style="max-width:220px;">
                    <option value="">All Applications</option>
                    <?php foreach ($enquiries as $e): ?>
                    <option value="<?php echo htmlspecialchars($e['enquiry_ref']); ?>" <?php echo $enquiryFilter === $e['enquiry_ref'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($e['enquiry_ref']); ?> &ndash; <?php echo htmlspecialchars($e['destination_country']); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($statusFilter): ?><input type="hidden" name="status" value="<?php echo htmlspecialchars($statusFilter); ?>"><?php endif; ?>
                <?php if ($categoryFilter): ?><input type="hidden" name="category" value="<?php echo htmlspecialchars($categoryFilter); ?>"><?php endif; ?>
                <button type="submit" class="cp-btn cp-btn-secondary"><i class="fa-solid fa-filter"></i> Filter</button>
                <?php if ($statusFilter || $enquiryFilter || $categoryFilter || $search): ?><a href="customer-documents.php" class="cp-btn cp-btn-secondary">Clear</a><?php endif; ?>
            </form>

            <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px;">
                <a href="customer-documents.php" class="cp-status-pill <?php echo $statusFilter === '' ? 'cp-status-progress' : 'cp-status-closed'; ?>" style="text-decoration:none;">All</a>
                <?php foreach (CRM_DOC_STATUSES as $s): ?>
                <a href="customer-documents.php?status=<?php echo urlencode($s); ?>" class="cp-status-pill <?php echo $statusFilter === $s ? cp_doc_status_class($s) : 'cp-status-closed'; ?>" style="text-decoration:none;"><?php echo htmlspecialchars(cp_doc_status_label($s)); ?></a>
                <?php endforeach; ?>
            </div>

            <div class="cp-card-head"><h2>Documents (<?php echo count($documents); ?>)</h2></div>
            <?php if (!$documents): ?>
            <div class="cp-empty"><i class="fa-solid fa-folder-open"></i><?php echo $enquiries ? 'No documents match your filters.' : 'No documents yet. Submit an enquiry first to start uploading.'; ?></div>
            <?php else: ?>
            <div class="cp-table-wrap">
            <table class="cp-table">
                <thead><tr><th>Document</th><th>Application</th><th>Category</th><th>Size</th><th>Uploaded</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($documents as $doc): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($doc['original_filename']); ?></td>
                        <td><a href="customer-enquiry-detail.php?ref=<?php echo urlencode($doc['enquiry_ref']); ?>" class="cp-row-link"><?php echo htmlspecialchars($doc['enquiry_ref']); ?></a> &middot; <?php echo htmlspecialchars($doc['destination_country']); ?></td>
                        <td><?php echo htmlspecialchars($doc['category']); ?></td>
                        <td><?php echo htmlspecialchars(cp_human_filesize((int) $doc['file_size'])); ?></td>
                        <td><?php echo htmlspecialchars(gmdate('d M Y', strtotime($doc['uploaded_at']))); ?></td>
                        <td><span class="cp-status-pill <?php echo cp_doc_status_class($doc['status']); ?>"><?php echo htmlspecialchars(cp_doc_status_label($doc['status'])); ?></span></td>
                        <td><a href="customer-document-download.php?id=<?php echo (int) $doc['id']; ?>" class="cp-row-link">Download</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div>
        <div class="cp-card">
            <div class="cp-profile-section-title" style="font-size:13px;">Storage Used</div>
            <div style="font-size:22px;font-weight:700;color:var(--theme);margin-top:4px;"><?php echo htmlspecialchars(cp_human_filesize($totalBytes)); ?></div>
            <div class="cp-form-hint">across <?php echo $totalCount; ?> document<?php echo $totalCount === 1 ? '' : 's'; ?> &middot; no storage limit currently applies</div>
        </div>

        <div class="cp-card">
            <div class="cp-profile-section-title" style="font-size:13px;">Document Categories</div>
            <div style="display:flex;flex-direction:column;gap:2px;margin-top:8px;">
                <a href="customer-documents.php" class="cp-sidebar-category-link <?php echo $categoryFilter === '' ? 'is-active' : ''; ?>"><span>All Documents</span><span><?php echo $totalCount; ?></span></a>
                <?php foreach (CRM_DOC_CATEGORIES as $cat): ?>
                <?php if (empty($countByCategory[$cat])) continue; ?>
                <a href="customer-documents.php?category=<?php echo urlencode($cat); ?>" class="cp-sidebar-category-link <?php echo $categoryFilter === $cat ? 'is-active' : ''; ?>"><span><?php echo htmlspecialchars($cat); ?></span><span><?php echo $countByCategory[$cat]; ?></span></a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="cp-card">
            <div class="cp-profile-section-title" style="font-size:13px;">Document Guidelines</div>
            <ul style="margin:8px 0 0;padding-left:18px;font-size:12.5px;color:var(--text);line-height:1.8;">
                <li>Accepted formats: PDF, JPG, JPEG, PNG</li>
                <li>Maximum file size: 5 MB per file</li>
                <li>Upload clear and readable documents</li>
                <li>Ensure all details are visible (name, numbers, dates)</li>
                <li>Use official and valid documents only</li>
            </ul>
        </div>
    </div>
</div>

<script>
var docForm = document.getElementById('docUploadForm');
if (docForm) {
    var dropZone = document.getElementById('dropZone');
    var fileInput = document.getElementById('docFileInput');
    var fileNameEl = document.getElementById('docFileName');

    dropZone.addEventListener('click', function () { fileInput.click(); });
    fileInput.addEventListener('change', function () {
        fileNameEl.textContent = fileInput.files.length ? 'Selected: ' + fileInput.files[0].name : '';
    });
    ['dragenter', 'dragover'].forEach(function (evt) {
        dropZone.addEventListener(evt, function (e) { e.preventDefault(); dropZone.classList.add('is-dragover'); });
    });
    ['dragleave', 'drop'].forEach(function (evt) {
        dropZone.addEventListener(evt, function (e) { e.preventDefault(); dropZone.classList.remove('is-dragover'); });
    });
    dropZone.addEventListener('drop', function (e) {
        if (e.dataTransfer.files.length) {
            fileInput.files = e.dataTransfer.files;
            fileNameEl.textContent = 'Selected: ' + e.dataTransfer.files[0].name;
        }
    });

    docForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var alertEl = document.getElementById('docUploadAlert');
        var submitBtn = document.getElementById('docUploadSubmit');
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
