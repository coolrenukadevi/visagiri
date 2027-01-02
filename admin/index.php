<?php
$ADMIN_PAGE_TITLE = 'Dashboard';
$ADMIN_ACTIVE_NAV = 'dashboard';
$ADMIN_BREADCRUMB = ['CRM', 'Dashboard'];
require __DIR__ . '/includes/layout-top.php';
require_once __DIR__ . '/../includes/visa-content-db.php';
visa_content_db();

$scopeSql = admin_can_view_all() ? '' : ' AND assigned_to = :me';
$scopeParams = admin_can_view_all() ? [] : ['me' => admin_name()];

/**
 * Resolves the dashboard's date-range selector to a [start, end] pair of
 * ISO-8601 strings comparable against created_at (gmdate('c') throughout
 * this codebase), plus a display label. 'custom' reads from/to from the
 * query string; anything unrecognised falls back to 'this_month', which
 * is also the default so the page matches the reference design on first
 * load.
 */
function crm_dashboard_range(string $range, string $customFrom, string $customTo): array
{
    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    switch ($range) {
        case 'today':
            return [$now->setTime(0, 0), $now, 'Today'];
        case 'yesterday':
            $y = $now->modify('-1 day');
            return [$y->setTime(0, 0), $y->setTime(23, 59, 59), 'Yesterday'];
        case 'this_week':
            return [$now->modify('monday this week')->setTime(0, 0), $now, 'This Week'];
        case 'previous_month':
            return [
                $now->modify('first day of last month')->setTime(0, 0),
                $now->modify('last day of last month')->setTime(23, 59, 59),
                'Previous Month',
            ];
        case 'this_quarter':
            $qStartMonth = intdiv(((int) $now->format('n') - 1), 3) * 3 + 1;
            return [$now->setDate((int) $now->format('Y'), $qStartMonth, 1)->setTime(0, 0), $now, 'This Quarter'];
        case 'this_year':
            return [$now->setDate((int) $now->format('Y'), 1, 1)->setTime(0, 0), $now, 'This Year'];
        case 'custom':
            $start = DateTimeImmutable::createFromFormat('Y-m-d', $customFrom, new DateTimeZone('UTC'));
            $end = DateTimeImmutable::createFromFormat('Y-m-d', $customTo, new DateTimeZone('UTC'));
            if ($start && $end) {
                return [$start->setTime(0, 0), $end->setTime(23, 59, 59), 'Custom Range'];
            }
            // fall through to this_month if the custom dates didn't parse
        case 'this_month':
        default:
            return [$now->setDate((int) $now->format('Y'), (int) $now->format('n'), 1)->setTime(0, 0), $now, 'This Month'];
    }
}

$rangeOptions = [
    'today' => 'Today', 'yesterday' => 'Yesterday', 'this_week' => 'This Week',
    'this_month' => 'This Month', 'previous_month' => 'Previous Month',
    'this_quarter' => 'This Quarter', 'this_year' => 'This Year', 'custom' => 'Custom Range',
];
$selectedRange = $_GET['range'] ?? 'this_month';
if (!isset($rangeOptions[$selectedRange])) { $selectedRange = 'this_month'; }
$customFrom = trim($_GET['from'] ?? '');
$customTo = trim($_GET['to'] ?? '');
[$rangeStart, $rangeEnd, $rangeLabel] = crm_dashboard_range($selectedRange, $customFrom, $customTo);
$dateSql = ' AND created_at >= :range_start AND created_at <= :range_end';
$dateParams = ['range_start' => $rangeStart->format('c'), 'range_end' => $rangeEnd->format('c')];

function crm_count(PDO $pdo, string $where, array $params = []): int
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM enquiries WHERE archived_at IS NULL $where");
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

$periodParams = array_merge($dateParams, $scopeParams);
$totalCount = crm_count($pdo, $dateSql . $scopeSql, $periodParams);
$activeApplicationsCount = crm_count($pdo, "AND status IN ('Application Preparation','Application Submitted','Under Embassy Processing','Additional Documents Required','Decision Received')" . $dateSql . $scopeSql, $periodParams);
$docsPendingCount = crm_count($pdo, "AND status IN ('Documents Pending','Documents Under Review','Additional Documents Required')" . $dateSql . $scopeSql, $periodParams);
$completedCount = crm_count($pdo, "AND status IN ('Visa Approved','Passport Ready','Completed')" . $dateSql . $scopeSql, $periodParams);

