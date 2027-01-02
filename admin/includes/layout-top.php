<?php
/**
 * Shared CRM shell: <head>, sidebar, topbar. Pages set $ADMIN_PAGE_TITLE and
 * $ADMIN_ACTIVE_NAV before including this, then close with layout-bottom.php.
 */
require_once __DIR__ . '/admin-auth.php';
require_once __DIR__ . '/../../includes/forex-db.php';
require_once __DIR__ . '/forex-permissions.php';
require_once __DIR__ . '/../../includes/b2b-db.php';
require_once __DIR__ . '/b2b-permissions.php';
require_once __DIR__ . '/../../includes/b2b-csrf.php';
require_once __DIR__ . '/../../includes/site-contact.php';
admin_require_login();

$pdo = enquiry_db();
forex_db();
b2b_db();
$stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE is_read = 0 AND (user_id IS NULL OR user_id = ?)');
$stmt->execute([admin_user_id()]);
$unreadCount = (int) $stmt->fetchColumn();

$ADMIN_ACTIVE_NAV = $ADMIN_ACTIVE_NAV ?? '';
$ADMIN_PAGE_TITLE = $ADMIN_PAGE_TITLE ?? 'CRM';
$ADMIN_BREADCRUMB = $ADMIN_BREADCRUMB ?? ['CRM'];

