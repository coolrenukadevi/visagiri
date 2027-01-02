<?php
/**
 * Notifications -- the customer's real status_updates history across
 * all their enquiries (the same data already shown on the Dashboard's
 * "Latest Activity" panel), as a full feed with read/unread state.
 * Visiting this page marks everything up to now as read, matching
 * common notification-center conventions.
 *
 * Category tabs are Enquiries / Applications / Documents -- every real
 * status_updates row falls into exactly one of these three
 * (crm_notification_category()). There's no "Appointments", "Visa
 * Updates" or "Account Security" category: nothing in this system
 * currently generates an in-app notification of any of those kinds, so
 * adding empty tabs for them would just be decoration.
 */
require_once __DIR__ . '/includes/enquiry-db.php';
require_once __DIR__ . '/includes/customer-notifications-db.php';

$CP_PAGE_TITLE = 'Notifications';
$CP_ACTIVE_NAV = 'notifications';
$CP_BREADCRUMB = [['label' => 'Notifications']];
require_once __DIR__ . '/includes/customer-portal-top.php';

$customerId = (int) $cpCustomer['id'];
$lastReadAt = $cpCustomer['notifications_last_read_at'];

$allNotifications = customer_notifications_list($pdo, $customerId);
foreach ($allNotifications as &$n) {
    $n['category'] = crm_notification_category($n['new_status']);
}
unset($n);

$categoryFilter = trim((string) ($_GET['category'] ?? ''));
$notifications = $categoryFilter === '' ? $allNotifications : array_values(array_filter($allNotifications, fn($n) => $n['category'] === $categoryFilter));

$countByCategory = ['Enquiries' => 0, 'Applications' => 0, 'Documents' => 0];
foreach ($allNotifications as $n) { $countByCategory[$n['category']]++; }

$requestedId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$selected = null;
if ($notifications) {
    foreach ($notifications as $n) {
        if ($requestedId && (int) $n['id'] === $requestedId) { $selected = $n; break; }
    }
    if (!$selected) { $selected = $notifications[0]; }
}

customer_notifications_mark_read($pdo, $customerId);
?>
<div class="cp-page-head">
    <div>
        <h1>Notifications</h1>
        <p>Stay informed about your enquiries, applications and documents.</p>
    </div>
    <button type="button" class="cp-btn cp-btn-secondary" id="markAllReadBtn"><i class="fa-solid fa-check-double"></i> Mark All as Read</button>
</div>

<div class="cp-summary-grid">
    <a href="customer-notifications.php" class="cp-summary-card"><div class="cp-summary-icon"><i class="fa-solid fa-bell"></i></div><div><div class="cp-summary-count"><?php echo count($allNotifications); ?></div><div class="cp-summary-label">All Notifications</div></div></a>
    <a href="customer-notifications.php?category=Enquiries" class="cp-summary-card"><div class="cp-summary-icon"><i class="fa-solid fa-comments"></i></div><div><div class="cp-summary-count"><?php echo $countByCategory['Enquiries']; ?></div><div class="cp-summary-label">Enquiries</div></div></a>
    <a href="customer-notifications.php?category=Applications" class="cp-summary-card"><div class="cp-summary-icon"><i class="fa-solid fa-passport"></i></div><div><div class="cp-summary-count"><?php echo $countByCategory['Applications']; ?></div><div class="cp-summary-label">Applications</div></div></a>
    <a href="customer-notifications.php?category=Documents" class="cp-summary-card"><div class="cp-summary-icon"><i class="fa-solid fa-folder-open"></i></div><div><div class="cp-summary-count"><?php echo $countByCategory['Documents']; ?></div><div class="cp-summary-label">Documents</div></div></a>
</div>

<div class="cp-card" style="padding:14px 20px;">
    <div style="display:flex;flex-wrap:wrap;gap:8px;">
        <a href="customer-notifications.php" class="cp-status-pill <?php echo $categoryFilter === '' ? 'cp-status-progress' : 'cp-status-closed'; ?>" style="text-decoration:none;">All (<?php echo count($allNotifications); ?>)</a>
        <?php foreach (['Enquiries', 'Applications', 'Documents'] as $cat): ?>
        <a href="customer-notifications.php?category=<?php echo urlencode($cat); ?>" class="cp-status-pill <?php echo $categoryFilter === $cat ? 'cp-status-progress' : 'cp-status-closed'; ?>" style="text-decoration:none;"><?php echo htmlspecialchars($cat); ?> (<?php echo $countByCategory[$cat]; ?>)</a>
        <?php endforeach; ?>
    </div>
</div>

