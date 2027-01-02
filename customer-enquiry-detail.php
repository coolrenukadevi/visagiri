<?php
/**
 * Single-enquiry detail view, reachable from both My Enquiries and My
 * Applications (an "application" is just an enquiry whose status has
 * progressed -- see CRM_APPLICATION_STAGE_STATUSES in enquiry-db.php --
 * so one detail page serves both rather than two near-duplicates).
 *
 * Ownership is enforced in the SQL itself (WHERE customer_id = ?), not
 * just hidden in the UI -- changing ?ref= to another customer's enquiry
 * returns the exact same "not found" response a genuinely missing ref
 * would (see TEST 11 in the brief).
 */
require_once __DIR__ . '/includes/enquiry-db.php';
require_once __DIR__ . '/includes/customer-auth.php';

customer_require_login();

$ref = trim((string) ($_GET['ref'] ?? ''));
$customerId = customer_session_id();

// Ownership checked, and a 404 sent if it fails, BEFORE the shared portal
// shell writes any HTML -- so a bad/foreign ?ref= gets a real 404 status,
// not a 200 with a "not found" message inside it.
$pdo = customer_db();
$stmt = $pdo->prepare('SELECT * FROM enquiries WHERE enquiry_ref = ? AND customer_id = ?');
$stmt->execute([$ref, $customerId]);
$enquiry = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$enquiry) {
    http_response_code(404);
    $CP_PAGE_TITLE = 'Not Found';
    require_once __DIR__ . '/includes/customer-portal-top.php';
    ?>
    <div class="cp-page-head"><div><h1>Not Found</h1><p>This enquiry doesn't exist or isn't linked to your account.</p></div></div>
    <a href="customer-enquiries.php" class="cp-btn cp-btn-secondary">&larr; Back to My Enquiries</a>
    <?php
    require_once __DIR__ . '/includes/customer-portal-bottom.php';
    exit;
}

$CP_PAGE_TITLE = 'Enquiry Details';
require_once __DIR__ . '/includes/customer-portal-top.php';

$isApplication = in_array($enquiry['status'], CRM_APPLICATION_STAGE_STATUSES, true);
$CP_ACTIVE_NAV = $isApplication ? 'applications' : 'enquiries';
$CP_BREADCRUMB = [
    ['label' => $isApplication ? 'My Applications' : 'My Enquiries', 'href' => $isApplication ? 'customer-applications.php' : 'customer-enquiries.php'],
    ['label' => $enquiry['enquiry_ref']],
];

$docsStmt = $pdo->prepare('SELECT * FROM enquiry_documents WHERE enquiry_id = ? ORDER BY uploaded_at DESC');
$docsStmt->execute([$enquiry['id']]);
$documents = $docsStmt->fetchAll(PDO::FETCH_ASSOC);

$statusStmt = $pdo->prepare('SELECT * FROM status_updates WHERE enquiry_id = ? ORDER BY created_at ASC');
$statusStmt->execute([$enquiry['id']]);
$statusHistory = $statusStmt->fetchAll(PDO::FETCH_ASSOC);

$stages = crm_timeline_stages($enquiry['status']);
$stageLabels = crm_timeline_labels();

// "Email My Checklist" is only ever shown when a real, non-empty
// checklist exists for this exact country/visa type -- never a guess or
// a generic fallback (see crm_find_checklist_for_enquiry()).
$hasChecklist = crm_find_checklist_for_enquiry($pdo, $enquiry['destination_country'], $enquiry['visa_type']) !== null;

function cp_doc_status_class(string $status): string
{
    $map = ['Uploaded' => 'cp-status-open', 'Verified' => 'cp-status-approved', 'Rejected' => 'cp-status-refused', 'Pending' => 'cp-status-new'];
    return $map[$status] ?? 'cp-status-open';
}
?>
<div class="cp-page-head">
    <div>
        <h1><?php echo htmlspecialchars($enquiry['destination_country']); ?> &ndash; <?php echo htmlspecialchars($enquiry['visa_type']); ?></h1>
        <p><?php echo htmlspecialchars($enquiry['enquiry_ref']); ?> &middot; Submitted <?php echo htmlspecialchars(gmdate('d M Y', strtotime($enquiry['created_at']))); ?></p>
    </div>
    <span class="cp-status-pill <?php echo crm_status_badge_class($enquiry['status']); ?>" style="font-size:12.5px;padding:7px 16px;"><?php echo htmlspecialchars($enquiry['status']); ?></span>
</div>