$navItems = [
    ['section' => 'CRM', 'icon' => 'briefcase'],
    ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'gauge-high', 'href' => 'index.php', 'standalone' => true],
    ['key' => 'enquiries', 'label' => 'Enquiries', 'icon' => 'inbox', 'href' => 'enquiries.php'],
    ['key' => 'my-enquiries', 'label' => 'My Enquiries', 'icon' => 'user-check', 'href' => 'enquiries.php?mine=1'],
    ['key' => 'followups', 'label' => 'Follow-ups', 'icon' => 'phone-volume', 'href' => 'followups.php'],
    ['key' => 'applications', 'label' => 'Visa Applications', 'icon' => 'passport', 'href' => 'applications.php'],
    ['key' => 'customers', 'label' => 'Customers', 'icon' => 'users', 'href' => 'customers.php'],
    ['key' => 'documents', 'label' => 'Documents', 'icon' => 'folder-open', 'href' => 'documents.php'],
    ['key' => 'name-amendments', 'label' => 'Name Amendments', 'icon' => 'pen-to-square', 'href' => 'name-amendments.php', 'roles' => ['Super Admin', 'Admin', 'Visa Manager', 'Operations Executive', 'Visa Consultant']],
    ['key' => 'payments', 'label' => 'Payments', 'icon' => 'credit-card', 'href' => 'payments.php', 'roles' => ['Super Admin', 'Admin', 'Accounts']],
    ['key' => 'reports', 'label' => 'Reports', 'icon' => 'chart-line', 'href' => 'reports.php', 'roles' => ['Super Admin', 'Admin', 'Sales Manager', 'Visa Manager']],
    ['key' => 'team', 'label' => 'Team Management', 'icon' => 'people-group', 'href' => 'team.php', 'roles' => ['Super Admin']],

    ['section' => 'Visa Management', 'icon' => 'passport'],
    ['key' => 'countries', 'label' => 'Countries', 'icon' => 'earth-americas', 'href' => 'countries.php'],
    ['key' => 'visa-pages', 'label' => 'Content Pages', 'icon' => 'file-lines', 'href' => 'visa-pages.php'],
    ['key' => 'visa-types', 'label' => 'Visa Types', 'icon' => 'stamp', 'href' => 'visa-types.php'],
    ['key' => 'resource-articles', 'label' => 'Resource Articles', 'icon' => 'newspaper', 'href' => 'resource-articles.php'],
    ['key' => 'embassies', 'label' => 'Embassies &amp; Consulates', 'icon' => 'building-columns', 'href' => 'visa-pages.php?view=embassies'],
    ['key' => 'visa-rules', 'label' => 'Visa Rules', 'icon' => 'gavel', 'href' => 'visa-pages.php?view=rules'],
    ['key' => 'visa-updates', 'label' => 'Visa Updates', 'icon' => 'bell', 'href' => 'resource-articles.php?category=visa-update'],

    ['section' => 'Forex Management', 'icon' => 'money-bill-transfer'],
    ['key' => 'forex-dashboard', 'label' => 'Forex Dashboard', 'icon' => 'gauge-high', 'href' => 'forex-dashboard.php'],
    ['key' => 'forex-new', 'label' => 'New Forex Request', 'icon' => 'plus', 'href' => 'forex-request-new.php'],
    ['key' => 'forex-all', 'label' => 'All Requests', 'icon' => 'money-bill-transfer', 'href' => 'forex-requests.php'],
    ['key' => 'forex-pending-docs', 'label' => 'Pending Documents', 'icon' => 'file-circle-exclamation', 'href' => 'forex-documents.php'],
    ['key' => 'forex-quotations', 'label' => 'Quotations', 'icon' => 'file-invoice-dollar', 'href' => 'forex-quotations.php'],
    ['key' => 'forex-approved', 'label' => 'Approved Requests', 'icon' => 'circle-check', 'href' => 'forex-requests.php?status=Approved+for+Processing'],
    ['key' => 'forex-delivered', 'label' => 'Delivered', 'icon' => 'hand-holding-dollar', 'href' => 'forex-requests.php?status=Delivered'],
    ['key' => 'forex-cancelled', 'label' => 'Cancelled', 'icon' => 'ban', 'href' => 'forex-requests.php?status=Cancelled'],
    ['key' => 'forex-audit', 'label' => 'FEMA / Audit Records', 'icon' => 'shield-alt', 'href' => 'forex-audit.php', 'roles' => ['Super Admin', 'Forex Manager', 'Compliance / Audit']],
    ['key' => 'forex-reports', 'label' => 'Reports', 'icon' => 'chart-pie', 'href' => 'forex-reports.php'],
    ['key' => 'forex-country-rules', 'label' => 'Country Rules', 'icon' => 'gavel', 'href' => 'forex-country-rules.php', 'roles' => ['Super Admin', 'Forex Manager', 'Compliance / Audit']],
    ['key' => 'forex-rates', 'label' => 'Rates', 'icon' => 'coins', 'href' => 'forex-rates.php', 'roles' => ['Super Admin', 'Forex Manager']],
    ['key' => 'forex-declaration-templates', 'label' => 'Declaration Templates', 'icon' => 'file-contract', 'href' => 'forex-declaration-templates.php', 'roles' => ['Super Admin', 'Forex Manager']],
    ['key' => 'forex-settings', 'label' => 'Forex Settings', 'icon' => 'sliders', 'href' => 'forex-settings.php', 'roles' => ['Super Admin', 'Forex Manager']],

    ['section' => 'B2B Partner Management', 'icon' => 'handshake'],
    ['key' => 'b2b-overview', 'label' => 'Partner Overview', 'icon' => 'gauge-high', 'href' => 'b2b-overview.php'],
    ['key' => 'b2b-partners', 'label' => 'Partner Applications', 'icon' => 'building', 'href' => 'b2b-partners.php'],
    ['key' => 'b2b-partners-approved', 'label' => 'Approved Partners', 'icon' => 'circle-check', 'href' => 'b2b-partners.php?status=Approved'],
    ['key' => 'b2b-documents', 'label' => 'Document Verification', 'icon' => 'file-check', 'href' => 'b2b-documents.php', 'roles' => ['Super Admin', 'B2B Admin', 'B2B Relationship Manager', 'Operations Executive']],
    ['key' => 'b2b-quotations', 'label' => 'Quotations', 'icon' => 'file-invoice-dollar', 'href' => 'b2b-quotations.php', 'roles' => ['Super Admin', 'B2B Admin', 'B2B Relationship Manager', 'Visa Consultant']],
    ['key' => 'b2b-invoices', 'label' => 'Invoices &amp; Payments', 'icon' => 'file-invoice', 'href' => 'b2b-invoices.php', 'roles' => ['Super Admin', 'B2B Admin', 'Accounts']],
    ['key' => 'b2b-tiers', 'label' => 'Tiers &amp; Pricing', 'icon' => 'layer-group', 'href' => 'b2b-tiers.php', 'roles' => ['Super Admin', 'B2B Admin']],
    ['key' => 'b2b-announcements', 'label' => 'Announcements', 'icon' => 'bullhorn', 'href' => 'b2b-announcements.php', 'roles' => ['Super Admin', 'B2B Admin']],
    ['key' => 'b2b-reports', 'label' => 'Partner Reports', 'icon' => 'chart-column', 'href' => 'b2b-reports.php'],
    ['key' => 'b2b-team-access', 'label' => 'Team &amp; Access', 'icon' => 'user-shield', 'href' => 'b2b-team-access.php', 'roles' => ['Super Admin', 'B2B Admin']],
    ['key' => 'b2b-settings', 'label' => 'B2B Settings', 'icon' => 'sliders', 'href' => 'b2b-settings.php', 'roles' => ['Super Admin', 'B2B Admin']],
    ['key' => 'b2b-audit', 'label' => 'Audit Log', 'icon' => 'shield-alt', 'href' => 'b2b-audit.php', 'roles' => ['Super Admin', 'B2B Admin', 'Compliance / Audit']],
    ['key' => 'b2b-recycle-bin', 'label' => 'Recycle Bin', 'icon' => 'trash-can', 'href' => 'b2b-recycle-bin.php', 'roles' => ['Super Admin', 'B2B Admin']],

    ['section' => 'Marketing', 'icon' => 'bullhorn'],
    ['key' => 'newsletter', 'label' => 'Newsletter Subscribers', 'icon' => 'envelope-open-text', 'href' => 'newsletter.php', 'roles' => ['Super Admin', 'Admin', 'Sales Manager']],
    ['key' => 'enquiry-analytics', 'label' => 'Get Assistance Analytics', 'icon' => 'chart-line', 'href' => 'enquiry-analytics.php', 'roles' => ['Super Admin', 'Admin', 'Sales Manager']],

    ['section' => 'System Administration', 'icon' => 'gear'],
    ['key' => 'activity-logs', 'label' => 'Activity Logs', 'icon' => 'clock-rotate-left', 'href' => 'activity-logs.php', 'roles' => ['Super Admin', 'B2B Admin', 'Forex Manager', 'Compliance / Audit']],
    ['key' => 'settings', 'label' => 'Settings', 'icon' => 'gear', 'href' => 'settings.php'],
];

