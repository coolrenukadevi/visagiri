<?php
/**
 * Shared customer portal shell: <head>, sidebar, topbar. Mirrors the
 * structure of includes/partner-layout-top.php (the proven B2B partner
 * portal shell) -- same session-gate/nav/soon-pill pattern, branded
 * with .cp-* CSS classes so nothing here collides with the B2B portal's
 * own .pp-* classes even though both share the same underlying design
 * system and CSS custom properties.
 *
 * Pages set $CP_PAGE_TITLE, $CP_ACTIVE_NAV and (optionally) $CP_BREADCRUMB
 * (an array of ['label'=>..,'href'=>..] with href omitted on the last
 * crumb) before including this, then close with customer-portal-bottom.php.
 *
 * Of the 9 modules the brief specifies, only Dashboard/My Enquiries/
 * My Applications exist yet -- the other 6 (Visa Checklists, Documents,
 * Saved Countries, Notifications, My Profile, Support) render as
 * non-clickable "Soon" sidebar items, exactly like B2B's own Documents/
 * Support items already do, rather than linking to a 404 or a page that
 * pretends to have real functionality it doesn't.
 */
require_once __DIR__ . '/customer-db.php';
require_once __DIR__ . '/customer-auth.php';
require_once __DIR__ . '/customer-csrf.php';
require_once __DIR__ . '/customer-notifications-db.php';
require_once __DIR__ . '/site-contact.php';

customer_require_login();

$pdo = customer_notifications_db();
$cpCustomer = customer_find_by_id($pdo, customer_session_id());
if (!$cpCustomer) {
    customer_logout();
    header('Location: customer-login');
    exit;
}

// Claims any guest enquiry (customer_id still NULL) matching this account's
// verified email on every portal visit, not only at login -- otherwise an
// enquiry submitted while the customer was already logged in elsewhere
// stayed invisible in My Enquiries until their next fresh sign-in.
customer_link_existing_enquiries($pdo, (int) $cpCustomer['id'], $cpCustomer['email']);

$cpUnreadCount = customer_notifications_unread_count($pdo, (int) $cpCustomer['id'], $cpCustomer['notifications_last_read_at']);

$CP_ACTIVE_NAV = $CP_ACTIVE_NAV ?? '';
$CP_PAGE_TITLE = $CP_PAGE_TITLE ?? 'Customer Portal';
$CP_BREADCRUMB = $CP_BREADCRUMB ?? [];

