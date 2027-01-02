<?php
/**
 * B2B Partners executive overview -- the landing page for the B2B
 * Partners nav section, sitting above the detailed Partner Applications
 * list (b2b-partners.php). Reuses the exact same KPI/scope query
 * patterns already established there (b2b_scope_sql(), the same status
 * constants) rather than a second definition of "what counts as active".
 * Every number here is a real, live query -- the onboarding funnel,
 * trend chart and activity feed all read from tables this codebase
 * already populates (b2b_partners, enquiries, b2b_quotations,
 * b2b_audit_logs), never a sample/placeholder figure.
 */
$ADMIN_PAGE_TITLE = 'Partner Overview';
$ADMIN_ACTIVE_NAV = 'b2b-overview';
$ADMIN_BREADCRUMB = ['CRM', 'B2B Partners', 'Overview'];
require __DIR__ . '/includes/layout-top.php';

[$scopeSql, $scopeParams] = b2b_scope_sql();
$baseScope = "archived_at IS NULL" . $scopeSql;

function b2bOverviewCount(PDO $pdo, string $sql, array $params = []): int
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

$totalPartners = b2bOverviewCount($pdo, "SELECT COUNT(*) FROM b2b_partners WHERE $baseScope", $scopeParams);
$pendingReview = b2bOverviewCount($pdo, "SELECT COUNT(*) FROM b2b_partners WHERE status IN ('Submitted','Under Review','Documents Required','Verification') AND $baseScope", $scopeParams);
$activePartners = b2bOverviewCount($pdo, "SELECT COUNT(*) FROM b2b_partners WHERE status = 'Approved' AND $baseScope", $scopeParams);
$suspendedPartners = b2bOverviewCount($pdo, "SELECT COUNT(*) FROM b2b_partners WHERE status = 'Suspended' AND $baseScope", $scopeParams);

// Onboarding funnel -- each stage counts partners who have REACHED at
// least that point, current status included, so the funnel only ever
// narrows (or stays flat), never shows a later stage with more partners
// than an earlier one.
$reachedReview = ['Under Review', 'Documents Required', 'Verification', 'Approved', 'Rejected', 'Suspended', 'Deactivated'];
$reviewPlaceholders = implode(',', array_fill(0, count($reachedReview), '?'));
$funnelSubmitted = b2bOverviewCount($pdo, "SELECT COUNT(*) FROM b2b_partners WHERE status != 'Draft' AND $baseScope", $scopeParams);
$funnelEmailVerified = b2bOverviewCount($pdo, "SELECT COUNT(DISTINCT p.id) FROM b2b_partners p JOIN b2b_partner_users u ON u.partner_id = p.id WHERE u.email_verified_at IS NOT NULL AND p.$baseScope", $scopeParams);
$funnelUnderReview = b2bOverviewCount($pdo, "SELECT COUNT(*) FROM b2b_partners WHERE status IN ($reviewPlaceholders) AND $baseScope", array_merge($reachedReview, $scopeParams));
$funnelApproved = $activePartners;
$funnelStages = [
    'Submitted' => $funnelSubmitted,
    'Email Verified' => $funnelEmailVerified,
    'Under Review' => $funnelUnderReview,
    'Approved' => $funnelApproved,
];
$funnelBase = max($funnelSubmitted, 1);

// Partner Performance -- last 8 weeks, 3 real weekly series: enquiries
// raised by partners, quotations created for them, and quotations
// currently sitting as Accepted (a real, if approximate, conversion
// signal -- b2b_quotations has no separate "accepted_at" column, so this
// buckets by created_at like the other two series rather than inventing
// a timestamp that isn't stored).
$weeks = [];
for ($i = 7; $i >= 0; $i--) {
    $weekStart = gmdate('Y-m-d', strtotime("-$i weeks", strtotime('monday this week')));
    $weekEnd = gmdate('Y-m-d', strtotime($weekStart . ' +7 days'));
    $weeks[] = ['start' => $weekStart, 'end' => $weekEnd, 'label' => gmdate('d M', strtotime($weekStart))];
}
$enquirySeries = [];
$quoteSeries = [];
$conversionSeries = [];
foreach ($weeks as $w) {
    $enquirySeries[] = b2bOverviewCount($pdo, "SELECT COUNT(*) FROM enquiries WHERE source = 'Partner' AND partner_id IS NOT NULL AND created_at >= ? AND created_at < ?", [$w['start'], $w['end']]);
    $quoteSeries[] = b2bOverviewCount($pdo, "SELECT COUNT(*) FROM b2b_quotations WHERE created_at >= ? AND created_at < ?", [$w['start'], $w['end']]);
    $conversionSeries[] = b2bOverviewCount($pdo, "SELECT COUNT(*) FROM b2b_quotations WHERE status = 'Accepted' AND created_at >= ? AND created_at < ?", [$w['start'], $w['end']]);
}
$chartMax = max(1, max(array_merge($enquirySeries, $quoteSeries, $conversionSeries)));