<div class="cp-card">
    <div class="cp-card-head"><h2>Application Timeline</h2></div>
    <div style="display:flex;overflow-x:auto;gap:0;padding:6px 0;">
        <?php foreach ($stageLabels as $i => $label): ?>
        <?php $state = $stages[$i] ?? 'pending'; ?>
        <div style="flex:1;min-width:110px;text-align:center;position:relative;">
            <?php if ($i > 0): ?><div style="position:absolute;top:13px;left:-50%;width:100%;height:2px;background:<?php echo ($state === 'done' || $state === 'current') ? 'var(--brand-gold)' : 'var(--border)'; ?>;"></div><?php endif; ?>
            <div style="position:relative;width:26px;height:26px;border-radius:50%;margin:0 auto 8px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;
                background:<?php echo $state === 'done' ? 'var(--brand-gold)' : ($state === 'current' ? 'var(--theme)' : '#fff'); ?>;
                color:<?php echo $state === 'pending' || $state === 'na' ? 'var(--text)' : '#fff'; ?>;
                border:2px solid <?php echo $state === 'pending' || $state === 'na' ? 'var(--border)' : ($state === 'done' ? 'var(--brand-gold)' : 'var(--theme)'); ?>;">
                <?php echo $state === 'done' ? '<i class="fa-solid fa-check"></i>' : ($i + 1); ?>
            </div>
            <div style="font-size:10.5px;color:var(--text);line-height:1.3;"><?php echo htmlspecialchars($label); ?></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="cp-detail-col">
<div>
    <div class="cp-card">
        <div class="cp-card-head"><h2>Enquiry Details</h2></div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:16px;font-size:13px;">
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Tracking Code</div><strong><?php echo htmlspecialchars($enquiry['tracking_code'] ?: '&mdash;'); ?></strong></div>
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Service</div><strong><?php echo htmlspecialchars($enquiry['service_required']); ?></strong></div>
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Destination</div><strong><?php echo htmlspecialchars($enquiry['destination_country']); ?></strong></div>
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Visa Category</div><strong><?php echo htmlspecialchars($enquiry['visa_type']); ?></strong></div>
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Travel Date</div><strong><?php echo htmlspecialchars($enquiry['travel_date'] ?: '&mdash;'); ?></strong></div>
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Travellers</div><strong><?php echo (int) $enquiry['travellers']; ?></strong></div>
            <?php if ($enquiry['visa_consultant']): ?>
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Assigned Consultant</div><strong><?php echo htmlspecialchars($enquiry['visa_consultant']); ?></strong></div>
            <?php endif; ?>
        </div>
        <?php if ($enquiry['message']): ?>
        <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--border);">
            <div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:5px;">Your Message</div>
            <p style="font-size:13px;color:var(--header);margin:0;white-space:pre-wrap;"><?php echo htmlspecialchars($enquiry['message']); ?></p>
        </div>
        <?php endif; ?>
    </div>

    <div class="cp-card">
        <div class="cp-card-head">
            <h2>Documents (<?php echo count($documents); ?>)</h2>
            <?php if ($hasChecklist): ?>
            <button type="button" id="emailChecklistBtn" class="cp-btn cp-btn-secondary" data-ref="<?php echo htmlspecialchars($enquiry['enquiry_ref']); ?>"><i class="fa-solid fa-paper-plane"></i> Email My Checklist</button>
            <?php endif; ?>
        </div>
        <div class="cp-form-banner" id="checklistBanner" style="display:none;"></div>

        <div class="cp-alert cp-alert-success" id="docUploadAlert" style="display:none;margin-bottom:14px;padding:10px 14px;border-radius:8px;background:#E6F4EA;color:#1E7A34;font-size:12.5px;"></div>
        <div class="cp-alert cp-alert-error" id="docUploadError" style="display:none;margin-bottom:14px;padding:10px 14px;border-radius:8px;background:#FDECEA;color:#912018;font-size:12.5px;"></div>

        <form id="docUploadForm" method="post" enctype="multipart/form-data" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:18px;padding:14px;background:var(--bg);border-radius:10px;">
            <input type="hidden" name="enquiry_ref" value="<?php echo htmlspecialchars($enquiry['enquiry_ref']); ?>">
            <select name="category" style="padding:9px 12px;border-radius:8px;border:1px solid var(--border);font-size:12.5px;">
                <?php foreach (CRM_DOC_CATEGORIES as $c): ?><option value="<?php echo htmlspecialchars($c); ?>"><?php echo htmlspecialchars($c); ?></option><?php endforeach; ?>
            </select>
            <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" required style="font-size:12.5px;">
            <button type="submit" class="cp-btn cp-btn-primary"><i class="fa-solid fa-cloud-arrow-up"></i> Upload</button>
        </form>

        <?php if (!$documents): ?>
        <div class="cp-empty"><i class="fa-solid fa-folder-open"></i>No documents uploaded yet.</div>
        <?php else: ?>
        <div class="cp-table-wrap">
