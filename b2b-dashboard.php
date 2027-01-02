<?php
/**
 * Dashboard -- redesigned to match the reference mockup's layout
 * architecture (welcome banner, 6 real KPI tiles, a quick-actions row,
 * then two 2-column panel rows) while keeping every number wired to the
 * real partner-scoped data this portal already has. Nothing here is
 * fabricated: Applications at a Glance and Popular Destinations render
 * an honest empty state until the partner has real cases, and Quote
 * Conversion shows "--" rather than a 0% until at least one quotation
 * has actually been sent.
 */
$PP_PAGE_TITLE = 'Dashboard';
$PP_ACTIVE_NAV = 'dashboard';
require __DIR__ . '/includes/partner-layout-top.php';
require_once __DIR__ . '/includes/resource-articles-db.php';

$pid = partner_id();

$visaCaseStmt = $pdo->prepare('SELECT COUNT(*) FROM enquiries WHERE partner_id = ?');
$visaCaseStmt->execute([$pid]);
$visaCaseCount = (int) $visaCaseStmt->fetchColumn();

$openPlaceholders = implode(',', array_fill(0, count(CRM_OPEN_STATUSES), '?'));
$activeStmt = $pdo->prepare("SELECT COUNT(*) FROM enquiries WHERE partner_id = ? AND status IN ($openPlaceholders)");
$activeStmt->execute(array_merge([$pid], CRM_OPEN_STATUSES));
$activeCount = (int) $activeStmt->fetchColumn();

$pendingDocsStmt = $pdo->prepare("SELECT COUNT(*) FROM enquiry_documents ed JOIN enquiries e ON e.id = ed.enquiry_id WHERE e.partner_id = ? AND ed.status != 'Verified'");
$pendingDocsStmt->execute([$pid]);
$pendingDocsCount = (int) $pendingDocsStmt->fetchColumn();

$completedStmt = $pdo->prepare("SELECT COUNT(*) FROM enquiries WHERE partner_id = ? AND status IN ('Completed','Visa Approved','Passport Ready')");
$completedStmt->execute([$pid]);
$completedCount = (int) $completedStmt->fetchColumn();

$quoteStatusStmt = $pdo->prepare('SELECT status, COUNT(*) AS c FROM b2b_quotations WHERE partner_id = ? GROUP BY status');
$quoteStatusStmt->execute([$pid]);
$quoteStatusCounts = [];
foreach ($quoteStatusStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $quoteStatusCounts[$row['status']] = (int) $row['c'];
}
$quoteSentTotal = array_sum($quoteStatusCounts) - ($quoteStatusCounts['Draft'] ?? 0);
$quoteAccepted = $quoteStatusCounts['Accepted'] ?? 0;
$quoteConversionPct = $quoteSentTotal > 0 ? round(($quoteAccepted / $quoteSentTotal) * 100) : null;

// Applications at a Glance -- buckets every real CRM_STATUSES value into
// one of 6 slices. "Other" deliberately keeps Visa Refused/Cancelled
// visible rather than folding negative outcomes out of the chart.
$glanceBuckets = [
    'In Progress' => ['New Enquiry', 'Contacted'],
    'Awaiting Documents' => ['Documents Pending', 'Additional Documents Required'],
    'Under Review' => ['Documents Under Review', 'Documents Approved', 'Payment Pending', 'Application Preparation', 'Application Submitted', 'Under Embassy Processing'],
    'Decision Received' => ['Decision Received'],
    'Completed' => ['Visa Approved', 'Passport Ready', 'Completed'],
    'Other' => ['Visa Refused', 'Cancelled'],
];
$glanceColors = [
    'In Progress' => '#8E2436',
    'Awaiting Documents' => '#C9900C',
    'Under Review' => '#3355CC',
    'Decision Received' => '#7C3AED',
    'Completed' => '#16A34A',
    'Other' => '#6B7280',
];
$statusCountStmt = $pdo->prepare('SELECT status, COUNT(*) AS c FROM enquiries WHERE partner_id = ? GROUP BY status');
$statusCountStmt->execute([$pid]);
$rawStatusCounts = [];
foreach ($statusCountStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $rawStatusCounts[$row['status']] = (int) $row['c'];
}
$glanceCounts = [];
foreach ($glanceBuckets as $label => $statuses) {
    $sum = 0;
    foreach ($statuses as $s) {
        $sum += $rawStatusCounts[$s] ?? 0;
    }
    if ($sum > 0) {
        $glanceCounts[$label] = $sum;
    }
}
$glanceTotal = array_sum($glanceCounts);

