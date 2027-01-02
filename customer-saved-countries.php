<?php
/**
 * Saved Countries -- bookmark real destination countries for quick
 * access to their visa categories. Every category link on this page
 * points at a real, published country_visa_pages row -- a country with
 * no published categories yet still shows as saved, just with an honest
 * "No visa categories published yet" note rather than fake links.
 *
 * No hero photos: countries.image_path is empty for every country in
 * this database, so cards use a flag + gradient instead of inventing
 * one. No per-country "Updates" feed either -- there's no changelog
 * table for country content -- the Updates tab instead shows each
 * published category's real last-reviewed date, which is genuinely
 * tracked.
 */
require_once __DIR__ . '/includes/customer-saved-countries-db.php';
require_once __DIR__ . '/includes/customer-checklists-db.php';
require_once __DIR__ . '/includes/enquiry-db.php';

$CP_PAGE_TITLE = 'Saved Countries';
$CP_ACTIVE_NAV = 'saved';
$CP_BREADCRUMB = [['label' => 'Saved Countries']];
require_once __DIR__ . '/includes/customer-portal-top.php';

$customerId = (int) $cpCustomer['id'];

// Re-assigns $pdo to the same underlying connection, but these calls are
// what actually run each module's migration -- requiring the files above
// only defines the functions.
$pdo = customer_saved_countries_db();
customer_checklist_db();

$search = trim((string) ($_GET['q'] ?? ''));
$saved = customer_saved_countries_list($pdo, $customerId);
if ($search !== '') {
    $saved = array_values(array_filter($saved, fn($c) => stripos($c['name'], $search) !== false));
}
$availableToSave = customer_countries_available_to_save($pdo, $customerId);

$totalCategories = 0;
foreach (customer_saved_countries_list($pdo, $customerId) as $c) {
    $totalCategories += count(customer_country_categories($pdo, (int) $c['country_id']));
}
$checklistCount = customer_saved_countries_checklist_count($pdo, $customerId);

$requestedCountryId = filter_input(INPUT_GET, 'country_id', FILTER_VALIDATE_INT);
$selected = null;
$fullSavedList = customer_saved_countries_list($pdo, $customerId);
if ($fullSavedList) {
    foreach ($fullSavedList as $c) {
        if ($requestedCountryId && (int) $c['country_id'] === $requestedCountryId) { $selected = $c; break; }
    }
    if (!$selected) { $selected = $fullSavedList[0]; }
}
if ($selected) {
    $selectedDetails = customer_country_details($pdo, (int) $selected['country_id']);
    $selectedCategories = customer_country_categories_detailed($pdo, (int) $selected['country_id']);
}

$viewMode = ($_GET['view'] ?? 'grid') === 'list' ? 'list' : 'grid';
?>
<div class="cp-page-head">
    <div>
        <h1>Saved Countries</h1>
        <p>Your preferred travel destinations for quick access to visa information, checklists and updates.</p>
    </div>
    <button type="button" class="cp-btn cp-btn-primary" id="addCountryBtn"><i class="fa-solid fa-plus"></i> Add Country</button>
</div>

<div class="cp-summary-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));">
    <div class="cp-summary-card" style="cursor:default;"><div class="cp-summary-icon"><i class="fa-solid fa-bookmark"></i></div><div><div class="cp-summary-count"><?php echo count($fullSavedList); ?></div><div class="cp-summary-label">Saved Countries</div></div></div>
    <div class="cp-summary-card" style="cursor:default;"><div class="cp-summary-icon"><i class="fa-solid fa-layer-group"></i></div><div><div class="cp-summary-count"><?php echo $totalCategories; ?></div><div class="cp-summary-label">Available Visa Categories</div></div></div>
    <div class="cp-summary-card" style="cursor:default;"><div class="cp-summary-icon"><i class="fa-solid fa-clipboard-check"></i></div><div><div class="cp-summary-count"><?php echo $checklistCount; ?></div><div class="cp-summary-label">Checklists Created</div></div></div>
</div>

