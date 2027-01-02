<?php
/**
 * Admin-side, cross-partner view of B2B Partner Portal team users --
 * distinct from the partner's own b2b-team.php (which only shows that
 * partner's own team). This is the directory an internal admin needs to
 * see who has portal access across every partner account, and to
 * deactivate a compromised/departed user without going through the
 * partner's own account.
 */
$ADMIN_PAGE_TITLE = 'Team & Access';
$ADMIN_ACTIVE_NAV = 'b2b-team-access';
$ADMIN_BREADCRUMB = ['CRM', 'B2B Partners', 'Team & Access'];
require __DIR__ . '/includes/layout-top.php';

if (!b2b_can_assign_manager()) {
    http_response_code(403);
    require __DIR__ . '/includes/layout-bottom.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_status') {
    b2b_csrf_require_or_403();
    $userId = (int) ($_POST['user_id'] ?? 0);
    $newStatus = $_POST['new_status'] === 'Active' ? 'Active' : 'Suspended';
    $stmt = $pdo->prepare('SELECT u.*, p.company_name, p.application_ref FROM b2b_partner_users u JOIN b2b_partners p ON p.id = u.partner_id WHERE u.id = ?');
    $stmt->execute([$userId]);
    $target = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($target) {
        $pdo->prepare('UPDATE b2b_partner_users SET status = ? WHERE id = ?')->execute([$newStatus, $userId]);
        $action = $newStatus === 'Active' ? "Team member {$target['name']} reactivated by admin" : "Team member {$target['name']} suspended by admin";
        b2b_log_audit($pdo, 'partner', (int) $target['partner_id'], admin_name(), admin_role(), $action);
    }
    header('Location: b2b-team-access.php');
    exit;
}

[$scopeSql, $scopeParams] = b2b_scope_sql();
$q = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$where = ['1=1'];
$params = $scopeParams;
if ($q !== '') {
    $where[] = '(u.name LIKE :q OR u.email LIKE :q OR u.username LIKE :q OR p.company_name LIKE :q)';
    $params['q'] = '%' . $q . '%';
}
if (in_array($statusFilter, ['Active', 'Suspended'], true)) {
    $where[] = 'u.status = :status';
    $params['status'] = $statusFilter;
}
$whereSql = implode(' AND ', $where) . str_replace('assigned_manager_id', 'p.assigned_manager_id', $scopeSql);

$stmt = $pdo->prepare("SELECT u.*, p.company_name, p.application_ref FROM b2b_partner_users u
    JOIN b2b_partners p ON p.id = u.partner_id
    WHERE $whereSql ORDER BY u.created_at DESC LIMIT 300");
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalUsers = count($users);
$activeUsers = count(array_filter($users, fn($u) => $u['status'] === 'Active'));
$verifiedUsers = count(array_filter($users, fn($u) => $u['email_verified_at']));
?>
<div class="crm-page-header">
    <div>
        <h1 class="crm-page-title">Team & Access</h1>
        <p class="crm-page-subtitle">Every B2B Partner Portal user account, across all partners.</p>
    </div>
</div>

<div class="crm-kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));">
    <div class="crm-kpi"><div class="crm-kpi-value"><?php echo $totalUsers; ?></div><div class="crm-kpi-label">Team Users Shown</div></div>
    <div class="crm-kpi"><div class="crm-kpi-value"><?php echo $activeUsers; ?></div><div class="crm-kpi-label">Active</div></div>
    <div class="crm-kpi"><div class="crm-kpi-value"><?php echo $verifiedUsers; ?></div><div class="crm-kpi-label">Email Verified</div></div>
</div>

<form method="get" class="crm-filter-bar" style="margin-bottom:16px;flex-wrap:wrap;">
    <input type="text" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Search name, email, username, company..." style="border:1px solid var(--c-border);border-radius:8px;padding:8px 12px;min-width:260px;">
    <select name="status" onchange="this.form.submit()" style="border:1px solid var(--c-border);border-radius:8px;padding:8px 12px;">
        <option value="">All Statuses</option>
        <option value="Active" <?php echo $statusFilter === 'Active' ? 'selected' : ''; ?>>Active</option>
        <option value="Suspended" <?php echo $statusFilter === 'Suspended' ? 'selected' : ''; ?>>Suspended</option>
    </select>
    <button type="submit" class="crm-btn crm-btn-ghost crm-btn-sm">Filter</button>
    <?php if ($q || $statusFilter): ?><a href="b2b-team-access.php" class="crm-btn crm-btn-ghost crm-btn-sm">Clear</a><?php endif; ?>
</form>

<div class="crm-card" style="padding:0;">
<div class="crm-table-wrap">
<table class="crm-table">
    <thead><tr><th>User</th><th>Partner</th><th>Role</th><th>Mobile</th><th>Status</th><th>Email Verified</th><th>Last Login</th><th>Action</th></tr></thead>
    <tbody>
    <?php if (!$users): ?>
    <tr><td colspan="8" class="crm-empty">No team users found.</td></tr>
    <?php endif; ?>
    <?php foreach ($users as $u): ?>
    <tr>
        <td class="crm-cell-name"><?php echo htmlspecialchars($u['name']); ?><div class="crm-cell-sub"><?php echo htmlspecialchars($u['email']); ?></div></td>
        <td class="crm-cell-sub"><?php echo htmlspecialchars($u['company_name']); ?></td>
        <td><?php echo htmlspecialchars($u['role']); ?><?php echo $u['is_primary'] ? ' <span class="crm-status-badge b2b-status-approved">Primary</span>' : ''; ?></td>
        <td class="crm-cell-sub"><?php echo htmlspecialchars($u['mobile'] ?: '—'); ?></td>
        <td><span class="crm-status-badge <?php echo $u['status'] === 'Active' ? 'b2b-status-approved' : 'b2b-status-suspended'; ?>"><?php echo htmlspecialchars($u['status']); ?></span></td>
        <td><?php echo $u['email_verified_at'] ? '<i class="fa-solid fa-circle-check" style="color:var(--c-green);"></i>' : '<i class="fa-solid fa-circle-xmark" style="color:var(--c-muted);"></i>'; ?></td>
        <td class="crm-cell-sub"><?php echo $u['last_login_at'] ? htmlspecialchars(gmdate('d M Y, g:i A', strtotime($u['last_login_at']))) : 'Never'; ?></td>
        <td>
            <form method="post" onsubmit="return confirm('<?php echo $u['status'] === 'Active' ? 'Suspend' : 'Reactivate'; ?> this user?');">
                <?php echo b2b_csrf_field(); ?>
                <input type="hidden" name="action" value="toggle_status">
                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                <input type="hidden" name="new_status" value="<?php echo $u['status'] === 'Active' ? 'Suspended' : 'Active'; ?>">
                <button type="submit" class="crm-btn crm-btn-ghost crm-btn-sm"><?php echo $u['status'] === 'Active' ? 'Suspend' : 'Reactivate'; ?></button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
</div>

<?php require __DIR__ . '/includes/layout-bottom.php'; ?>