$b2bPartnerCount = (int) $pdo->query("SELECT COUNT(*) FROM b2b_partners WHERE archived_at IS NULL")->fetchColumn();

$revenueStmt = $pdo->prepare("SELECT COALESCE(SUM(paid_amount),0) FROM enquiries WHERE archived_at IS NULL" . $dateSql . $scopeSql);
$revenueStmt->execute($periodParams);
$revenue = (float) $revenueStmt->fetchColumn();
$revenueDisplay = $revenue >= 100000 ? '₹' . round($revenue / 100000, 1) . 'L' : '₹' . number_format($revenue);

// Week-over-week trend for the Total Enquiries card stays independent of
// the selected range -- it's a standing "how's this week vs last week"
// signal, not something a Yesterday/Custom selection should silence.
$weekAgo = gmdate('Y-m-d\TH:i:s\Z', time() - 7 * 86400);
$twoWeeksAgo = gmdate('Y-m-d\TH:i:s\Z', time() - 14 * 86400);
$thisWeekStmt = $pdo->prepare("SELECT COUNT(*) FROM enquiries WHERE created_at >= ? AND archived_at IS NULL" . $scopeSql);
$thisWeekStmt->execute(array_merge([$weekAgo], $scopeParams));
$thisWeek = (int) $thisWeekStmt->fetchColumn();
$lastWeekStmt = $pdo->prepare("SELECT COUNT(*) FROM enquiries WHERE created_at >= ? AND created_at < ? AND archived_at IS NULL" . $scopeSql);
$lastWeekStmt->execute(array_merge([$twoWeeksAgo, $weekAgo], $scopeParams));
$lastWeek = (int) $lastWeekStmt->fetchColumn();
$weekTrend = $lastWeek > 0 ? round((($thisWeek - $lastWeek) / $lastWeek) * 100) : ($thisWeek > 0 ? 100 : 0);

$kpis = [
    ['label' => 'Total Enquiries', 'value' => $totalCount, 'icon' => 'inbox', 'trend' => $weekTrend, 'href' => 'enquiries.php'],
    ['label' => 'Active Applications', 'value' => $activeApplicationsCount, 'icon' => 'file-lines', 'trend' => null, 'href' => 'applications.php'],
    ['label' => 'Pending Documents', 'value' => $docsPendingCount, 'icon' => 'folder-open', 'trend' => null, 'href' => 'enquiries.php?status=' . urlencode('Documents Pending')],
    ['label' => 'Completed', 'value' => $completedCount, 'icon' => 'circle-check', 'trend' => null, 'href' => 'enquiries.php?status=' . urlencode('Completed')],
    ['label' => 'B2B Partners', 'value' => $b2bPartnerCount, 'icon' => 'handshake', 'trend' => null, 'href' => 'b2b-overview.php'],
    ['label' => "Revenue ($rangeLabel)", 'value' => $revenueDisplay, 'icon' => 'sack-dollar', 'trend' => null, 'href' => 'payments.php'],
];

$statusCounts = [];
foreach (CRM_STATUSES as $s) {
    $statusCounts[$s] = crm_count($pdo, 'AND status = :s' . $dateSql . $scopeSql, array_merge(['s' => $s], $periodParams));
}
$statusMax = max(1, max($statusCounts));

// Application Pipeline: the same CRM_STATUSES collapsed into the 4 stages
// of the reference design, so every status is accounted for exactly once
// and the funnel's total always equals the period's in-pipeline count.
$pipelineStageMap = [
    'Document Collection' => ['New Enquiry', 'Contacted', 'Documents Pending', 'Documents Under Review', 'Additional Documents Required'],
    'Under Review' => ['Documents Approved', 'Payment Pending', 'Application Preparation'],
    'Submitted to Embassy' => ['Application Submitted', 'Under Embassy Processing'],
    'Decision Received' => ['Decision Received', 'Visa Approved', 'Visa Refused', 'Passport Ready', 'Completed', 'Cancelled'],
];
$pipelineStages = [];
foreach ($pipelineStageMap as $stage => $statuses) {
    $count = 0;
    foreach ($statuses as $s) { $count += $statusCounts[$s] ?? 0; }
    $pipelineStages[$stage] = $count;
}