<div class="cp-card" id="addCountryCard" style="display:none;">
    <div class="cp-card-head"><h2>Save a Country</h2></div>
    <form id="saveCountryForm" method="post" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <select name="country_id" id="countrySelect" class="cp-form-input" style="max-width:280px;" required>
            <option value="">Select country</option>
            <?php foreach ($availableToSave as $c): ?>
            <option value="<?php echo (int) $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="cp-btn cp-btn-primary"><i class="fa-solid fa-bookmark"></i> Save</button>
        <button type="button" class="cp-btn cp-btn-secondary" id="cancelAddCountryBtn">Cancel</button>
    </form>
    <div class="cp-form-banner" id="saveCountryBanner"></div>
</div>

<?php if (!$fullSavedList): ?>
<div class="cp-card"><div class="cp-empty"><i class="fa-solid fa-bookmark"></i>No saved countries yet. Save one above to get started.</div></div>
<?php else: ?>
<div class="cp-card" style="padding:14px 20px;">
    <form method="get" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
        <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search saved countries..." class="cp-form-input" style="flex:1;min-width:200px;">
        <button type="submit" class="cp-btn cp-btn-secondary"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
        <?php if ($search): ?><a href="customer-saved-countries.php" class="cp-btn cp-btn-secondary">Clear</a><?php endif; ?>
        <div style="margin-left:auto;display:flex;gap:4px;">
            <a href="?view=grid<?php echo $search ? '&q=' . urlencode($search) : ''; ?>" class="cp-icon-btn <?php echo $viewMode === 'grid' ? 'is-active' : ''; ?>" title="Grid view"><i class="fa-solid fa-grip"></i></a>
            <a href="?view=list<?php echo $search ? '&q=' . urlencode($search) : ''; ?>" class="cp-icon-btn <?php echo $viewMode === 'list' ? 'is-active' : ''; ?>" title="List view"><i class="fa-solid fa-list"></i></a>
        </div>
    </form>
</div>