<table class="cp-table">
            <thead><tr><th>Document</th><th>Category</th><th>Uploaded</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($documents as $doc): ?>
                <tr>
                    <td><?php echo htmlspecialchars($doc['original_filename']); ?></td>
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
</div>

<div>
    <div class="cp-card">
        <div class="cp-card-head"><h2>Status History</h2></div>
        <?php if (!$statusHistory): ?>
        <div class="cp-empty" style="padding:24px 12px;"><i class="fa-solid fa-clock-rotate-left"></i>No status changes yet.</div>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:14px;">
            <?php foreach (array_reverse($statusHistory) as $su): ?>
            <div style="display:flex;gap:10px;align-items:flex-start;">
                <i class="fa-solid fa-circle-check" style="color:var(--brand-gold);margin-top:3px;font-size:12px;"></i>
                <div>
                    <div style="font-size:12.5px;font-weight:600;color:var(--header);">
                        <?php echo $su['previous_status'] ? htmlspecialchars($su['previous_status']) . ' &rarr; ' : ''; ?><?php echo htmlspecialchars($su['new_status']); ?>
                    </div>
                    <?php if ($su['message']): ?><div style="font-size:12px;color:var(--text);margin-top:2px;"><?php echo htmlspecialchars($su['message']); ?></div><?php endif; ?>
                    <div style="font-size:11px;color:var(--text);margin-top:2px;"><?php echo htmlspecialchars(gmdate('d M Y, g:i A', strtotime($su['created_at']))); ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="cp-card" style="background:var(--bg);border-color:var(--brand-gold);">
        <div class="cp-card-head"><h2>Need to Discuss This?</h2></div>
        <div style="display:flex;flex-direction:column;gap:10px;">
            <a href="<?php echo htmlspecialchars($site_whatsapp_url); ?>" target="_blank" rel="noopener" class="cp-btn cp-btn-primary" style="justify-content:center;"><i class="fa-brands fa-whatsapp"></i> Chat on WhatsApp</a>
            <a href="tel:<?php echo htmlspecialchars($site_phone_e164); ?>" class="cp-btn cp-btn-secondary" style="justify-content:center;"><i class="fa-solid fa-phone"></i> Call Support</a>
        </div>
    </div>
</div>
</div>

<script>
document.getElementById('docUploadForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var form = this;
    var alertOk = document.getElementById('docUploadAlert');
    var alertErr = document.getElementById('docUploadError');
    alertOk.style.display = 'none';
    alertErr.style.display = 'none';
    var submitBtn = form.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    fetch('customer-document-upload-handler.php', { method: 'POST', body: new FormData(form) })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            submitBtn.disabled = false;
            if (data.success) {
                alertOk.textContent = data.message;
                alertOk.style.display = 'block';
                setTimeout(function () { window.location.reload(); }, 900);
            } else {
                alertErr.textContent = data.message;
                alertErr.style.display = 'block';
            }
        })
        .catch(function () {
            submitBtn.disabled = false;
            alertErr.textContent = 'Something went wrong. Please try again.';
            alertErr.style.display = 'block';
        });
});

var checklistBtn = document.getElementById('emailChecklistBtn');
if (checklistBtn) {
    checklistBtn.addEventListener('click', function () {
        var banner = document.getElementById('checklistBanner');
        checklistBtn.disabled = true;
        var fd = new FormData();
        fd.append('enquiry_ref', checklistBtn.dataset.ref);
        var csrfMeta = document.querySelector('meta[name="customer-csrf-token"]');
        if (csrfMeta) { fd.append('customer_csrf', csrfMeta.content); }
        fetch('customer-email-checklist-handler.php', { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                checklistBtn.disabled = false;
                banner.className = 'cp-form-banner is-' + (data.success ? 'success' : 'error');
                banner.textContent = data.message;
                banner.style.display = 'block';
            })
            .catch(function () {
                checklistBtn.disabled = false;
                banner.className = 'cp-form-banner is-error';
                banner.textContent = 'Something went wrong. Please try again.';
                banner.style.display = 'block';
            });
    });
}
</script>

<?php require_once __DIR__ . '/includes/customer-portal-bottom.php'; ?>
