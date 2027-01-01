<?php
/**
 * Notifications -- the customer's real status_updates history across
 * all their enquiries (the same data already shown on the Dashboard's
 * "Latest Activity" panel), as a full feed with read/unread state.
 * Visiting this page marks everything up to now as read, matching
 * common notification-center conventions.
 */
require_once __DIR__ . '/includes/enquiry-db.php';
require_once __DIR__ . '/includes/customer-notifications-db.php';

$CP_PAGE_TITLE = 'Notifications';
$CP_ACTIVE_NAV = 'notifications';
$CP_BREADCRUMB = [['label' => 'Notifications']];
require_once __DIR__ . '/includes/customer-portal-top.php';

$customerId = (int) $cpCustomer['id'];
$lastReadAt = $cpCustomer['notifications_last_read_at'];

$notifications = customer_notifications_list($pdo, $customerId);

customer_notifications_mark_read($pdo, $customerId);
?>
<div class="cp-page-head">
    <div>
        <h1>Notifications</h1>
        <p>Every status update on your enquiries and applications, in one feed.</p>
    </div>
</div>

<div class="cp-card">
    <?php if (!$notifications): ?>
    <div class="cp-empty"><i class="fa-solid fa-bell"></i>No notifications yet. You'll see an update here whenever your enquiry status changes.</div>
    <?php else: ?>
    <div style="display:flex;flex-direction:column;gap:2px;">
        <?php foreach ($notifications as $n): ?>
        <?php $isUnread = $lastReadAt === null || $n['created_at'] > $lastReadAt; ?>
        <a href="customer-enquiry-detail.php?ref=<?php echo urlencode($n['enquiry_ref']); ?>" style="display:flex;gap:12px;align-items:flex-start;padding:14px 10px;border-bottom:1px solid var(--border);text-decoration:none;color:inherit;<?php echo $isUnread ? 'background:var(--bg);' : ''; ?>">
            <i class="fa-solid <?php echo $isUnread ? 'fa-circle' : 'fa-circle-check'; ?>" style="color:var(--brand-gold);margin-top:4px;font-size:<?php echo $isUnread ? '8px' : '12px'; ?>;"></i>
            <div style="flex:1;">
                <div style="font-size:13px;font-weight:<?php echo $isUnread ? '700' : '600'; ?>;color:var(--header);">
                    <?php echo htmlspecialchars($n['destination_country']); ?> &ndash; <?php echo htmlspecialchars($n['visa_type']); ?>
                    <span style="font-weight:400;color:var(--text);">status changed to</span>
                    <span class="cp-status-pill <?php echo crm_status_badge_class($n['new_status']); ?>" style="font-size:10.5px;"><?php echo htmlspecialchars($n['new_status']); ?></span>
                </div>
                <?php if ($n['message']): ?><div style="font-size:12px;color:var(--text);margin-top:3px;"><?php echo htmlspecialchars($n['message']); ?></div><?php endif; ?>
                <div style="font-size:11px;color:var(--text);margin-top:3px;"><?php echo htmlspecialchars($n['enquiry_ref']); ?> &middot; <?php echo htmlspecialchars(gmdate('d M Y, g:i A', strtotime($n['created_at']))); ?></div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/customer-portal-bottom.php'; ?>
