<?php
/**
 * B2B enterprise portal brief, "Visa Checklist Library": lists the
 * checklists this partner has saved from b2b-visa-information.php.
 * Reuses the same real country_visa_pages/visa_documents/visa_categories
 * data as the public site and the customer portal's own Visa Checklists
 * module -- this table only stores which pages the partner saved, never
 * a second copy of the visa content itself.
 */
$PP_PAGE_TITLE = 'Visa Checklists';
$PP_ACTIVE_NAV = 'visa-checklists';
require __DIR__ . '/includes/partner-layout-top.php';
require_once __DIR__ . '/includes/visa-content-db.php';

$pid = partner_id();
$vicPdo = visa_content_db();

// Tenant isolation: only this partner's own saved checklists, joined
// against the shared, real visa-content tables for display.
$stmt = $pdo->prepare("SELECT bpc.id, bpc.created_at, cvp.page_slug, cvp.authority_name, cvp.processing_time_text,
        c.name AS country_name, c.flag AS country_flag, c.slug AS country_slug,
        vc.name AS category_name, vc.slug AS category_slug
    FROM b2b_partner_checklists bpc
    JOIN country_visa_pages cvp ON cvp.id = bpc.country_visa_page_id
    JOIN countries c ON c.id = cvp.country_id
    JOIN visa_categories vc ON vc.id = cvp.visa_category_id
    WHERE bpc.partner_id = ?
    ORDER BY bpc.created_at DESC");
// country_visa_pages/countries/visa_categories live in the visa-content
// database; b2b_partner_checklists lives in the shared CRM database --
// both are the same underlying SQLite file (enquiry_db()), so a single
// JOIN across them works exactly as it would across two tables in the
// same schema.
$stmt->execute([$pid]);
$checklists = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="pp-page-header">
    <div>
        <h1 class="pp-page-title">Visa Checklist Library</h1>
        <p class="pp-page-subtitle">Destination and category-specific document checklists your team has saved.</p>
    </div>
    <a href="b2b-visa-information.php" class="pp-btn pp-btn-primary"><i class="fa-solid fa-magnifying-glass"></i> Search &amp; Save a Checklist</a>
</div>

<div class="pp-card">
    <div class="pp-table-wrap">
    <table class="pp-table">
        <thead>
            <tr>
                <th>Country</th>
                <th>Visa Category</th>
                <th>Authority</th>
                <th>Processing Time</th>
                <th>Saved On</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($checklists as $cl): ?>
        <tr>
            <td class="pp-cell-name"><?php echo $cl['country_flag'] ? htmlspecialchars($cl['country_flag']) . ' ' : ''; ?><?php echo htmlspecialchars($cl['country_name']); ?></td>
            <td><?php echo htmlspecialchars($cl['category_name']); ?></td>
            <td class="pp-cell-sub"><?php echo htmlspecialchars($cl['authority_name'] ?: '—'); ?></td>
            <td class="pp-cell-sub"><?php echo htmlspecialchars($cl['processing_time_text'] ?: '—'); ?></td>
            <td class="pp-cell-sub"><?php echo htmlspecialchars(substr($cl['created_at'], 0, 10)); ?></td>
            <td>
                <a href="<?php echo htmlspecialchars(visa_category_page_url($cl['country_slug'], $cl['category_slug'])); ?>" target="_blank" rel="noopener" class="pp-filter-btn is-ghost" title="View Full Details"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                <a href="visa-checklist-pdf.php?country=<?php echo urlencode($cl['country_slug']); ?>&amp;category=<?php echo urlencode($cl['category_slug']); ?>" target="_blank" rel="noopener" class="pp-filter-btn is-ghost" title="Download PDF"><i class="fa-solid fa-file-pdf"></i></a>
                <button type="button" class="pp-filter-btn is-ghost pp-remove-checklist" data-id="<?php echo (int) $cl['id']; ?>" title="Remove"><i class="fa-solid fa-trash"></i></button>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$checklists): ?>
        <tr><td colspan="6" class="pp-empty">No checklists saved yet. Use Visa Information Search to find a destination and save its checklist here.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<script>
document.querySelectorAll('.pp-remove-checklist').forEach(function (btn) {
    btn.addEventListener('click', function () {
        if (!confirm('Remove this checklist from your library?')) { return; }
        var row = btn.closest('tr');
        var body = new URLSearchParams();
        body.set('b2b_csrf', '<?php echo b2b_csrf_token(); ?>');
        body.set('action', 'remove');
        body.set('checklist_id', btn.getAttribute('data-id'));
        fetch('b2b-checklist-save-handler.php', { method: 'POST', body: body })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res.success) { row.remove(); }
            });
    });
});
</script>

<?php require __DIR__ . '/includes/partner-layout-bottom.php'; ?>