$categoryStmt = $pdo->prepare("SELECT visa_category, COUNT(*) as c FROM enquiries WHERE archived_at IS NULL" . $dateSql . $scopeSql . "
    GROUP BY visa_category ORDER BY c DESC");
$categoryStmt->execute($periodParams);
$categoryRows = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);
$categoryTotal = array_sum(array_column($categoryRows, 'c'));
$categoryColors = ['#8E2436', '#C9900C', '#3355CC', '#7C3AED', '#16A34A', '#6B7280'];

function crm_donut_segments(array $rows, int $total, array $colors): array
{
    if ($total === 0) { return []; }
    $segments = [];
    $cumulative = 0;
    foreach ($rows as $i => $row) {
        $pct = ((int) $row['c'] / $total) * 100;
        $segments[] = [
            'label' => $row['visa_category'] ?: 'Unspecified',
            'count' => (int) $row['c'],
            'pct' => round($pct, 1),
            'start' => round($cumulative, 3),
            'color' => $colors[$i % count($colors)],
        ];
        $cumulative += $pct;
    }
    return $segments;
}
$categorySegments = crm_donut_segments($categoryRows, $categoryTotal, $categoryColors);
$conicParts = [];
foreach ($categorySegments as $seg) {
    $conicParts[] = "{$seg['color']} {$seg['start']}% " . round($seg['start'] + $seg['pct'], 3) . '%';
}
$conicGradient = $conicParts ? 'conic-gradient(' . implode(', ', $conicParts) . ')' : 'var(--c-bg)';

// Enquiries trend: last 8 weeks regardless of the KPI date-range selector
// (a single-week "Today" trend line would be a flat, meaningless chart --
// this widget answers "how's volume moving", which needs its own window).
$trendWeeks = [];
for ($i = 7; $i >= 0; $i--) {
    $weekStart = gmdate('Y-m-d', strtotime("-$i weeks", strtotime('monday this week')));
    $weekEnd = gmdate('Y-m-d', strtotime($weekStart . ' +7 days'));
    $trendWeeks[] = ['start' => $weekStart, 'end' => $weekEnd, 'label' => gmdate('d M', strtotime($weekStart))];
}
$enquiryTrend = [];
$applicationTrend = [];
foreach ($trendWeeks as $w) {
    $enquiryTrend[] = crm_count($pdo, 'AND created_at >= :ws AND created_at < :we' . $scopeSql, array_merge(['ws' => $w['start'], 'we' => $w['end']], $scopeParams));
    $applicationTrend[] = crm_count($pdo, "AND created_at >= :ws AND created_at < :we AND (application_number IS NOT NULL AND application_number != '' OR status IN ('Application Preparation','Application Submitted','Under Embassy Processing','Additional Documents Required','Decision Received','Visa Approved','Visa Refused','Passport Ready','Completed'))" . $scopeSql, array_merge(['ws' => $w['start'], 'we' => $w['end']], $scopeParams));
}
$trendMax = max(1, max(array_merge($enquiryTrend, $applicationTrend)));

function crm_sparkline_points(array $series, int $max, int $width, int $height): string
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
$trendChartW = 560;
$trendChartH = 160;