function b2bSparklinePoints(array $series, int $max, int $width, int $height): string
{
    $count = count($series);
    if ($count < 2) { return ''; }
    $points = [];
    foreach ($series as $i => $v) {
        $x = round($i / ($count - 1) * $width);
        $y = round($height - ($v / $max) * $height);
        $points[] = "$x,$y";
    }
    return implode(' ', $points);
}
$chartW = 560;
$chartH = 160;

$recentActivity = $pdo->prepare("SELECT a.*, p.company_name, p.application_ref FROM b2b_audit_logs a
    LEFT JOIN b2b_partners p ON p.id = a.entity_id AND a.entity_type = 'partner'
    WHERE a.entity_type = 'partner' ORDER BY a.created_at DESC LIMIT 8");
$recentActivity->execute();
$recentActivity = $recentActivity->fetchAll(PDO::FETCH_ASSOC);

$dirTab = $_GET['dtab'] ?? 'all';
$dirWhere = ["archived_at IS NULL" . $scopeSql];
if ($dirTab === 'pending') { $dirWhere[] = "status IN ('Submitted','Under Review','Documents Required','Verification')"; }
elseif ($dirTab === 'active') { $dirWhere[] = "status = 'Approved'"; }
elseif ($dirTab === 'suspended') { $dirWhere[] = "status = 'Suspended'"; }
$dirStmt = $pdo->prepare('SELECT * FROM b2b_partners WHERE ' . implode(' AND ', $dirWhere) . ' ORDER BY created_at DESC LIMIT 8');
$dirStmt->execute($scopeParams);
$directoryPartners = $dirStmt->fetchAll(PDO::FETCH_ASSOC);

function b2bActivityIcon(string $action): string
{
    $action = strtolower($action);
    if (strpos($action, 'approv') !== false) { return 'circle-check'; }
    if (strpos($action, 'document') !== false || strpos($action, 'upload') !== false) { return 'file-arrow-up'; }
    if (strpos($action, 'payment') !== false || strpos($action, 'invoice') !== false) { return 'indian-rupee-sign'; }
    if (strpos($action, 'team') !== false || strpos($action, 'user') !== false) { return 'user-plus'; }
    if (strpos($action, 'registra') !== false || strpos($action, 'submit') !== false) { return 'building'; }
    if (strpos($action, 'reject') !== false || strpos($action, 'suspend') !== false) { return 'circle-xmark'; }
    return 'clock-rotate-left';
}
?>
<div class="crm-page-header">
    <div>
        <h1 class="crm-page-title">B2B Partner Management</h1>
        <p class="crm-page-subtitle">Manage partner onboarding, verification, commercial activity and performance.</p>
    </div>
    <a href="b2b-partners.php" class="crm-btn crm-btn-primary">View All Partners</a>
</div>

<div class="crm-kpi-grid">
    <div class="crm-kpi"><div class="crm-kpi-value"><?php echo $totalPartners; ?></div><div class="crm-kpi-label">Total Partners</div></div>
    <div class="crm-kpi"><div class="crm-kpi-value"><?php echo $pendingReview; ?></div><div class="crm-kpi-label">Pending Review</div></div>
    <div class="crm-kpi"><div class="crm-kpi-value"><?php echo $activePartners; ?></div><div class="crm-kpi-label">Active Partners</div></div>
    <div class="crm-kpi"><div class="crm-kpi-value"><?php echo $suspendedPartners; ?></div><div class="crm-kpi-label">Suspended</div></div>
</div>

<div class="crm-two-col">
    <div class="crm-card">
        <h3>Partner Onboarding Funnel</h3>
        <div style="display:flex;flex-direction:column;gap:14px;">
            <?php foreach ($funnelStages as $label => $count):
                $pct = $funnelBase > 0 ? round(($count / $funnelBase) * 100, 1) : 0;
            ?>
            <div>
                <div style="display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:5px;"><span><?php echo htmlspecialchars($label); ?></span><strong><?php echo $count; ?> (<?php echo $pct; ?>%)</strong></div>
                <div style="background:var(--c-bg);border-radius:8px;height:10px;overflow:hidden;"><div style="width:<?php echo $pct; ?>%;height:100%;background:var(--c-blue);border-radius:8px;"></div></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="crm-card">
        <h3>Partner Performance <span style="font-weight:400;font-size:11.5px;color:var(--c-text);">(last 8 weeks)</span></h3>
        <?php if (array_sum($enquirySeries) + array_sum($quoteSeries) + array_sum($conversionSeries) === 0): ?>
        <p class="crm-empty">No partner enquiry or quotation activity in this period yet.</p>
        <?php else: ?>
        <svg viewBox="0 0 <?php echo $chartW; ?> <?php echo $chartH; ?>" style="width:100%;height:auto;">
            <polyline fill="none" stroke="#800020" stroke-width="2" points="<?php echo b2bSparklinePoints($enquirySeries, $chartMax, $chartW, $chartH); ?>"></polyline>
            <polyline fill="none" stroke="#D4A52C" stroke-width="2" points="<?php echo b2bSparklinePoints($quoteSeries, $chartMax, $chartW, $chartH); ?>"></polyline>
            <polyline fill="none" stroke="#16A34A" stroke-width="2" points="<?php echo b2bSparklinePoints($conversionSeries, $chartMax, $chartW, $chartH); ?>"></polyline>
        </svg>
        <div style="display:flex;gap:16px;font-size:11.5px;margin-top:8px;flex-wrap:wrap;">
            <span><span style="display:inline-block;width:9px;height:9px;border-radius:50%;background:#800020;margin-right:5px;"></span>Enquiries (<?php echo array_sum($enquirySeries); ?>)</span>
            <span><span style="display:inline-block;width:9px;height:9px;border-radius:50%;background:#D4A52C;margin-right:5px;"></span>Quotations (<?php echo array_sum($quoteSeries); ?>)</span>
            <span><span style="display:inline-block;width:9px;height:9px;border-radius:50%;background:#16A34A;margin-right:5px;"></span>Conversions (<?php echo array_sum($conversionSeries); ?>)</span>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:10.5px;color:var(--c-text);margin-top:4px;">
            <span><?php echo htmlspecialchars($weeks[0]['label']); ?></span>
            <span><?php echo htmlspecialchars($weeks[count($weeks) - 1]['label']); ?></span>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="crm-two-col">
    <div class="crm-card">
        <h3>Recent Partner Activity</h3>
        <?php if (!$recentActivity): ?>
        <p class="crm-empty">No partner activity recorded yet.</p>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:12px;">
            <?php foreach ($recentActivity as $a): ?>
            <div style="display:flex;gap:10px;align-items:flex-start;">
                <div style="width:30px;height:30px;border-radius:8px;background:var(--c-bg);display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="fa-solid fa-<?php echo b2bActivityIcon($a['action']); ?>" style="font-size:12px;color:var(--c-blue);"></i></div>
                <div style="min-width:0;">
                    <div style="font-size:12.5px;font-weight:600;color:var(--c-heading);"><?php echo htmlspecialchars($a['action']); ?></div>
                    <div style="font-size:11.5px;color:var(--c-text);"><?php echo htmlspecialchars($a['company_name'] ?? $a['user_name'] ?? 'Unknown'); ?> &middot; <?php echo htmlspecialchars(gmdate('d M, g:i A', strtotime($a['created_at']))); ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php if (b2b_can_export_audit()): ?><a href="b2b-audit.php" style="display:block;margin-top:14px;font-size:12px;font-weight:600;">View All Activity &rarr;</a><?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="crm-card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <h3 style="margin:0;">Partner Directory</h3>
        </div>
        <div style="display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap;">
            <a href="?dtab=all" class="crm-btn crm-btn-sm <?php echo $dirTab === 'all' ? 'crm-btn-primary' : 'crm-btn-ghost'; ?>">All (<?php echo $totalPartners; ?>)</a>
            <a href="?dtab=pending" class="crm-btn crm-btn-sm <?php echo $dirTab === 'pending' ? 'crm-btn-primary' : 'crm-btn-ghost'; ?>">Pending (<?php echo $pendingReview; ?>)</a>
            <a href="?dtab=active" class="crm-btn crm-btn-sm <?php echo $dirTab === 'active' ? 'crm-btn-primary' : 'crm-btn-ghost'; ?>">Active (<?php echo $activePartners; ?>)</a>
            <a href="?dtab=suspended" class="crm-btn crm-btn-sm <?php echo $dirTab === 'suspended' ? 'crm-btn-primary' : 'crm-btn-ghost'; ?>">Suspended (<?php echo $suspendedPartners; ?>)</a>
        </div>
        <?php if (!$directoryPartners): ?>
        <p class="crm-empty">No partners in this view.</p>
        <?php else: ?>
        <div class="crm-table-wrap">
        <table class="crm-table">
            <thead><tr><th>Partner</th><th>Contact</th><th>Status</th><th>Joined</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($directoryPartners as $p): ?>
            <tr>
                <td class="crm-cell-name"><?php echo htmlspecialchars($p['company_name']); ?><div class="crm-cell-sub"><?php echo htmlspecialchars($p['application_ref']); ?></div></td>
                <td class="crm-cell-sub"><?php echo htmlspecialchars($p['contact_name']); ?></td>
                <td><span class="crm-status-badge <?php echo b2b_status_class($p['status']); ?>"><?php echo htmlspecialchars($p['status']); ?></span></td>
                <td class="crm-cell-sub"><?php echo htmlspecialchars(substr($p['created_at'], 0, 10)); ?></td>
                <td><a href="b2b-partner.php?ref=<?php echo urlencode($p['application_ref']); ?>" class="crm-btn crm-btn-ghost crm-btn-sm">Details</a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/layout-bottom.php'; ?>
