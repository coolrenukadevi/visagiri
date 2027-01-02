<?php
/**
 * Single checklist detail -- real document items for this checklist's
 * country/visa-category (includes/customer-checklists-db.php), each
 * with a toggle for "I have this ready", plus the real published
 * content for that same country+category (eligibility, application
 * process steps, processing time/fee/validity, FAQs) shown as tabs --
 * all sourced from the same content tables the public country pages
 * use, never invented for this view. Ownership is checked before the
 * shared portal shell renders any HTML, same pattern as
 * customer-enquiry-detail.php, so a bad/foreign ?id= gets a real 404
 * status rather than a 200 with a "not found" message inside it.
 */
require_once __DIR__ . '/includes/customer-checklists-db.php';
require_once __DIR__ . '/includes/customer-auth.php';
require_once __DIR__ . '/includes/enquiry-db.php';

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

$page = customer_checklist_page($pdo, $pageId);
$processSteps = customer_checklist_process_steps($pdo, $pageId);
$faqs = customer_checklist_faqs($pdo, $pageId);
$flag = crm_country_flag($pdo, $checklist['country_name']);

$byCategory = [];
foreach ($items as $item) {
    $byCategory[$item['category']][] = $item;
}
$categoryOrder = ['Basic Documents', 'Financial Documents', 'Travel Documents', 'Supporting Documents'];
$levelLabels = ['mandatory' => 'Mandatory', 'conditional' => 'Conditional', 'recommended' => 'Recommended'];
$levelPillClass = ['mandatory' => 'cp-status-refused', 'conditional' => 'cp-status-open', 'recommended' => 'cp-status-progress'];

$enquiryUrl = 'contact?destination=' . urlencode($checklist['country_name']) . '&visa=' . urlencode($checklist['category_name']);
?>
<div class="cp-page-head">
    <div style="display:flex;gap:14px;align-items:center;">
        <div class="cp-flag-badge"><?php echo $flag ? $flag : '<i class="fa-solid fa-earth-americas"></i>'; ?></div>
        <div>
            <h1><?php echo htmlspecialchars($checklist['country_name']); ?> &ndash; <?php echo htmlspecialchars($checklist['category_name']); ?></h1>
            <p>Check off each document as you gather it. This is your personal tracker, separate from any document you've uploaded to an enquiry.</p>
        </div>
    </div>
</div>