<div class="cp-split-layout cp-split-layout-saved">
    <div class="cp-saved-country-grid <?php echo $viewMode === 'list' ? 'is-list' : ''; ?>">
        <?php if (!$saved): ?>
        <div class="cp-card"><div class="cp-empty"><i class="fa-solid fa-magnifying-glass"></i>No saved countries match "<?php echo htmlspecialchars($search); ?>".</div></div>
        <?php endif; ?>
        <?php foreach ($saved as $c): $flag = crm_country_flag($pdo, $c['name']); $catCount = count(customer_country_categories($pdo, (int) $c['country_id'])); ?>
        <a href="?country_id=<?php echo (int) $c['country_id']; ?><?php echo $viewMode === 'list' ? '&view=list' : ''; ?><?php echo $search ? '&q=' . urlencode($search) : ''; ?>" class="cp-saved-country-card <?php echo $selected && (int) $selected['country_id'] === (int) $c['country_id'] ? 'is-selected' : ''; ?>">
            <div class="cp-saved-country-card-banner"><?php echo $flag ? $flag : '<i class="fa-solid fa-earth-americas"></i>'; ?></div>
            <div class="cp-saved-country-card-body">
                <div class="cp-saved-country-card-title"><?php echo htmlspecialchars($c['name']); ?></div>
                <div class="cp-form-hint"><?php echo $catCount; ?> Visa Categor<?php echo $catCount === 1 ? 'y' : 'ies'; ?></div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <div class="cp-split-detail">
        <?php if ($selected): $selFlag = crm_country_flag($pdo, $selected['name']); ?>
        <div class="cp-card">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;">
                <div style="display:flex;gap:12px;align-items:center;">
                    <div class="cp-flag-badge" style="width:54px;height:54px;font-size:26px;"><?php echo $selFlag ? $selFlag : '<i class="fa-solid fa-earth-americas"></i>'; ?></div>
                    <div>
                        <h2 style="margin:0 0 3px;font-size:19px;font-family:'Playfair Display',Georgia,serif;color:var(--theme);"><?php echo htmlspecialchars($selected['name']); ?></h2>
                        <div class="cp-form-hint">Saved on <?php echo htmlspecialchars(gmdate('d M Y', strtotime($selected['created_at']))); ?></div>
                    </div>
                </div>
                <button type="button" class="cp-btn cp-btn-secondary unsave-country-btn" data-country-id="<?php echo (int) $selected['country_id']; ?>"><i class="fa-solid fa-bookmark"></i> Saved</button>
            </div>
        </div>

        <div class="cp-card" style="padding-bottom:0;">
            <div class="cp-detail-tabs">
                <button type="button" class="cp-detail-tab is-active" data-panel-tab="overview">Overview</button>
                <button type="button" class="cp-detail-tab" data-panel-tab="categories">Visa Categories (<?php echo count($selectedCategories); ?>)</button>
                <button type="button" class="cp-detail-tab" data-panel-tab="requirements">Visa Requirements</button>
                <button type="button" class="cp-detail-tab" data-panel-tab="updates">Updates</button>
            </div>

            <div class="cp-detail-tab-panel is-active" data-panel-content="overview" style="padding:20px 4px;">
                <?php if ($selectedDetails): ?>
                <div class="cp-profile-section-title" style="font-size:14px;">About <?php echo htmlspecialchars($selected['name']); ?></div>
                <p style="font-size:13px;color:var(--text);margin:6px 0 16px;">
                    <?php echo htmlspecialchars($selectedDetails['name']); ?><?php echo $selectedDetails['region'] ? ', located in ' . htmlspecialchars($selectedDetails['region']) . ($selectedDetails['sub_region'] ? ' (' . htmlspecialchars($selectedDetails['sub_region']) . ')' : '') : ''; ?>.
                </p>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;font-size:13px;">
                    <?php if ($selectedDetails['capital']): ?><div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;"><i class="fa-solid fa-city" style="color:var(--brand-gold);margin-right:4px;"></i>Capital</div><strong><?php echo htmlspecialchars($selectedDetails['capital']); ?></strong></div><?php endif; ?>
                    <?php if ($selectedDetails['currency']): ?><div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;"><i class="fa-solid fa-coins" style="color:var(--brand-gold);margin-right:4px;"></i>Currency</div><strong><?php echo htmlspecialchars($selectedDetails['currency']); ?><?php echo $selectedDetails['currency_code'] ? ' (' . htmlspecialchars($selectedDetails['currency_code']) . ')' : ''; ?></strong></div><?php endif; ?>
                    <?php if ($selectedDetails['region']): ?><div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;"><i class="fa-solid fa-earth-americas" style="color:var(--brand-gold);margin-right:4px;"></i>Region</div><strong><?php echo htmlspecialchars($selectedDetails['region']); ?></strong></div><?php endif; ?>
                </div>
                <?php endif; ?>

                <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border);">
                    <div class="cp-profile-section-title" style="font-size:14px;">Visa Categories</div>
                    <?php if (!$selectedCategories): ?>
                    <div class="cp-form-hint" style="margin-top:8px;">No visa categories published yet for this country.</div>
                    <?php else: ?>
                    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:10px;">
                        <?php foreach ($selectedCategories as $cat): ?>
                        <a href="<?php echo htmlspecialchars($cat['country_slug'] . '/' . $cat['category_slug']); ?>" class="cp-status-pill cp-status-open" style="text-decoration:none;"><?php echo htmlspecialchars($cat['category_name']); ?></a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="cp-detail-tab-panel" data-panel-content="categories" style="padding:20px 4px;">
                <?php if (!$selectedCategories): ?>
                <div class="cp-empty" style="padding:24px 12px;"><i class="fa-solid fa-layer-group"></i>No visa categories published yet for this country.</div>
                <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:10px;">
                    <?php foreach ($selectedCategories as $cat): ?>
                    <a href="<?php echo htmlspecialchars($cat['country_slug'] . '/' . $cat['category_slug']); ?>" class="cp-card" style="display:flex;justify-content:space-between;align-items:center;text-decoration:none;color:inherit;margin-bottom:0;">
                        <div>
                            <div style="font-weight:700;font-size:13.5px;color:var(--header);"><?php echo htmlspecialchars($cat['category_name']); ?></div>
                            <div class="cp-form-hint"><?php echo htmlspecialchars(visa_field_or_fallback($cat['processing_time_text'])); ?></div>
                        </div>
                        <i class="fa-solid fa-chevron-right" style="color:var(--text);"></i>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="cp-detail-tab-panel" data-panel-content="requirements" style="padding:20px 4px;">
                <?php if (!$selectedCategories): ?>
                <div class="cp-empty" style="padding:24px 12px;"><i class="fa-solid fa-circle-info"></i>No visa categories published yet for this country.</div>
                <?php else: ?>
                <div class="cp-table-wrap">
                <table class="cp-table">
                    <thead><tr><th>Visa Category</th><th>Processing Time</th><th>Government Fee</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($selectedCategories as $cat): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($cat['category_name']); ?></td>
                        <td><?php echo htmlspecialchars(visa_field_or_fallback($cat['processing_time_text'])); ?></td>
                        <td><?php echo htmlspecialchars(visa_field_or_fallback($cat['government_fee_text'])); ?></td>
                        <td><a href="<?php echo htmlspecialchars($cat['country_slug'] . '/' . $cat['category_slug']); ?>" class="cp-row-link">View &rarr;</a></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <?php endif; ?>
            </div>

            <div class="cp-detail-tab-panel" data-panel-content="updates" style="padding:20px 4px;">
                <?php if (!$selectedCategories): ?>
                <div class="cp-empty" style="padding:24px 12px;"><i class="fa-solid fa-clock-rotate-left"></i>No published content to show updates for yet.</div>
                <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:14px;">
                    <?php foreach ($selectedCategories as $cat): ?>
                    <div style="display:flex;gap:10px;align-items:flex-start;">
                        <i class="fa-solid fa-circle-check" style="color:var(--brand-gold);margin-top:3px;font-size:12px;"></i>
                        <div>
                            <div style="font-size:12.5px;font-weight:600;color:var(--header);"><?php echo htmlspecialchars($cat['category_name']); ?> content last reviewed</div>
                            <div style="font-size:11.5px;color:var(--text);margin-top:2px;"><?php echo $cat['last_reviewed_date'] ? htmlspecialchars(gmdate('d M Y', strtotime($cat['last_reviewed_date']))) : htmlspecialchars(gmdate('d M Y', strtotime($cat['updated_at']))); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="cp-card" style="display:flex;flex-wrap:wrap;gap:10px;">
            <a href="customer-checklists.php" class="cp-btn cp-btn-primary"><i class="fa-solid fa-clipboard-check"></i> Create Checklist</a>
            <a href="contact?destination=<?php echo urlencode($selected['name']); ?>" class="cp-btn cp-btn-secondary"><i class="fa-solid fa-paper-plane"></i> Start Enquiry</a>
            <a href="<?php echo htmlspecialchars($site_whatsapp_url); ?>" target="_blank" rel="noopener" class="cp-btn cp-btn-secondary"><i class="fa-brands fa-whatsapp"></i> Chat on WhatsApp</a>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<script>