// Group the flat $navItems list into collapsible sections for the sidebar:
// each 'section' marker starts a new group, items before the first marker
// (or flagged 'standalone') render outside any group, and a role check
// happens here so an empty group (everything in it hidden from this role)
// never renders a header with nothing underneath it.
$navGroups = [];
$standaloneItems = [];
$currentGroup = null;
foreach ($navItems as $item) {
    if (isset($item['section'])) {
        if ($currentGroup !== null) {
            $navGroups[] = $currentGroup;
        }
        $currentGroup = ['label' => $item['section'], 'icon' => $item['icon'], 'items' => []];
        continue;
    }
    if (!empty($item['roles']) && !in_array(admin_role(), $item['roles'], true)) {
        continue;
    }
    if (!empty($item['standalone']) || $currentGroup === null) {
        $standaloneItems[] = $item;
        continue;
    }
    $currentGroup['items'][] = $item;
}
if ($currentGroup !== null) {
    $navGroups[] = $currentGroup;
}
$navGroups = array_values(array_filter($navGroups, fn($g) => !empty($g['items'])));

$activeGroupIndex = null;
foreach ($navGroups as $gi => $group) {
    foreach ($group['items'] as $item) {
        if (!empty($item['key']) && $item['key'] === $ADMIN_ACTIVE_NAV) {
            $activeGroupIndex = $gi;
            break 2;
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<meta name="b2b-csrf-token" content="<?php echo htmlspecialchars(b2b_csrf_token()); ?>">
<title><?php echo htmlspecialchars($ADMIN_PAGE_TITLE); ?> &ndash; Visa Agency CRM</title>
<link rel="icon" href="../assets/img/favicon.svg" type="image/svg+xml">
<link rel="icon" href="../assets/img/favicon-32x32.png" sizes="32x32" type="image/png">
<link rel="icon" href="../assets/img/favicon-16x16.png" sizes="16x16" type="image/png">
<link rel="shortcut icon" href="../assets/img/favicon.png">
<link rel="stylesheet" href="../assets/css/all.min.css">
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<div class="crm-shell">
    <button type="button" class="crm-sidebar-toggle" id="crmSidebarToggle" aria-label="Toggle menu"><i class="fa-solid fa-bars"></i></button>
    <div class="crm-sidebar" id="crmSidebar">
        <div class="crm-brand">
            <img src="../assets/img/logo/visaagency-logo-dark.png" alt="Visa Agency">
        </div>
        <nav class="crm-nav">
            <?php foreach ($standaloneItems as $item): ?>
                <a href="<?php echo $item['href']; ?>" class="crm-nav-item <?php echo $ADMIN_ACTIVE_NAV === $item['key'] ? 'active' : ''; ?>">
                    <i class="fa-solid fa-<?php echo $item['icon']; ?>"></i> <?php echo $item['label']; ?>
                </a>
            <?php endforeach; ?>
            <?php foreach ($navGroups as $gi => $group): ?>
                <?php $isOpen = $gi === $activeGroupIndex; ?>
                <button type="button" class="crm-nav-group-toggle <?php echo $isOpen ? 'is-open' : ''; ?>" data-nav-group="group-<?php echo $gi; ?>">
                    <i class="fa-solid fa-<?php echo $group['icon']; ?>"></i>
                    <span><?php echo htmlspecialchars($group['label']); ?></span>
                    <i class="fa-solid fa-chevron-right crm-nav-group-chevron"></i>
                </button>
                <div class="crm-nav-group <?php echo $isOpen ? 'is-open' : ''; ?>" id="group-<?php echo $gi; ?>">
                    <?php foreach ($group['items'] as $item): ?>
                        <?php if (!empty($item['soon'])): ?>
                        <span class="crm-nav-item is-soon" title="Coming in a later phase">
                            <i class="fa-solid fa-<?php echo $item['icon']; ?>"></i> <?php echo $item['label']; ?>
                            <span class="crm-soon-pill">Soon</span>
                        </span>
                        <?php else: ?>
                        <a href="<?php echo $item['href']; ?>" class="crm-nav-item <?php echo $ADMIN_ACTIVE_NAV === $item['key'] ? 'active' : ''; ?>">
                            <i class="fa-solid fa-<?php echo $item['icon']; ?>"></i> <?php echo $item['label']; ?>
                        </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </nav>
        <div class="crm-sidebar-user">
            <div class="crm-user-avatar"><?php echo strtoupper(substr(admin_name(), 0, 1)); ?></div>
            <div class="crm-user-meta">
                <div class="crm-user-name"><?php echo htmlspecialchars(admin_name()); ?></div>
                <div class="crm-user-role"><?php echo htmlspecialchars(admin_role()); ?></div>
            </div>
            <a href="logout.php" class="crm-user-logout" title="Log out"><i class="fa-solid fa-right-from-bracket"></i></a>
        </div>
    </div>

    <div class="crm-main">
        <div class="crm-topbar">
            <div class="crm-breadcrumb">
                <?php echo implode(' <i class="fa-solid fa-chevron-right"></i> ', array_map('htmlspecialchars', $ADMIN_BREADCRUMB)); ?>
            </div>
            <div class="crm-global-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="crmGlobalSearch" placeholder="Search enquiry, customer, passport no., phone, email...">
                <div class="crm-search-results" id="crmSearchResults" hidden></div>
            </div>
            <div class="crm-topbar-actions">
                <div class="crm-dropdown-wrap">
                    <button type="button" class="crm-icon-btn" id="crmQuickCreateBtn" title="Quick Create"><i class="fa-solid fa-plus"></i></button>
                    <div class="crm-quickcreate-panel" id="crmQuickCreatePanel" hidden>
                        <a href="enquiries.php?new=1" class="crm-quickcreate-row"><i class="fa-solid fa-inbox"></i> New Enquiry</a>
                        <a href="applications.php" class="crm-quickcreate-row"><i class="fa-solid fa-passport"></i> New Application</a>
                        <a href="customers.php" class="crm-quickcreate-row"><i class="fa-solid fa-user-plus"></i> Add Customer</a>
                        <a href="b2b-partners.php" class="crm-quickcreate-row"><i class="fa-solid fa-handshake"></i> Add B2B Partner</a>
                        <a href="b2b-partners.php" class="crm-quickcreate-row"><i class="fa-solid fa-file-invoice-dollar"></i> Create Quotation</a>
                        <a href="documents.php" class="crm-quickcreate-row"><i class="fa-solid fa-upload"></i> Upload Document</a>
                    </div>
                </div>
                <a href="<?php echo htmlspecialchars($site_whatsapp_url); ?>" target="_blank" rel="noopener" class="crm-icon-btn" title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                <a href="followups.php" class="crm-icon-btn" title="Calendar / Follow-ups"><i class="fa-solid fa-calendar-days"></i></a>
                <div class="crm-dropdown-wrap">
                    <button type="button" class="crm-icon-btn" id="crmNotifBtn" title="Notifications">
                        <i class="fa-solid fa-bell"></i>
                        <?php if ($unreadCount > 0): ?><span class="crm-badge"><?php echo min($unreadCount, 99); ?></span><?php endif; ?>
                    </button>
                    <div class="crm-notif-panel" id="crmNotifPanel" hidden></div>
                </div>
                <div class="crm-topbar-user">
                    <div class="crm-user-avatar small"><?php echo strtoupper(substr(admin_name(), 0, 1)); ?></div>
                </div>
            </div>
        </div>
        <div class="crm-content">
