<?php
/**
 * Authenticated customer portal landing page -- the real login redirect
 * target. Reuses includes/customer-portal-top.php / -bottom.php for the
 * shared shell (sidebar/topbar), same as every other portal page.
 *
 * Every number and row here comes straight from this customer's own
 * enquiries (scoped by customer_id, see includes/customer-portal-top.php
 * for the session gate and includes/enquiry-db.php for
 * CRM_ENQUIRY_STAGE_STATUSES / CRM_APPLICATION_STAGE_STATUSES) -- no
 * fabricated counts or sample rows for a fresh account, which genuinely
 * shows zeroes and empty states until the customer has real activity.
 */
require_once __DIR__ . '/includes/enquiry-db.php';
require_once __DIR__ . '/includes/customer-checklists-db.php';
require_once __DIR__ . '/includes/customer-saved-countries-db.php';

$CP_PAGE_TITLE = 'Dashboard';
$CP_ACTIVE_NAV = 'dashboard';
require_once __DIR__ . '/includes/customer-portal-top.php';

$customerId = (int) $cpCustomer['id'];

$enquiryCountStmt = $pdo->prepare('SELECT COUNT(*) FROM enquiries WHERE customer_id = ?');
$enquiryCountStmt->execute([$customerId]);
$enquiryCount = (int) $enquiryCountStmt->fetchColumn();

$appPlaceholders = implode(',', array_fill(0, count(CRM_APPLICATION_STAGE_STATUSES), '?'));
$applicationCountStmt = $pdo->prepare("SELECT COUNT(*) FROM enquiries WHERE customer_id = ? AND status IN ($appPlaceholders)");
$applicationCountStmt->execute(array_merge([$customerId], CRM_APPLICATION_STAGE_STATUSES));
$applicationCount = (int) $applicationCountStmt->fetchColumn();

// These two calls run their own tables' migrations (requiring the file
// above only defines the functions) before anything queries them.
customer_checklist_db();
customer_saved_countries_db();
$checklistCount = count(customer_checklist_list($pdo, $customerId));
$savedCountryCount = count(customer_saved_countries_list($pdo, $customerId));

$recentEnquiriesStmt = $pdo->prepare('SELECT * FROM enquiries WHERE customer_id = ? ORDER BY created_at DESC LIMIT 5');
$recentEnquiriesStmt->execute([$customerId]);
$recentEnquiries = $recentEnquiriesStmt->fetchAll(PDO::FETCH_ASSOC);

$recentApplicationsStmt = $pdo->prepare("SELECT * FROM enquiries WHERE customer_id = ? AND status IN ($appPlaceholders) ORDER BY updated_at DESC, created_at DESC LIMIT 5");
$recentApplicationsStmt->execute(array_merge([$customerId], CRM_APPLICATION_STAGE_STATUSES));
$recentApplications = $recentApplicationsStmt->fetchAll(PDO::FETCH_ASSOC);