<?php if ($page && ($page['authority_name'] || $page['application_centre'])): ?>
<div class="cp-card" style="padding:14px 20px;">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;font-size:13px;">
        <?php if ($page['authority_name']): ?>
        <div><i class="fa-solid fa-building-columns" style="color:var(--brand-gold);margin-right:6px;"></i><span style="color:var(--text);">Application Authority:</span> <strong><?php echo htmlspecialchars($page['authority_name']); ?></strong></div>
        <?php endif; ?>
        <?php if ($page['application_centre']): ?>
        <div><i class="fa-solid fa-location-dot" style="color:var(--brand-gold);margin-right:6px;"></i><span style="color:var(--text);">Application Centre:</span> <strong><?php echo htmlspecialchars($page['application_centre']); ?></strong></div>
        <?php endif; ?>
        <?php if ($page['processing_time_text']): ?>
        <div><i class="fa-solid fa-clock" style="color:var(--brand-gold);margin-right:6px;"></i><span style="color:var(--text);">Processing Time:</span> <strong><?php echo htmlspecialchars($page['processing_time_text']); ?></strong></div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<div class="cp-card" style="padding-bottom:0;">
    <div class="cp-detail-tabs">
        <button type="button" class="cp-detail-tab is-active" data-panel-tab="checklist">Checklist</button>
        <button type="button" class="cp-detail-tab" data-panel-tab="requirements">Visa Requirements</button>
        <button type="button" class="cp-detail-tab" data-panel-tab="process">Application Process</button>
        <button type="button" class="cp-detail-tab" data-panel-tab="timing">Processing Time</button>
        <button type="button" class="cp-detail-tab" data-panel-tab="faqs">FAQs<?php echo $faqs ? ' (' . count($faqs) . ')' : ''; ?></button>
    </div>

    <div class="cp-detail-tab-panel is-active" data-panel-content="checklist" style="padding:20px 4px;">
        <div style="display:flex;align-items:center;gap:16px;margin-bottom:18px;">
            <div style="flex:1;height:10px;border-radius:6px;background:var(--border);overflow:hidden;">
                <div style="height:100%;width:<?php echo $pct; ?>%;background:var(--brand-gold);transition:width 0.2s ease;" id="progressFill"></div>
            </div>
            <div style="font-size:13px;font-weight:700;color:var(--header);white-space:nowrap;" id="progressText">Documents Ready: <?php echo $progress['obtained']; ?>/<?php echo $progress['total']; ?> (<?php echo $pct; ?>%)</div>
        </div>

        <?php foreach ($categoryOrder as $cat): ?>
        <?php if (empty($byCategory[$cat])) continue; ?>
        <div style="margin-bottom:22px;">
            <div style="font-weight:700;font-size:13px;color:var(--theme);margin-bottom:8px;"><?php echo htmlspecialchars($cat); ?></div>
            <div class="cp-table-wrap">
            <table class="cp-table">
                <thead><tr><th>Document Requirement</th><th>Requirement</th><th>Copy</th><th>No. of Copies</th><th>Your Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($byCategory[$cat] as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['label']); ?></td>
                    <td><span class="cp-status-pill <?php echo $levelPillClass[$item['requirement_level']] ?? 'cp-status-open'; ?>"><?php echo htmlspecialchars($levelLabels[$item['requirement_level']] ?? ucfirst($item['requirement_level'])); ?></span></td>
                    <td><?php echo $item['copy_requirement'] ? htmlspecialchars($item['copy_requirement']) : '&mdash;'; ?></td>
                    <td><?php echo (int) ($item['number_of_copies'] ?: 1); ?></td>
                    <td class="checklist-status-cell"><span class="cp-status-pill <?php echo $item['my_status'] === 'obtained' ? 'cp-status-approved' : 'cp-status-open'; ?>"><?php echo $item['my_status'] === 'obtained' ? 'Ready' : 'Pending'; ?></span></td>
                    <td>
                        <label style="cursor:pointer;">
                            <input type="checkbox" class="checklist-item-toggle" data-item-id="<?php echo (int) $item['id']; ?>" <?php echo $item['my_status'] === 'obtained' ? 'checked' : ''; ?> style="width:17px;height:17px;accent-color:var(--brand-gold);vertical-align:middle;">
                        </label>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="cp-detail-tab-panel" data-panel-content="requirements" style="padding:20px 4px;">
        <?php if ($page && $page['eligibility_html']): ?>
        <div class="vcp-prose"><?php echo $page['eligibility_html']; ?></div>
        <?php else: ?>
        <div class="cp-empty" style="padding:24px 12px;"><i class="fa-solid fa-circle-info"></i>Eligibility details for this visa haven't been published yet.</div>
        <?php endif; ?>
    </div>

    <div class="cp-detail-tab-panel" data-panel-content="process" style="padding:20px 4px;">
        <?php if ($processSteps): ?>
        <div style="display:flex;flex-direction:column;gap:16px;">
            <?php foreach ($processSteps as $step): ?>
            <div style="display:flex;gap:14px;">
                <div style="width:30px;height:30px;border-radius:50%;background:var(--theme);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0;"><?php echo (int) $step['step_number']; ?></div>
                <div>
                    <div style="font-weight:700;font-size:13.5px;color:var(--header);"><?php echo htmlspecialchars($step['title']); ?></div>
                    <div style="font-size:12.5px;color:var(--text);margin-top:3px;"><?php echo htmlspecialchars($step['description']); ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="cp-empty" style="padding:24px 12px;"><i class="fa-solid fa-list-check"></i>Application process steps for this visa haven't been published yet.</div>
        <?php endif; ?>
    </div>

    <div class="cp-detail-tab-panel" data-panel-content="timing" style="padding:20px 4px;">
        <?php if ($page): ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:18px;font-size:13px;">
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Processing Time</div><strong><?php echo htmlspecialchars(visa_field_or_fallback($page['processing_time_text'])); ?></strong></div>
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Validity</div><strong><?php echo htmlspecialchars(visa_field_or_fallback($page['validity_text'])); ?></strong></div>
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Government Fee</div><strong><?php echo htmlspecialchars(visa_field_or_fallback($page['government_fee_text'])); ?></strong></div>
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Typical Stay</div><strong><?php echo htmlspecialchars(visa_field_or_fallback($page['typical_stay'])); ?></strong></div>
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Entry Type</div><strong><?php echo htmlspecialchars(visa_field_or_fallback($page['entry_type'])); ?></strong></div>
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Application Method</div><strong><?php echo htmlspecialchars(visa_field_or_fallback($page['application_method'])); ?></strong></div>
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Biometrics Required</div><strong><?php echo htmlspecialchars($page['biometric_required'] ? 'Yes' : 'No'); ?></strong></div>
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Interview Required</div><strong><?php echo htmlspecialchars($page['interview_required'] ? 'Yes' : 'No'); ?></strong></div>
        </div>
        <?php else: ?>
        <div class="cp-empty" style="padding:24px 12px;"><i class="fa-solid fa-clock"></i>Processing details for this visa haven't been published yet.</div>
        <?php endif; ?>
    </div>

    <div class="cp-detail-tab-panel" data-panel-content="faqs" style="padding:20px 4px;">
        <?php if ($faqs): ?>
        <div style="display:flex;flex-direction:column;gap:14px;">
            <?php foreach ($faqs as $faq): ?>
            <div style="border-bottom:1px solid var(--border);padding-bottom:14px;">
                <div style="font-weight:700;font-size:13.5px;color:var(--header);margin-bottom:5px;"><i class="fa-solid fa-circle-question" style="color:var(--brand-gold);margin-right:6px;"></i><?php echo htmlspecialchars($faq['question']); ?></div>
                <div style="font-size:12.5px;color:var(--text);"><?php echo htmlspecialchars($faq['answer']); ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="cp-empty" style="padding:24px 12px;"><i class="fa-solid fa-circle-question"></i>No FAQs published yet for this visa.</div>
        <?php endif; ?>
    </div>