$cpNavItems = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'gauge-high', 'href' => 'customer-dashboard.php'],
    ['key' => 'enquiries', 'label' => 'My Enquiries', 'icon' => 'comments', 'href' => 'customer-enquiries.php'],
    ['key' => 'applications', 'label' => 'My Applications', 'icon' => 'passport', 'href' => 'customer-applications.php'],
    ['key' => 'checklists', 'label' => 'Visa Checklists', 'icon' => 'clipboard-check', 'href' => 'customer-checklists.php'],
    ['key' => 'documents', 'label' => 'Documents', 'icon' => 'folder-open', 'href' => 'customer-documents.php'],
    ['key' => 'saved', 'label' => 'Saved Countries', 'icon' => 'bookmark', 'href' => 'customer-saved-countries.php'],
    ['key' => 'notifications', 'label' => 'Notifications', 'icon' => 'bell', 'href' => 'customer-notifications.php'],
    ['key' => 'profile', 'label' => 'My Profile', 'icon' => 'user', 'href' => 'customer-profile.php'],
    ['key' => 'support', 'label' => 'Support', 'icon' => 'headset', 'href' => 'customer-support.php'],
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<meta name="customer-csrf-token" content="<?php echo htmlspecialchars(customer_csrf_token()); ?>">
<title><?php echo htmlspecialchars($CP_PAGE_TITLE); ?> &ndash; VISA AGENCY Customer Portal</title>
<link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
<link rel="icon" href="assets/img/favicon-32x32.png" sizes="32x32" type="image/png">
<link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
<link rel="shortcut icon" href="assets/img/favicon.png">
<link rel="stylesheet" href="assets/css/all.min.css">
<link rel="stylesheet" href="assets/css/custom.css<?php echo function_exists('va_asset_v') ? va_asset_v('assets/css/custom.css') : ''; ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body style="font-family:'Montserrat',Arial,sans-serif;">
<div class="cp-shell">
    <button type="button" class="cp-sidebar-toggle" id="cpSidebarToggle" aria-label="Toggle menu"><i class="fa-solid fa-bars"></i></button>
    <div class="cp-sidebar" id="cpSidebar">
        <div class="cp-brand">
            <img src="<?php echo htmlspecialchars($site_logo_black); ?>" alt="VISA AGENCY">
            <span>Smart Travel. Seamless Visas.</span>
        </div>
        <nav class="cp-nav">
            <?php foreach ($cpNavItems as $item): ?>
                <?php if (!empty($item['soon'])): ?>
                <span class="cp-nav-item is-soon" title="This module is being built next">
                    <i class="fa-solid fa-<?php echo $item['icon']; ?>"></i> <?php echo htmlspecialchars($item['label']); ?>
                    <span class="cp-soon-pill">Soon</span>
                </span>
                <?php else: ?>
                <a href="<?php echo htmlspecialchars($item['href']); ?>" class="cp-nav-item <?php echo $CP_ACTIVE_NAV === $item['key'] ? 'active' : ''; ?>">
                    <i class="fa-solid fa-<?php echo $item['icon']; ?>"></i> <?php echo htmlspecialchars($item['label']); ?>
                </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <div class="cp-sidebar-marquee">
            <img src="assets/img/customer-portal-sidebar-marquee.svg" alt="" width="220" height="150" loading="lazy">
        </div>
        <div class="cp-sidebar-user">
            <div class="cp-user-avatar"><?php echo htmlspecialchars(strtoupper(substr($cpCustomer['full_name'], 0, 1))); ?></div>
            <div class="cp-user-meta">
                <div class="cp-user-name"><?php echo htmlspecialchars($cpCustomer['full_name']); ?></div>
                <div class="cp-user-role">Customer Account</div>
            </div>
            <a href="customer-logout.php" class="cp-user-logout" title="Log out"><i class="fa-solid fa-right-from-bracket"></i></a>
        </div>
    </div>

    <div class="cp-main">
        <div class="cp-topbar">
            <div class="cp-topbar-left">
                <div class="cp-topbar-title"><?php echo htmlspecialchars($CP_PAGE_TITLE); ?></div>
                <?php if ($CP_BREADCRUMB): ?>
                <div class="cp-breadcrumb">
                    <a href="customer-dashboard.php"><i class="fa-solid fa-house"></i></a>
                    &rsaquo; <a href="customer-dashboard.php">Dashboard</a>
                    <?php foreach ($CP_BREADCRUMB as $crumb): ?>
                        &rsaquo; <?php if (!empty($crumb['href'])): ?><a href="<?php echo htmlspecialchars($crumb['href']); ?>"><?php echo htmlspecialchars($crumb['label']); ?></a><?php else: ?><?php echo htmlspecialchars($crumb['label']); ?><?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="cp-topbar-meta">
                <a href="customer-notifications.php" class="cp-icon-btn" title="Notifications" style="position:relative;">
                    <i class="fa-solid fa-bell"></i>
                    <?php if ($cpUnreadCount > 0): ?><span class="cp-badge"><?php echo $cpUnreadCount > 9 ? '9+' : $cpUnreadCount; ?></span><?php endif; ?>
                </a>
                <a href="customer-profile.php" class="cp-topbar-user">
                    <?php if ($cpCustomer['profile_photo']): ?>
                    <img class="cp-user-avatar small" src="customer-avatar.php?v=<?php echo time(); ?>" alt="">
                    <?php else: ?>
                    <div class="cp-user-avatar small"><?php echo htmlspecialchars(strtoupper(substr($cpCustomer['full_name'], 0, 1))); ?></div>
                    <?php endif; ?>
                    <div class="cp-topbar-user-meta">
                        <div class="cp-topbar-user-name"><?php echo htmlspecialchars($cpCustomer['full_name']); ?></div>
                        <div class="cp-topbar-user-role">Customer Account</div>
                    </div>
                    <i class="fa-solid fa-chevron-down cp-topbar-user-chevron"></i>
                </a>
            </div>
        </div>
        <div class="cp-content">