// Real activity feed: reuses the existing status_updates table (already
// populated by every admin status change, see admin/enquiry.php) instead
// of building the full customer-facing Notifications subsystem (module 7,
// not in this pass) just to have something to show here.
$activityStmt = $pdo->prepare('SELECT su.*, e.enquiry_ref, e.destination_country FROM status_updates su
    JOIN enquiries e ON e.id = su.enquiry_id
    WHERE e.customer_id = ? ORDER BY su.created_at DESC LIMIT 5');
$activityStmt->execute([$customerId]);
$recentActivity = $activityStmt->fetchAll(PDO::FETCH_ASSOC);

function cp_format_date(string $iso): string
{
    $ts = strtotime($iso);
    return $ts ? gmdate('d M Y', $ts) : $iso;
}
?>
<div class="cp-page-head">
    <div>
        <h1>Welcome Back, <?php echo htmlspecialchars(explode(' ', $cpCustomer['full_name'])[0]); ?>!</h1>
        <p>Manage your visa enquiries, applications, checklists and documents &mdash; all in one place.</p>
    </div>
</div>

<div class="cp-summary-grid">
    <a href="customer-enquiries.php" class="cp-summary-card">
        <div class="cp-summary-icon"><i class="fa-solid fa-comments"></i></div>
        <div><div class="cp-summary-count"><?php echo $enquiryCount; ?></div><div class="cp-summary-label">My Enquiries</div></div>
    </a>
    <a href="customer-applications.php" class="cp-summary-card">
        <div class="cp-summary-icon"><i class="fa-solid fa-passport"></i></div>
        <div><div class="cp-summary-count"><?php echo $applicationCount; ?></div><div class="cp-summary-label">My Applications</div></div>
    </a>
    <a href="customer-checklists.php" class="cp-summary-card">
        <div class="cp-summary-icon"><i class="fa-solid fa-clipboard-check"></i></div>
        <div><div class="cp-summary-count"><?php echo $checklistCount; ?></div><div class="cp-summary-label">Visa Checklists</div></div>
    </a>
    <a href="customer-saved-countries.php" class="cp-summary-card">
        <div class="cp-summary-icon"><i class="fa-solid fa-bookmark"></i></div>
        <div><div class="cp-summary-count"><?php echo $savedCountryCount; ?></div><div class="cp-summary-label">Saved Countries</div></div>
    </a>
</div>

<div class="cp-card">
    <div class="cp-card-head"><h2>Quick Actions</h2></div>
    <div class="cp-quick-actions">
        <a href="contact" class="cp-quick-action"><i class="fa-solid fa-circle-plus"></i><strong>New Enquiry</strong><small>Get visa assistance</small></a>
        <a href="track-application" class="cp-quick-action"><i class="fa-solid fa-magnifying-glass"></i><strong>Track Application</strong><small>Check current status</small></a>
        <a href="customer-documents.php" class="cp-quick-action"><i class="fa-solid fa-cloud-arrow-up"></i><strong>Upload Documents</strong><small>Submit your files</small></a>
        <a href="customer-checklists.php" class="cp-quick-action"><i class="fa-solid fa-clipboard-check"></i><strong>Create Checklist</strong><small>Track your documents</small></a>
    </div>
</div>

<div class="cp-two-col">
<div>
    <div class="cp-card">
        <div class="cp-card-head"><h2>Recent Enquiries</h2><a href="customer-enquiries.php">View All &rarr;</a></div>
        <?php if (!$recentEnquiries): ?>
        <div class="cp-empty"><i class="fa-solid fa-inbox"></i>No enquiries yet. <a href="contact">Start your first enquiry</a>.</div>
        <?php else: ?>
        <div class="cp-table-wrap">
<table class="cp-table">
            <thead><tr><th>Ref. Number</th><th>Service / Destination</th><th>Status</th><th>Date</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($recentEnquiries as $e): ?>
                <tr>
                    <td><?php echo htmlspecialchars($e['enquiry_ref']); ?></td>
                    <td><?php echo htmlspecialchars($e['service_required']); ?> &ndash; <?php echo htmlspecialchars($e['destination_country']); ?></td>
                    <td><span class="cp-status-pill <?php echo crm_status_badge_class($e['status']); ?>"><?php echo htmlspecialchars($e['status']); ?></span></td>
                    <td><?php echo cp_format_date($e['created_at']); ?></td>
                    <td><a href="customer-enquiry-detail.php?ref=<?php echo urlencode($e['enquiry_ref']); ?>" class="cp-row-link">View</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
</div>
        <?php endif; ?>
    </div>

    <div class="cp-card">
        <div class="cp-card-head"><h2>My Applications</h2><a href="customer-applications.php">View All &rarr;</a></div>
        <?php if (!$recentApplications): ?>
        <div class="cp-empty"><i class="fa-solid fa-passport"></i>No active applications yet.</div>
        <?php else: ?>
        <div class="cp-table-wrap">
<table class="cp-table">
            <thead><tr><th>Reference</th><th>Destination &amp; Visa Type</th><th>Status</th><th>Last Updated</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($recentApplications as $a): ?>
                <tr>
                    <td><?php echo htmlspecialchars($a['enquiry_ref']); ?></td>
                    <td><?php echo htmlspecialchars($a['destination_country']); ?> &ndash; <?php echo htmlspecialchars($a['visa_type']); ?></td>
                    <td><span class="cp-status-pill <?php echo crm_status_badge_class($a['status']); ?>"><?php echo htmlspecialchars($a['status']); ?></span></td>
                    <td><?php echo cp_format_date($a['updated_at'] ?: $a['created_at']); ?></td>
                    <td><a href="customer-enquiry-detail.php?ref=<?php echo urlencode($a['enquiry_ref']); ?>" class="cp-row-link">View</a></td>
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
        <div class="cp-card-head"><h2>Latest Activity</h2></div>
        <?php if (!$recentActivity): ?>
        <div class="cp-empty" style="padding:24px 12px;"><i class="fa-solid fa-clock-rotate-left"></i>No activity yet.</div>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:14px;">
            <?php foreach ($recentActivity as $act): ?>
            <div style="display:flex;gap:10px;align-items:flex-start;">
                <i class="fa-solid fa-circle-check" style="color:var(--brand-gold);margin-top:3px;font-size:12px;"></i>
                <div>
                    <div style="font-size:12.5px;font-weight:600;color:var(--header);">
                        <?php echo htmlspecialchars($act['destination_country']); ?> &mdash; status changed to "<?php echo htmlspecialchars($act['new_status']); ?>"
                    </div>
                    <div style="font-size:11px;color:var(--text);"><?php echo htmlspecialchars($act['enquiry_ref']); ?> &middot; <?php echo cp_format_date($act['created_at']); ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="cp-card" style="background:var(--bg);border-color:var(--brand-gold);">
        <div class="cp-card-head"><h2><i class="fa-solid fa-headset"></i> Need Help?</h2></div>
        <p style="font-size:12.5px;color:var(--text);margin:0 0 14px;">Our visa experts are here to guide you with document preparation, application and authority coordination.</p>
        <div style="display:flex;flex-direction:column;gap:10px;">
            <a href="<?php echo htmlspecialchars($site_whatsapp_url); ?>" target="_blank" rel="noopener" class="cp-btn cp-btn-primary" style="justify-content:center;"><i class="fa-brands fa-whatsapp"></i> Chat on WhatsApp</a>
            <a href="visa-appointment" class="cp-btn cp-btn-secondary" style="justify-content:center;"><i class="fa-solid fa-calendar-check"></i> Book a Consultation</a>
        </div>
    </div>
</div>
</div>

<?php require_once __DIR__ . '/includes/customer-portal-bottom.php'; ?>
