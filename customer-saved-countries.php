<?php
/**
 * Saved Countries -- bookmark real destination countries for quick
 * access to their visa categories. Every category link on this page
 * points at a real, published country_visa_pages row -- a country with
 * no published categories yet still shows as saved, just with an honest
 * "No visa categories published yet" note rather than fake links.
 */
require_once __DIR__ . '/includes/customer-saved-countries-db.php';

$CP_PAGE_TITLE = 'Saved Countries';
$CP_ACTIVE_NAV = 'saved';
$CP_BREADCRUMB = [['label' => 'Saved Countries']];
require_once __DIR__ . '/includes/customer-portal-top.php';

$customerId = (int) $cpCustomer['id'];

// Re-assigns $pdo to the same underlying connection, but this call is
// what actually runs the customer_saved_countries migration -- requiring
// the file above only defines the functions.
$pdo = customer_saved_countries_db();

$saved = customer_saved_countries_list($pdo, $customerId);
$availableToSave = customer_countries_available_to_save($pdo, $customerId);
?>
<div class="cp-page-head">
    <div>
        <h1>Saved Countries</h1>
        <p>Bookmark destinations you're considering, and jump straight to their visa requirements.</p>
    </div>
    <button type="button" class="cp-btn cp-btn-primary" id="addCountryBtn"><i class="fa-solid fa-plus"></i> Save a Country</button>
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

<?php if (!$saved): ?>
<div class="cp-card"><div class="cp-empty"><i class="fa-solid fa-bookmark"></i>No saved countries yet. Save one above to get started.</div></div>
<?php else: ?>
<div class="cp-form-grid" id="savedCountriesGrid">
    <?php foreach ($saved as $c): ?>
    <?php $categories = customer_country_categories($pdo, (int) $c['country_id']); ?>
    <div class="cp-card" data-country-id="<?php echo (int) $c['country_id']; ?>">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;">
            <div class="cp-profile-section-title" style="font-size:15px;"><?php echo htmlspecialchars($c['name']); ?></div>
            <button type="button" class="cp-icon-btn unsave-country-btn" data-country-id="<?php echo (int) $c['country_id']; ?>" title="Remove" style="cursor:pointer;"><i class="fa-solid fa-trash"></i></button>
        </div>
        <?php if (!$categories): ?>
        <div class="cp-form-hint">No visa categories published yet.</div>
        <?php else: ?>
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px;">
            <?php foreach ($categories as $cat): ?>
            <a href="<?php echo htmlspecialchars($cat['country_slug'] . '/' . $cat['category_slug']); ?>" class="cp-status-pill cp-status-open" style="text-decoration:none;"><?php echo htmlspecialchars($cat['category_name']); ?></a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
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
            .then(function (data) { if (data.success) { window.location.reload(); } });
    });
});
</script>

<?php require_once __DIR__ . '/includes/customer-portal-bottom.php'; ?>
