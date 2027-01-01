<?php
/**
 * Single checklist detail -- real document items for this checklist's
 * country/visa-category (includes/customer-checklists-db.php), each
 * with a toggle for "I have this ready". Ownership is checked before
 * the shared portal shell renders any HTML, same pattern as
 * customer-enquiry-detail.php, so a bad/foreign ?id= gets a real 404
 * status rather than a 200 with a "not found" message inside it.
 */
require_once __DIR__ . '/includes/customer-checklists-db.php';
require_once __DIR__ . '/includes/customer-auth.php';

customer_require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$customerId = customer_session_id();
$pdo = customer_checklist_db();
$checklist = $id ? customer_checklist_find($pdo, $id, $customerId) : null;

if (!$checklist) {
    http_response_code(404);
    $CP_PAGE_TITLE = 'Not Found';
    require_once __DIR__ . '/includes/customer-portal-top.php';
    ?>
    <div class="cp-page-head"><div><h1>Not Found</h1><p>This checklist doesn't exist or isn't linked to your account.</p></div></div>
    <a href="customer-checklists.php" class="cp-btn cp-btn-secondary">&larr; Back to Visa Checklists</a>
    <?php
    require_once __DIR__ . '/includes/customer-portal-bottom.php';
    exit;
}

$CP_PAGE_TITLE = $checklist['country_name'] . ' ' . $checklist['category_name'];
$CP_ACTIVE_NAV = 'checklists';
$CP_BREADCRUMB = [['label' => 'Visa Checklists', 'href' => 'customer-checklists.php'], ['label' => $checklist['country_name'] . ' ' . $checklist['category_name']]];
require_once __DIR__ . '/includes/customer-portal-top.php';

$pageId = (int) $checklist['country_visa_page_id'];
$items = customer_checklist_items($pdo, (int) $checklist['id'], $pageId);
$progress = customer_checklist_progress($pdo, (int) $checklist['id'], $pageId);
$pct = $progress['total'] > 0 ? round($progress['obtained'] / $progress['total'] * 100) : 0;

$byCategory = [];
foreach ($items as $item) {
    $byCategory[$item['category']][] = $item;
}
$categoryOrder = ['Basic Documents', 'Financial Documents', 'Travel Documents', 'Supporting Documents'];
$levelLabels = ['mandatory' => 'Mandatory', 'conditional' => 'Conditional', 'recommended' => 'Recommended'];
?>
<div class="cp-page-head">
    <div>
        <h1><?php echo htmlspecialchars($checklist['country_name']); ?> &ndash; <?php echo htmlspecialchars($checklist['category_name']); ?></h1>
        <p>Check off each document as you gather it. This is your personal tracker, separate from any document you've uploaded to an enquiry.</p>
    </div>
</div>

<div class="cp-card">
    <div style="display:flex;align-items:center;gap:16px;margin-bottom:6px;">
        <div style="flex:1;height:10px;border-radius:6px;background:var(--border);overflow:hidden;">
            <div style="height:100%;width:<?php echo $pct; ?>%;background:var(--brand-gold);transition:width 0.2s ease;" id="progressFill"></div>
        </div>
        <div style="font-size:13px;font-weight:700;color:var(--header);white-space:nowrap;" id="progressText"><?php echo $progress['obtained']; ?> of <?php echo $progress['total']; ?> ready</div>
    </div>
</div>

<?php foreach ($categoryOrder as $cat): ?>
<?php if (empty($byCategory[$cat])) continue; ?>
<div class="cp-card">
    <div class="cp-card-head"><h2><?php echo htmlspecialchars($cat); ?></h2></div>
    <div style="display:flex;flex-direction:column;gap:2px;">
        <?php foreach ($byCategory[$cat] as $item): ?>
        <label style="display:flex;align-items:center;gap:12px;padding:10px 4px;border-bottom:1px solid var(--border);cursor:pointer;">
            <input type="checkbox" class="checklist-item-toggle" data-item-id="<?php echo (int) $item['id']; ?>" <?php echo $item['my_status'] === 'obtained' ? 'checked' : ''; ?> style="width:18px;height:18px;accent-color:var(--brand-gold);flex-shrink:0;">
            <span style="flex:1;font-size:13.5px;color:var(--header);<?php echo $item['my_status'] === 'obtained' ? 'text-decoration:line-through;color:var(--text);' : ''; ?>"><?php echo htmlspecialchars($item['label']); ?></span>
            <span style="font-size:11px;color:var(--text);"><?php echo htmlspecialchars($levelLabels[$item['requirement_level']] ?? ucfirst($item['requirement_level'])); ?></span>
        </label>
        <?php endforeach; ?>
    </div>
</div>
<?php endforeach; ?>

<script>
(function () {
    var checklistId = <?php echo (int) $checklist['id']; ?>;
    var csrfMeta = document.querySelector('meta[name="customer-csrf-token"]');
    var total = <?php echo $progress['total']; ?>;

    document.querySelectorAll('.checklist-item-toggle').forEach(function (cb) {
        cb.addEventListener('change', function () {
            var label = cb.closest('label').querySelector('span');
            var fd = new FormData();
            fd.append('checklist_id', checklistId);
            fd.append('item_id', cb.dataset.itemId);
            fd.append('status', cb.checked ? 'obtained' : 'pending');
            if (csrfMeta) { fd.append('customer_csrf', csrfMeta.content); }
            cb.disabled = true;
            fetch('customer-checklist-toggle-handler.php', { method: 'POST', body: fd })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    cb.disabled = false;
                    if (!data.success) {
                        cb.checked = !cb.checked;
                        return;
                    }
                    label.style.textDecoration = cb.checked ? 'line-through' : 'none';
                    label.style.color = cb.checked ? 'var(--text)' : 'var(--header)';
                    var obtained = document.querySelectorAll('.checklist-item-toggle:checked').length;
                    document.getElementById('progressText').textContent = obtained + ' of ' + total + ' ready';
                    document.getElementById('progressFill').style.width = (total > 0 ? Math.round(obtained / total * 100) : 0) + '%';
                })
                .catch(function () {
                    cb.disabled = false;
                    cb.checked = !cb.checked;
                });
        });
    });
})();
</script>

<?php require_once __DIR__ . '/includes/customer-portal-bottom.php'; ?>
