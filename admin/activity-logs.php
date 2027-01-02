<?php
/**
 * System-wide Activity Logs -- a real union over the two audit trails
 * this codebase already keeps (b2b_audit_logs, forex_audit_logs), not a
 * new logging system. The core CRM (enquiries) has no dedicated
 * audit/history table of its own, so its actions aren't represented here
 * yet -- this page surfaces what's genuinely tracked today rather than
 * fabricating entries for what isn't.
 */
$ADMIN_PAGE_TITLE = 'Activity Logs';
$ADMIN_ACTIVE_NAV = 'activity-logs';
$ADMIN_BREADCRUMB = ['CRM', 'System Administration', 'Activity Logs'];
require __DIR__ . '/includes/layout-top.php';

if (!b2b_can_export_audit() && !forex_can_export_audit()) {
    http_response_code(403);
    exit('You do not have permission to view activity logs.');
}

$moduleFilter = trim($_GET['module'] ?? '');
$q = trim($_GET['q'] ?? '');

$rows = [];
if ($moduleFilter === '' || $moduleFilter === 'b2b') {
    $b2bStmt = $pdo->prepare("SELECT 'B2B' AS module, entity_type AS context, user_name, role, action, previous_value, new_value, created_at
        FROM b2b_audit_logs
        " . ($q !== '' ? 'WHERE action LIKE :q OR user_name LIKE :q' : '') . "
        ORDER BY created_at DESC LIMIT 200");
    $b2bStmt->execute($q !== '' ? ['q' => '%' . $q . '%'] : []);
    $rows = array_merge($rows, $b2bStmt->fetchAll(PDO::FETCH_ASSOC));
}
if ($moduleFilter === '' || $moduleFilter === 'forex') {
    $forexStmt = $pdo->prepare("SELECT 'Forex' AS module, 'forex_request' AS context, user_name, role, action, previous_value, new_value, created_at
        FROM forex_audit_logs
        " . ($q !== '' ? 'WHERE action LIKE :q OR user_name LIKE :q' : '') . "
        ORDER BY created_at DESC LIMIT 200");
    $forexStmt->execute($q !== '' ? ['q' => '%' . $q . '%'] : []);
    $rows = array_merge($rows, $forexStmt->fetchAll(PDO::FETCH_ASSOC));
}

usort($rows, fn($a, $b) => strcmp($b['created_at'], $a['created_at']));
$rows = array_slice($rows, 0, 200);

$b2bTotal = (int) $pdo->query('SELECT COUNT(*) FROM b2b_audit_logs')->fetchColumn();
$forexTotal = (int) $pdo->query('SELECT COUNT(*) FROM forex_audit_logs')->fetchColumn();

function activity_module_class(string $module): string
{
    return $module === 'B2B' ? 'b2b-status-approved' : 'b2b-status-submitted';
}
?>
<div class="crm-page-header">
    <div>
        <h1 class="crm-page-title">Activity Logs</h1>
        <p class="crm-page-subtitle">A combined, read-only view across every module that keeps an audit trail today.</p>
    </div>
</div>

<div class="crm-kpi-grid" style="grid-template-columns:repeat(2,1fr);">
    <div class="crm-kpi"><div class="crm-kpi-value"><?php echo $b2bTotal; ?></div><div class="crm-kpi-label">B2B Partner Events</div></div>
    <div class="crm-kpi"><div class="crm-kpi-value"><?php echo $forexTotal; ?></div><div class="crm-kpi-label">Forex Events</div></div>
</div>

<form method="get" class="crm-filter-bar" style="margin-bottom:16px;flex-wrap:wrap;">
    <input type="text" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Search action or user..." style="border:1px solid var(--c-border);border-radius:8px;padding:8px 12px;min-width:240px;">
    <select name="module" onchange="this.form.submit()" style="border:1px solid var(--c-border);border-radius:8px;padding:8px 12px;">
        <option value="">All Modules</option>
        <option value="b2b" <?php echo $moduleFilter === 'b2b' ? 'selected' : ''; ?>>B2B Partners</option>
        <option value="forex" <?php echo $moduleFilter === 'forex' ? 'selected' : ''; ?>>Forex</option>
    </select>
    <button type="submit" class="crm-btn crm-btn-ghost crm-btn-sm">Filter</button>
    <?php if ($q || $moduleFilter): ?><a href="activity-logs.php" class="crm-btn crm-btn-ghost crm-btn-sm">Clear</a><?php endif; ?>
</form>

<div class="crm-card" style="padding:0;">
<div class="crm-table-wrap">
<table class="crm-table">
    <thead><tr><th>Module</th><th>Action</th><th>Actor</th><th>Previous</th><th>New</th><th>When</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?>
    <tr><td colspan="6" class="crm-empty">No activity matches this filter.</td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $r): ?>
    <tr>
        <td><span class="crm-status-badge <?php echo activity_module_class($r['module']); ?>"><?php echo htmlspecialchars($r['module']); ?></span></td>
        <td class="crm-cell-name"><?php echo htmlspecialchars($r['action']); ?></td>
        <td class="crm-cell-sub"><?php echo htmlspecialchars($r['user_name'] ?: '—'); ?><?php echo $r['role'] ? ' (' . htmlspecialchars($r['role']) . ')' : ''; ?></td>
        <td class="crm-cell-sub"><?php echo htmlspecialchars($r['previous_value'] ?: '—'); ?></td>
        <td class="crm-cell-sub"><?php echo htmlspecialchars($r['new_value'] ?: '—'); ?></td>
        <td class="crm-cell-sub"><?php echo htmlspecialchars(gmdate('d M Y, g:i A', strtotime($r['created_at']))); ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
</div>

<?php require __DIR__ . '/includes/layout-bottom.php'; ?>