<?php if (!$allNotifications): ?>
<div class="cp-card"><div class="cp-empty"><i class="fa-solid fa-bell"></i>No notifications yet. You'll see an update here whenever your enquiry status changes.</div></div>
<?php else: ?>
<div class="cp-split-layout">
    <div class="cp-split-list">
        <?php if (!$notifications): ?>
        <div class="cp-empty" style="padding:20px 12px;"><i class="fa-solid fa-bell-slash"></i>No notifications in this category.</div>
        <?php endif; ?>
        <?php foreach ($notifications as $n): ?>
        <?php $isUnread = $lastReadAt === null || $n['created_at'] > $lastReadAt; ?>
        <a href="customer-notifications.php?id=<?php echo (int) $n['id']; ?><?php echo $categoryFilter ? '&category=' . urlencode($categoryFilter) : ''; ?>" class="cp-split-list-item <?php echo $selected && (int) $selected['id'] === (int) $n['id'] ? 'is-selected' : ''; ?>" style="<?php echo $isUnread ? 'border-left:3px solid var(--brand-gold);' : ''; ?>">
            <div class="cp-split-list-item-head">
                <i class="fa-solid <?php echo $isUnread ? 'fa-circle' : 'fa-circle-check'; ?>" style="color:var(--brand-gold);font-size:<?php echo $isUnread ? '8px' : '12px'; ?>;"></i>
                <div class="cp-split-list-item-title"><?php echo htmlspecialchars($n['destination_country']); ?> &ndash; <?php echo htmlspecialchars($n['visa_type']); ?></div>
            </div>
            <div style="font-size:12px;color:var(--header);">Status changed to <span class="cp-status-pill <?php echo crm_status_badge_class($n['new_status']); ?>" style="font-size:10px;"><?php echo htmlspecialchars($n['new_status']); ?></span></div>
            <div class="cp-split-list-item-meta" style="margin-top:4px;"><?php echo htmlspecialchars(gmdate('d M Y, g:i A', strtotime($n['created_at']))); ?></div>
        </a>
        <?php endforeach; ?>
    </div>

    <div class="cp-split-detail">
        <?php if ($selected): ?>
        <div class="cp-card">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;">
                <div>
                    <div class="cp-profile-section-title" style="font-size:16px;"><?php echo $selected['previous_status'] ? htmlspecialchars($selected['previous_status']) . ' &rarr; ' : ''; ?><?php echo htmlspecialchars($selected['new_status']); ?></div>
                    <div class="cp-form-hint" style="margin-top:3px;"><?php echo htmlspecialchars($selected['destination_country']); ?> &ndash; <?php echo htmlspecialchars($selected['visa_type']); ?></div>
                </div>
                <span class="cp-status-pill <?php echo crm_status_badge_class($selected['new_status']); ?>"><?php echo htmlspecialchars($selected['new_status']); ?></span>
            </div>
            <?php if ($selected['message']): ?>
            <div style="margin-top:16px;padding:14px 16px;background:var(--bg);border-radius:10px;font-size:13px;color:var(--header);"><?php echo htmlspecialchars($selected['message']); ?></div>
            <?php endif; ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;font-size:13px;margin-top:18px;padding-top:16px;border-top:1px solid var(--border);">
                <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Reference</div><strong><?php echo htmlspecialchars($selected['enquiry_ref']); ?></strong></div>
                <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Category</div><strong><?php echo htmlspecialchars($selected['category']); ?></strong></div>
                <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Date</div><strong><?php echo htmlspecialchars(gmdate('d M Y, g:i A', strtotime($selected['created_at']))); ?></strong></div>
            </div>
        </div>
        <div class="cp-card" style="display:flex;flex-wrap:wrap;gap:10px;">
            <a href="customer-enquiry-detail.php?ref=<?php echo urlencode($selected['enquiry_ref']); ?>" class="cp-btn cp-btn-primary"><i class="fa-solid fa-eye"></i> View Details</a>
            <a href="customer-documents.php?enquiry=<?php echo urlencode($selected['enquiry_ref']); ?>" class="cp-btn cp-btn-secondary"><i class="fa-solid fa-cloud-arrow-up"></i> Upload Documents</a>
            <a href="<?php echo htmlspecialchars($site_whatsapp_url); ?>" target="_blank" rel="noopener" class="cp-btn cp-btn-secondary"><i class="fa-brands fa-whatsapp"></i> Chat on WhatsApp</a>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<script>
var markAllBtn = document.getElementById('markAllReadBtn');
if (markAllBtn) {
    markAllBtn.addEventListener('click', function () { window.location.reload(); });
}
</script>

<?php require_once __DIR__ . '/includes/customer-portal-bottom.php'; ?>