</div>

<div class="cp-card" style="display:flex;flex-wrap:wrap;gap:10px;">
    <a href="<?php echo htmlspecialchars($enquiryUrl); ?>" class="cp-btn cp-btn-primary"><i class="fa-solid fa-paper-plane"></i> Enquire for <?php echo htmlspecialchars($checklist['country_name']); ?> Visa</a>
    <a href="<?php echo htmlspecialchars($site_whatsapp_url); ?>" target="_blank" rel="noopener" class="cp-btn cp-btn-secondary"><i class="fa-brands fa-whatsapp"></i> Chat on WhatsApp</a>
    <button type="button" class="cp-btn cp-btn-secondary" id="removeChecklistBtn" style="margin-left:auto;color:#b42318;"><i class="fa-solid fa-trash"></i> Remove Checklist</button>
</div>

<script>
(function () {
    var checklistId = <?php echo (int) $checklist['id']; ?>;
    var csrfMeta = document.querySelector('meta[name="customer-csrf-token"]');
    var total = <?php echo $progress['total']; ?>;

    var tabs = document.querySelectorAll('.cp-detail-tab');
    var panels = document.querySelectorAll('.cp-detail-tab-panel');
    tabs.forEach(function (t) {
        t.addEventListener('click', function () {
            tabs.forEach(function (x) { x.classList.toggle('is-active', x === t); });
            panels.forEach(function (p) { p.classList.toggle('is-active', p.dataset.panelContent === t.dataset.panelTab); });
        });
    });

    document.querySelectorAll('.checklist-item-toggle').forEach(function (cb) {
        cb.addEventListener('change', function () {
            var row = cb.closest('tr');
            var statusPill = row.querySelector('.checklist-status-cell .cp-status-pill');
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
                    statusPill.textContent = cb.checked ? 'Ready' : 'Pending';
                    statusPill.className = 'cp-status-pill ' + (cb.checked ? 'cp-status-approved' : 'cp-status-open');
                    var obtained = document.querySelectorAll('.checklist-item-toggle:checked').length;
                    var pct = total > 0 ? Math.round(obtained / total * 100) : 0;
                    document.getElementById('progressText').textContent = 'Documents Ready: ' + obtained + '/' + total + ' (' + pct + '%)';
                    document.getElementById('progressFill').style.width = pct + '%';
                })
                .catch(function () {
                    cb.disabled = false;
                    cb.checked = !cb.checked;
                });
        });
    });

    var removeBtn = document.getElementById('removeChecklistBtn');
    removeBtn.addEventListener('click', function () {
        if (!confirm('Remove this checklist? Your progress on it will be lost.')) { return; }
        var fd = new FormData();
        fd.append('checklist_id', checklistId);
        if (csrfMeta) { fd.append('customer_csrf', csrfMeta.content); }
        removeBtn.disabled = true;
        fetch('customer-checklist-delete-handler.php', { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success) { window.location.href = 'customer-checklists.php'; }
                else { removeBtn.disabled = false; }
            })
            .catch(function () { removeBtn.disabled = false; });
    });
})();
</script>

<?php require_once __DIR__ . '/includes/customer-portal-bottom.php'; ?>