// Popular Destinations -- top real destinations by case volume, joined
// against the real countries table for a flag; free-text destinations
// that don't match a known country name still show (just without a flag).
$destStmt = $pdo->prepare("SELECT e.destination_country, COUNT(*) AS c, MAX(co.flag) AS flag
    FROM enquiries e
    LEFT JOIN countries co ON LOWER(co.name) = LOWER(e.destination_country)
    WHERE e.partner_id = ? AND e.destination_country IS NOT NULL AND e.destination_country != ''
    GROUP BY e.destination_country ORDER BY c DESC LIMIT 6");
$destStmt->execute([$pid]);
$popularDestinations = $destStmt->fetchAll(PDO::FETCH_ASSOC);

$recentStmt = $pdo->prepare('SELECT enquiry_ref, full_name, destination_country, visa_category, created_at, status FROM enquiries WHERE partner_id = ? ORDER BY created_at DESC LIMIT 6');
$recentStmt->execute([$pid]);
$recentEnquiries = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

$raPdo = resource_articles_db();
$updatesAndAlerts = array_merge(
    resource_articles_published($raPdo, 'visa-update', 4),
    resource_articles_published($raPdo, 'visa-alert', 4)
);
usort($updatesAndAlerts, fn($a, $b) => strcmp($b['published_at'] ?? '', $a['published_at'] ?? ''));
$updatesAndAlerts = array_slice($updatesAndAlerts, 0, 4);

$managerName = '';
if ($ppPartner['assigned_manager_id']) {
    $mstmt = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $mstmt->execute([$ppPartner['assigned_manager_id']]);
    $managerName = (string) $mstmt->fetchColumn();
}

$docExpiryPlaceholders = implode(',', array_fill(0, count(B2B_DOC_TYPES_WITH_EXPIRY), '?'));
$docExpiryStmt = $pdo->prepare("SELECT doc_type, expiry_date, status FROM b2b_partner_documents
    WHERE partner_id = ? AND deleted_at IS NULL AND doc_type IN ($docExpiryPlaceholders) AND expiry_date IS NOT NULL AND expiry_date != ''
    AND (status = 'Expired' OR (status = 'Verified' AND expiry_date <= ?)) ORDER BY expiry_date ASC");
$docExpiryStmt->execute(array_merge([$pid], B2B_DOC_TYPES_WITH_EXPIRY, [gmdate('Y-m-d', strtotime('+30 days'))]));
$expiringDocs = $docExpiryStmt->fetchAll(PDO::FETCH_ASSOC);

$announceStmt = $pdo->prepare("SELECT * FROM b2b_announcements
    WHERE (expires_at IS NULL OR expires_at > ?)
    AND (target_type = 'All'
        OR (target_type = 'Tier' AND target_value = ?)
        OR (target_type = 'Country' AND target_value = ?)
        OR (target_type = 'Partner' AND target_value = ?))
    ORDER BY published_at DESC");
$announceStmt->execute([gmdate('c'), (string) $ppPartner['tier'], (string) $ppPartner['country'], (string) $pid]);
$announcements = $announceStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="pp-welcome-banner">
    <div>
        <h1>Welcome, <?php echo htmlspecialchars($ppPartner['company_name']); ?></h1>
        <p>Your central workspace for visa information, enquiries, applications and partner operations.</p>
    </div>
    <i class="fa-solid fa-plane-departure pp-welcome-icon" aria-hidden="true"></i>
</div>

<?php if ($announcements): ?>
<div class="pp-announce-list">
    <?php foreach ($announcements as $an): ?>
    <div class="pp-announce">
        <i class="fa-solid fa-bullhorn"></i>
        <div>
            <strong><?php echo htmlspecialchars($an['title']); ?></strong>
            <p><?php echo nl2br(htmlspecialchars($an['body'])); ?></p>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($expiringDocs): ?>
<div class="pp-doc-alert">
    <i class="fa-solid fa-triangle-exclamation"></i>
    <div>
        <strong>Document action needed</strong>
        <ul>
        <?php foreach ($expiringDocs as $ed): ?>
            <li><?php echo htmlspecialchars(B2B_DOC_TYPES[$ed['doc_type']] ?? $ed['doc_type']); ?> &mdash;
                <?php echo $ed['status'] === 'Expired' ? 'expired' : 'expires'; ?> on <?php echo htmlspecialchars(substr($ed['expiry_date'], 0, 10)); ?></li>
        <?php endforeach; ?>
        </ul>
        <p>Please contact your Relationship Manager to arrange a renewed copy.</p>
    </div>
</div>
<?php endif; ?>

<div class="pp-kpi-grid">
    <div class="pp-kpi">
        <div class="pp-kpi-icon"><i class="fa-solid fa-passport"></i></div>
        <div class="pp-kpi-value"><?php echo $visaCaseCount; ?></div>
        <div class="pp-kpi-label">Total Enquiries</div>
    </div>
    <div class="pp-kpi">
        <div class="pp-kpi-icon"><i class="fa-solid fa-file-circle-check"></i></div>
        <div class="pp-kpi-value"><?php echo $activeCount; ?></div>
        <div class="pp-kpi-label">Active Applications</div>
    </div>
    <div class="pp-kpi">
        <div class="pp-kpi-icon"><i class="fa-solid fa-hourglass-half"></i></div>
        <div class="pp-kpi-value"><?php echo $pendingDocsCount; ?></div>
        <div class="pp-kpi-label">Pending Documents</div>
    </div>
    <div class="pp-kpi">
        <div class="pp-kpi-icon"><i class="fa-solid fa-circle-check"></i></div>
        <div class="pp-kpi-value"><?php echo $completedCount; ?></div>
        <div class="pp-kpi-label">Completed</div>
    </div>
    <div class="pp-kpi">
        <div class="pp-kpi-icon"><i class="fa-solid fa-wallet"></i></div>
        <div class="pp-kpi-value">&#8377;<?php echo number_format((float) $ppPartner['wallet_balance'], 2); ?></div>
        <div class="pp-kpi-label">Wallet Balance</div>
    </div>
    <div class="pp-kpi">
        <div class="pp-kpi-icon"><i class="fa-solid fa-chart-line"></i></div>
        <div class="pp-kpi-value"><?php echo $quoteConversionPct !== null ? $quoteConversionPct . '%' : '--'; ?></div>
        <div class="pp-kpi-label">Quote Conversion</div>
    </div>
</div>

<div class="pp-card" style="margin-bottom:18px;">
    <h3 style="margin-bottom:14px;">Quick Actions</h3>
    <div class="pp-quick-actions">
        <a href="b2b-visa-information.php" class="pp-quick-action"><i class="fa-solid fa-magnifying-glass"></i><span>Search Visa Information</span></a>
        <a href="b2b-visa-checklists.php" class="pp-quick-action"><i class="fa-solid fa-clipboard-list"></i><span>Visa Checklists</span></a>
        <?php if (partner_has_permission('create_application')): ?>
        <a href="b2b-bulk-enquiry.php" class="pp-quick-action"><i class="fa-solid fa-file-csv"></i><span>Create Bulk Enquiry</span></a>
        <a href="b2b-new-application.php" class="pp-quick-action"><i class="fa-solid fa-circle-plus"></i><span>New Enquiry</span></a>
        <?php endif; ?>
        <?php if (partner_has_permission('manage_users')): ?>
        <a href="b2b-team.php" class="pp-quick-action"><i class="fa-solid fa-user-plus"></i><span>Add Team Member</span></a>
        <?php endif; ?>
        <?php if (partner_has_permission('view_payments')): ?>
        <a href="b2b-wallet.php" class="pp-quick-action"><i class="fa-solid fa-wallet"></i><span>Top-up Wallet</span></a>
        <?php endif; ?>
    </div>
</div>

<div class="pp-grid-2">
    <div class="pp-card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <h3 style="margin:0;">Recent Enquiries</h3>
            <?php if (partner_has_permission('view_applications')): ?><a href="b2b-applications.php" style="font-size:12.5px;font-weight:600;">View All &rarr;</a><?php endif; ?>
        </div>
        <?php if (!$recentEnquiries): ?>
        <p class="pp-empty-note">No enquiries yet. Submit your first visa application to see it here.</p>
        <?php else: ?>
        <div class="pp-table-wrap">
        <table class="pp-table">
            <thead><tr><th>Ref</th><th>Client</th><th>Destination</th><th>Category</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($recentEnquiries as $r): ?>
                <tr>
                    <td><?php echo htmlspecialchars($r['enquiry_ref']); ?></td>
                    <td><?php echo htmlspecialchars($r['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($r['destination_country']); ?></td>
                    <td><?php echo htmlspecialchars($r['visa_category']); ?></td>
                    <td><span class="pp-status-badge <?php echo crm_status_class($r['status']); ?>"><?php echo htmlspecialchars($r['status']); ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="pp-card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <h3 style="margin:0;">Visa Updates &amp; Alerts</h3>
            <a href="b2b-visa-updates.php" style="font-size:12.5px;font-weight:600;">View All &rarr;</a>
        </div>
        <?php if (!$updatesAndAlerts): ?>
        <p class="pp-empty-note">No updates published yet -- check back soon.</p>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:12px;">
            <?php foreach ($updatesAndAlerts as $art): ?>
            <a href="<?php echo htmlspecialchars(resource_article_public_url($art['category'], $art['slug'])); ?>" target="_blank" rel="noopener" class="pp-update-row">
                <div class="pp-update-date"><?php echo $art['published_at'] ? htmlspecialchars(date('j M Y', strtotime($art['published_at']))) : ''; ?></div>
                <div class="pp-update-title"><?php echo htmlspecialchars($art['title']); ?></div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="pp-grid-2" style="margin-top:18px;">
    <div class="pp-card">
        <h3 style="margin-bottom:14px;">Applications at a Glance</h3>
        <?php if (!$glanceTotal): ?>
        <p class="pp-empty-note">No visa cases yet -- a status breakdown will appear here once you submit your first application.</p>
        <?php else:
            $gradientStops = [];
            $cursor = 0;
            foreach ($glanceCounts as $label => $count) {
                $pctStart = $cursor / $glanceTotal * 100;
                $cursor += $count;
                $pctEnd = $cursor / $glanceTotal * 100;
                $gradientStops[] = $glanceColors[$label] . ' ' . $pctStart . '% ' . $pctEnd . '%';
            }
        ?>
        <div class="pp-donut-row">
            <div class="pp-donut" style="background: conic-gradient(<?php echo implode(', ', $gradientStops); ?>);">
                <div class="pp-donut-center">
                    <div class="pp-donut-total"><?php echo $glanceTotal; ?></div>
                    <div class="pp-donut-label">Applications</div>
                </div>
            </div>
            <div class="pp-donut-legend">
                <?php foreach ($glanceCounts as $label => $count): ?>
                <div class="pp-legend-item"><span class="pp-legend-dot" style="background:<?php echo $glanceColors[$label]; ?>;"></span><?php echo htmlspecialchars($label); ?> <strong><?php echo $count; ?></strong></div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="pp-card">
        <h3 style="margin-bottom:14px;">Popular Destinations</h3>
        <?php if (!$popularDestinations): ?>
        <p class="pp-empty-note">No visa cases yet -- your most common destinations will appear here.</p>
        <?php else: ?>
        <div class="pp-dest-grid">
            <?php foreach ($popularDestinations as $d): ?>
            <div class="pp-dest-chip">
                <div class="pp-dest-flag"><?php echo $d['flag'] ?: '&#127760;'; ?></div>
                <div class="pp-dest-name"><?php echo htmlspecialchars($d['destination_country']); ?></div>
                <div class="pp-dest-count"><?php echo $d['c']; ?> case<?php echo $d['c'] == 1 ? '' : 's'; ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/partner-layout-bottom.php'; ?>