var addBtn = document.getElementById('addCountryBtn');
var addCard = document.getElementById('addCountryCard');
addBtn.addEventListener('click', function () { addCard.style.display = 'block'; addBtn.style.display = 'none'; });
document.getElementById('cancelAddCountryBtn').addEventListener('click', function () { addCard.style.display = 'none'; addBtn.style.display = 'inline-flex'; });

document.getElementById('saveCountryForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var banner = document.getElementById('saveCountryBanner');
    fetch('customer-saved-country-toggle-handler.php', { method: 'POST', body: new FormData(this) })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.success) {
                window.location.reload();
            } else {
                banner.className = 'cp-form-banner is-error';
                banner.textContent = data.message;
                banner.style.display = 'block';
            }
        });
});

document.querySelectorAll('.unsave-country-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        if (!confirm('Remove this saved country?')) { return; }
        var fd = new FormData();
        fd.append('country_id', btn.dataset.countryId);
        fd.append('action', 'unsave');
        var csrfMeta = document.querySelector('meta[name="customer-csrf-token"]');
        if (csrfMeta) { fd.append('customer_csrf', csrfMeta.content); }
        fetch('customer-saved-country-toggle-handler.php', { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (data) { if (data.success) { window.location.href = 'customer-saved-countries.php'; } });
    });
});

(function () {
    var tabs = document.querySelectorAll('.cp-detail-tab');
    var panels = document.querySelectorAll('.cp-detail-tab-panel');
    tabs.forEach(function (t) {
        t.addEventListener('click', function () {
            tabs.forEach(function (x) { x.classList.toggle('is-active', x === t); });
            panels.forEach(function (p) { p.classList.toggle('is-active', p.dataset.panelContent === t.dataset.panelTab); });
        });
    });
})();
</script>

<?php require_once __DIR__ . '/includes/customer-portal-bottom.php'; ?>