$today = gmdate('Y-m-d');
$fuStmt = $pdo->prepare("SELECT COUNT(*) FROM follow_ups f JOIN enquiries e ON e.id = f.enquiry_id
    WHERE f.completed_at IS NULL AND f.follow_up_date <= ? AND e.archived_at IS NULL" . $scopeSql);
$fuParams = array_merge([$today], $scopeParams);
$fuStmt->execute($fuParams);
$followUpDueCount = (int) $fuStmt->fetchColumn();

$today10 = gmdate('Y-m-d');
$overdueSql = "SELECT f.*, e.enquiry_ref, e.full_name, e.status FROM follow_ups f JOIN enquiries e ON e.id = f.enquiry_id
    WHERE f.completed_at IS NULL AND f.follow_up_date < ? AND e.archived_at IS NULL" . $scopeSql . " ORDER BY f.follow_up_date ASC LIMIT 6";
$overdueStmt = $pdo->prepare($overdueSql);
$overdueStmt->execute(array_merge([$today10], $scopeParams));
$overdueFollowUps = $overdueStmt->fetchAll(PDO::FETCH_ASSOC);

$upcomingSql = "SELECT f.*, e.enquiry_ref, e.full_name, e.status FROM follow_ups f JOIN enquiries e ON e.id = f.enquiry_id
    WHERE f.completed_at IS NULL AND f.follow_up_date >= ? AND e.archived_at IS NULL" . $scopeSql . " ORDER BY f.follow_up_date ASC LIMIT 6";
$upcomingStmt = $pdo->prepare($upcomingSql);
$upcomingStmt->execute(array_merge([$today10], $scopeParams));
$upcomingFollowUps = $upcomingStmt->fetchAll(PDO::FETCH_ASSOC);

$topDestStmt = $pdo->prepare("SELECT destination_country, COUNT(*) as c FROM enquiries WHERE archived_at IS NULL" . $scopeSql . "
    GROUP BY destination_country ORDER BY c DESC LIMIT 6");
$topDestStmt->execute($scopeParams);
$topDestinations = $topDestStmt->fetchAll(PDO::FETCH_ASSOC);
$topDestMax = 1;
foreach ($topDestinations as $d) { $topDestMax = max($topDestMax, (int) $d['c']); }

// Country-wise Enquiry Overview -- grouped by each country's real region/
// sub_region (from the countries table, not guessed), so the "world
// overview" reflects actual geography rather than invented map coordinates.
$countryOverviewStmt = $pdo->prepare("SELECT e.destination_country, COUNT(*) AS c, MAX(co.flag) AS flag, MAX(co.region) AS region
    FROM enquiries e
    LEFT JOIN countries co ON LOWER(co.name) = LOWER(e.destination_country)
    WHERE e.archived_at IS NULL" . $scopeSql . " AND e.destination_country IS NOT NULL AND e.destination_country != ''
    GROUP BY e.destination_country ORDER BY c DESC LIMIT 24");
$countryOverviewStmt->execute($scopeParams);
$countryOverviewRows = $countryOverviewStmt->fetchAll(PDO::FETCH_ASSOC);
$countryOverviewMax = 1;
$countryOverviewByRegion = [];
foreach ($countryOverviewRows as $row) {
    $region = $row['region'] ?: 'Other';
    $countryOverviewByRegion[$region][] = $row;
    $countryOverviewMax = max($countryOverviewMax, (int) $row['c']);
}
$countryOverviewRegionOrder = ['North America', 'Europe', 'Middle East', 'Asia', 'Africa', 'South America', 'Oceania', 'Other'];
$countryOverviewRegionColors = [
    'North America' => '#3355CC', 'Europe' => '#8E2436', 'Middle East' => '#D4A52C',
    'Asia' => '#16A34A', 'Africa' => '#7C3AED', 'South America' => '#C2410C', 'Oceania' => '#0E7490', 'Other' => '#6B7280',
];

$recentStmt = $pdo->prepare("SELECT * FROM enquiries WHERE archived_at IS NULL" . $scopeSql . " ORDER BY created_at DESC LIMIT 8");
$recentStmt->execute($scopeParams);
$recentEnquiries = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

?>
<div class="crm-page-header">
    <div>
        <h1 class="crm-page-title">Visa Enquiry CRM</h1>
        <p class="crm-page-subtitle">Overview of all visa service enquiries<?php echo admin_can_view_all() ? '' : ' assigned to you'; ?>.</p>
    </div>
    <form method="get" style="display:flex;gap:8px;align-items:center;">
        <select name="range" onchange="this.closest('form').submit()" style="border:1px solid var(--c-border);border-radius:8px;padding:8px 12px;font-size:13px;">
            <?php foreach ($rangeOptions as $val => $label): ?>
            <option value="<?php echo $val; ?>" <?php echo $selectedRange === $val ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
            <?php endforeach; ?>
        </select>
        <?php if ($selectedRange === 'custom'): ?>
        <input type="date" name="from" value="<?php echo htmlspecialchars($customFrom); ?>" style="border:1px solid var(--c-border);border-radius:8px;padding:7px 10px;font-size:13px;">
        <input type="date" name="to" value="<?php echo htmlspecialchars($customTo); ?>" style="border:1px solid var(--c-border);border-radius:8px;padding:7px 10px;font-size:13px;">
        <button type="submit" class="crm-btn crm-btn-ghost crm-btn-sm">Apply</button>
        <?php endif; ?>
    </form>
</div>

<div class="crm-kpi-grid">
    <?php foreach ($kpis as $k): ?>
    <a class="crm-kpi" href="<?php echo htmlspecialchars($k['href']); ?>">
        <div class="crm-kpi-top">
            <div class="crm-kpi-icon"><i class="fa-solid fa-<?php echo $k['icon']; ?>"></i></div>
            <?php if ($k['trend'] !== null): ?>
            <div class="crm-kpi-trend <?php echo $k['trend'] >= 0 ? 'up' : 'down'; ?>">
                <i class="fa-solid fa-arrow-<?php echo $k['trend'] >= 0 ? 'up' : 'down'; ?>"></i> <?php echo abs($k['trend']); ?>%
            </div>
            <?php endif; ?>
        </div>
        <div class="crm-kpi-value"><?php echo $k['value']; ?></div>
        <div class="crm-kpi-label"><?php echo htmlspecialchars($k['label']); ?></div>
    </a>
    <?php endforeach; ?>
</div>

<div class="crm-two-col">
    <div class="crm-card">
        <h3>Enquiries &amp; Applications Trend <span style="font-weight:400;font-size:11.5px;color:var(--c-text);">(last 8 weeks)</span></h3>
        <svg viewBox="0 0 <?php echo $trendChartW; ?> <?php echo $trendChartH; ?>" style="width:100%;height:auto;">
            <polyline fill="none" stroke="#8E2436" stroke-width="2" points="<?php echo crm_sparkline_points($enquiryTrend, $trendMax, $trendChartW, $trendChartH); ?>"></polyline>
            <polyline fill="none" stroke="#C9900C" stroke-width="2" points="<?php echo crm_sparkline_points($applicationTrend, $trendMax, $trendChartW, $trendChartH); ?>"></polyline>
        </svg>
        <div style="display:flex;gap:16px;font-size:11.5px;margin-top:8px;">
            <span><span style="display:inline-block;width:9px;height:9px;border-radius:50%;background:#8E2436;margin-right:5px;"></span>Enquiries</span>
            <span><span style="display:inline-block;width:9px;height:9px;border-radius:50%;background:#C9900C;margin-right:5px;"></span>Applications</span>
        </div>
    </div>
    <div class="crm-card">
        <h3>Enquiries by Visa Category <span style="font-weight:400;font-size:11.5px;color:var(--c-text);">(<?php echo htmlspecialchars($rangeLabel); ?>)</span></h3>
        <?php if (!$categorySegments): ?>
        <div class="crm-empty">No enquiries in this period.</div>
        <?php else: ?>
        <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
            <div style="width:130px;height:130px;border-radius:50%;background:<?php echo $conicGradient; ?>;position:relative;flex-shrink:0;">
                <div style="position:absolute;inset:18px;border-radius:50%;background:var(--c-white);display:flex;flex-direction:column;align-items:center;justify-content:center;">
                    <div style="font-size:20px;font-weight:800;"><?php echo $categoryTotal; ?></div>
                    <div style="font-size:10px;color:var(--c-text);">Enquiries</div>
                </div>
            </div>
            <div style="flex:1;min-width:160px;display:flex;flex-direction:column;gap:7px;">
                <?php foreach ($categorySegments as $seg): ?>
                <div style="display:flex;align-items:center;gap:8px;font-size:12px;">
                    <span style="width:9px;height:9px;border-radius:50%;background:<?php echo $seg['color']; ?>;flex-shrink:0;"></span>
                    <span style="flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo htmlspecialchars($seg['label']); ?></span>
                    <strong><?php echo $seg['pct']; ?>%</strong>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="crm-card">
    <h3>Application Pipeline <span style="font-weight:400;font-size:11.5px;color:var(--c-text);">(<?php echo htmlspecialchars($rangeLabel); ?>)</span></h3>
    <div style="display:flex;align-items:stretch;gap:0;flex-wrap:wrap;">
        <?php $stageIndex = 0; $stageCount = count($pipelineStages); foreach ($pipelineStages as $stage => $count): $stageIndex++; ?>
        <div style="flex:1;min-width:130px;text-align:center;padding:14px 10px;position:relative;">
            <div style="font-size:26px;font-weight:800;color:var(--c-heading);"><?php echo $count; ?></div>
            <div style="font-size:12px;color:var(--c-text);margin-top:4px;"><?php echo htmlspecialchars($stage); ?></div>
        </div>
        <?php if ($stageIndex < $stageCount): ?>
        <div style="display:flex;align-items:center;color:var(--c-muted);padding:0 4px;"><i class="fa-solid fa-chevron-right"></i></div>
        <?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>

<div class="crm-card">
    <h3>Quick Actions</h3>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;">
        <a class="crm-btn crm-btn-ghost" href="enquiries.php?new=1"><i class="fa-solid fa-plus"></i>&nbsp; New Enquiry</a>
        <a class="crm-btn crm-btn-ghost" href="applications.php"><i class="fa-solid fa-file-circle-plus"></i>&nbsp; New Application</a>
        <a class="crm-btn crm-btn-ghost" href="customers.php"><i class="fa-solid fa-user-plus"></i>&nbsp; Add Customer</a>
        <a class="crm-btn crm-btn-ghost" href="b2b-partners.php"><i class="fa-solid fa-handshake"></i>&nbsp; Add B2B Partner</a>
        <a class="crm-btn crm-btn-ghost" href="b2b-partners.php"><i class="fa-solid fa-file-invoice-dollar"></i>&nbsp; Create Quotation</a>
        <a class="crm-btn crm-btn-ghost" href="documents.php"><i class="fa-solid fa-upload"></i>&nbsp; Upload Document</a>
        <a class="crm-btn crm-btn-ghost" href="payments.php"><i class="fa-solid fa-money-check-dollar"></i>&nbsp; Record Payment</a>
        <a class="crm-btn crm-btn-ghost" href="reports.php"><i class="fa-solid fa-chart-column"></i>&nbsp; Generate Report</a>
    </div>
</div>

<div class="crm-two-col">
    <div class="crm-card">
        <h3>Pipeline by Status <span style="font-weight:400;font-size:11.5px;color:var(--c-text);">(<?php echo htmlspecialchars($rangeLabel); ?>)</span></h3>
        <?php foreach ($statusCounts as $s => $c): ?>
        <a href="enquiries.php?status=<?php echo urlencode($s); ?>" style="display:flex;align-items:center;gap:10px;margin-bottom:10px;color:inherit;">
            <span style="width:150px;flex-shrink:0;font-size:12.5px;color:var(--c-text);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo htmlspecialchars($s); ?></span>
            <div style="flex:1;background:var(--c-bg);border-radius:20px;height:9px;overflow:hidden;">
                <div style="height:100%;border-radius:20px;width:<?php echo round(($c / $statusMax) * 100); ?>%;background:var(--c-blue);"></div>
            </div>
            <span style="width:24px;text-align:right;font-size:12px;font-weight:700;"><?php echo $c; ?></span>
        </a>
        <?php endforeach; ?>
    </div>
    <div class="crm-card">
        <h3>Top Destinations</h3>
        <?php if (empty($topDestinations)): ?>
        <div class="crm-empty">No enquiries yet.</div>
        <?php else: foreach ($topDestinations as $d): ?>
        <a href="enquiries.php?country=<?php echo urlencode($d['destination_country']); ?>" style="display:flex;align-items:center;gap:10px;margin-bottom:10px;color:inherit;">
            <span style="width:150px;flex-shrink:0;font-size:12.5px;color:var(--c-text);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo htmlspecialchars($d['destination_country']); ?></span>
            <div style="flex:1;background:var(--c-bg);border-radius:20px;height:9px;overflow:hidden;">
                <div style="height:100%;border-radius:20px;width:<?php echo round(((int) $d['c'] / $topDestMax) * 100); ?>%;background:var(--c-green);"></div>
            </div>
            <span style="width:24px;text-align:right;font-size:12px;font-weight:700;"><?php echo (int) $d['c']; ?></span>
        </a>
        <?php endforeach; endif; ?>
    </div>
</div>

<div class="crm-card crm-geo-card">
    <h3>Country-wise Enquiry Overview <span style="font-weight:400;font-size:11.5px;color:var(--c-text);">(<?php echo htmlspecialchars($rangeLabel); ?>)</span></h3>
    <?php if (empty($countryOverviewByRegion)): ?>
    <div class="crm-empty">No enquiries in this period.</div>
    <?php else: ?>
    <div class="crm-geo-grid">
        <?php foreach ($countryOverviewRegionOrder as $region): if (empty($countryOverviewByRegion[$region])) continue; ?>
        <div class="crm-geo-region">
            <div class="crm-geo-region-label" style="color:<?php echo $countryOverviewRegionColors[$region]; ?>;">
                <span class="crm-geo-region-dot" style="background:<?php echo $countryOverviewRegionColors[$region]; ?>;"></span>
                <?php echo htmlspecialchars($region); ?>
            </div>
            <div class="crm-geo-bubbles">
                <?php foreach ($countryOverviewByRegion[$region] as $row):
                    $count = (int) $row['c'];
                    $size = 34 + round(($count / $countryOverviewMax) * 34);
                ?>
                <a href="enquiries.php?country=<?php echo urlencode($row['destination_country']); ?>"
                   class="crm-geo-bubble"
                   style="width:<?php echo $size; ?>px;height:<?php echo $size; ?>px;background:<?php echo $countryOverviewRegionColors[$region]; ?>;"
                   title="<?php echo htmlspecialchars($row['destination_country'] . ': ' . $count . ' ' . ($count === 1 ? 'enquiry' : 'enquiries')); ?>">
                    <span class="crm-geo-bubble-count"><?php echo $count; ?></span>
                    <span class="crm-geo-bubble-tip"><?php echo htmlspecialchars(($row['flag'] ?: '') . ' ' . $row['destination_country']); ?>: <strong><?php echo $count; ?></strong></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<div class="crm-card">
    <h3>Follow-ups Due</h3>
    <?php if (empty($overdueFollowUps) && empty($upcomingFollowUps)): ?>
    <div class="crm-empty">No follow-ups scheduled.</div>
    <?php else: ?>
    <?php foreach ($overdueFollowUps as $f): ?>
    <a href="enquiry.php?ref=<?php echo urlencode($f['enquiry_ref']); ?>" class="crm-followup-item">
        <span class="fu-when"><?php echo htmlspecialchars($f['follow_up_date']); ?></span>
        <span class="fu-notes"><?php echo htmlspecialchars($f['full_name']); ?></span>
        <span class="crm-fu-state state-overdue">Overdue</span>
    </a>
    <?php endforeach; ?>
    <?php foreach ($upcomingFollowUps as $f): ?>
    <a href="enquiry.php?ref=<?php echo urlencode($f['enquiry_ref']); ?>" class="crm-followup-item">
        <span class="fu-when"><?php echo htmlspecialchars($f['follow_up_date']); ?></span>
        <span class="fu-notes"><?php echo htmlspecialchars($f['full_name']); ?></span>
        <span class="crm-fu-state <?php echo $f['follow_up_date'] === $today10 ? 'state-due-today' : 'state-upcoming'; ?>"><?php echo $f['follow_up_date'] === $today10 ? 'Due Today' : 'Upcoming'; ?></span>
    </a>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="crm-card" style="padding:0;">
    <div style="display:flex;justify-content:space-between;align-items:center;padding:20px 20px 0;">
        <h3 style="margin:0;">Recent Enquiries</h3>
        <a href="enquiries.php" style="font-size:12px;font-weight:600;">View All &rarr;</a>
    </div>
    <?php if (empty($recentEnquiries)): ?>
    <div class="crm-empty">No enquiries yet.</div>
    <?php else: ?>
    <div class="crm-table-wrap">
    <table class="crm-table">
        <thead><tr><th>Ref. No.</th><th>Customer / Applicant</th><th>Destination</th><th>Visa Category</th><th>Date</th><th>Consultant</th><th>Status</th><th>Last Updated</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($recentEnquiries as $row): ?>
        <tr>
            <td class="crm-cell-name"><?php echo htmlspecialchars($row['enquiry_ref']); ?></td>
            <td><?php echo htmlspecialchars($row['full_name']); ?></td>
            <td class="crm-cell-sub"><?php echo htmlspecialchars($row['destination_country']); ?></td>
            <td class="crm-cell-sub"><?php echo htmlspecialchars($row['visa_category'] ?: '—'); ?></td>
            <td class="crm-cell-sub"><?php echo htmlspecialchars(substr($row['created_at'], 0, 10)); ?></td>
            <td class="crm-cell-sub"><?php echo htmlspecialchars($row['visa_consultant'] ?: '—'); ?></td>
            <td><span class="crm-status-badge <?php echo crm_status_class($row['status']); ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
            <td class="crm-cell-sub"><?php echo htmlspecialchars(substr($row['updated_at'] ?: $row['created_at'], 0, 10)); ?></td>
            <td><a href="enquiry.php?ref=<?php echo urlencode($row['enquiry_ref']); ?>" class="crm-btn crm-btn-ghost crm-btn-sm">View</a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/layout-bottom.php'; ?>
