<?php
/**
 * Visa Checklists -- lets a customer create a personal checklist for
 * any real country+visa-category combination with configured documents
 * (includes/customer-checklists-db.php), and see all their checklists
 * with real progress. Separate from the per-enquiry document upload in
 * customer-enquiry-detail.php -- this is a personal "have I got this
 * yet" tracker, not the actual submission.
 */
require_once __DIR__ . '/includes/customer-checklists-db.php';

$CP_PAGE_TITLE = 'Visa Checklists';
$CP_ACTIVE_NAV = 'checklists';
$CP_BREADCRUMB = [['label' => 'Visa Checklists']];
require_once __DIR__ . '/includes/customer-portal-top.php';

$customerId = (int) $cpCustomer['id'];

// Re-assigns $pdo to the same underlying connection, but this call is
// what actually runs the customer_checklists/customer_checklist_item_status
// migration -- requiring the file above only defines the functions.
$pdo = customer_checklist_db();

$checklists = customer_checklist_list($pdo, $customerId);
$progressByChecklist = [];
foreach ($checklists as $cl) {
    $progressByChecklist[$cl['id']] = customer_checklist_progress($pdo, (int) $cl['id'], (int) $cl['country_visa_page_id']);
}

$availablePages = customer_checklist_available_pages($pdo);
$byCountry = [];
foreach ($availablePages as $p) {
    $byCountry[$p['country_name']][] = ['id' => $p['id'], 'category' => $p['category_name']];
}
ksort($byCountry);
?>
<div class="cp-page-head">
    <div>
        <h1>Visa Checklists</h1>
        <p>Track the documents you need for a destination and visa type, at your own pace.</p>
    </div>
    <button type="button" class="cp-btn cp-btn-primary" id="newChecklistBtn"><i class="fa-solid fa-plus"></i> New Checklist</button>
</div>

<div class="cp-card" id="newChecklistCard" style="display:none;">
    <div class="cp-card-head"><h2>Create a Checklist</h2></div>
    <form id="newChecklistForm" method="post">
        <div class="cp-form-grid">
            <div class="cp-form-group">
                <label class="cp-form-label">Destination Country</label>
                <select id="checklistCountry" class="cp-form-input">
                    <option value="">Select country</option>
                    <?php foreach (array_keys($byCountry) as $country): ?>
                    <option value="<?php echo htmlspecialchars($country); ?>"><?php echo htmlspecialchars($country); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="cp-form-group">
                <label class="cp-form-label">Visa Category</label>
                <select id="checklistCategory" name="country_visa_page_id" class="cp-form-input" disabled>
                    <option value="">Select country first</option>
                </select>
            </div>
        </div>
        <div class="cp-form-actions">
            <button type="submit" class="cp-btn cp-btn-primary" id="createChecklistBtn" disabled><i class="fa-solid fa-clipboard-check"></i> Create Checklist</button>
            <button type="button" class="cp-btn cp-btn-secondary" id="cancelNewChecklistBtn">Cancel</button>
        </div>
        <div class="cp-form-banner" id="newChecklistBanner"></div>
    </form>
</div>

<?php if (!$checklists): ?>
<div class="cp-card"><div class="cp-empty"><i class="fa-solid fa-clipboard-check"></i>No checklists yet. Create one above to start tracking your documents.</div></div>
<?php else: ?>
<div class="cp-form-grid">
    <?php foreach ($checklists as $cl): ?>
    <?php $prog = $progressByChecklist[$cl['id']]; $pct = $prog['total'] > 0 ? round($prog['obtained'] / $prog['total'] * 100) : 0; ?>
    <a href="customer-checklist-detail.php?id=<?php echo (int) $cl['id']; ?>" class="cp-card" style="display:block;text-decoration:none;color:inherit;">
        <div class="cp-profile-section-title" style="font-size:15px;"><?php echo htmlspecialchars($cl['country_name']); ?></div>
        <div class="cp-profile-section-sub"><?php echo htmlspecialchars($cl['category_name']); ?></div>
        <div style="height:8px;border-radius:5px;background:var(--border);overflow:hidden;margin:10px 0 6px;">
            <div style="height:100%;width:<?php echo $pct; ?>%;background:var(--brand-gold);"></div>
        </div>
        <div style="font-size:11.5px;color:var(--text);"><?php echo $prog['obtained']; ?> of <?php echo $prog['total']; ?> documents ready</div>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<script>
var checklistsByCountry = <?php echo json_encode($byCountry); ?>;

document.getElementById('newChecklistBtn').addEventListener('click', function () {
    document.getElementById('newChecklistCard').style.display = 'block';
    this.style.display = 'none';
});
document.getElementById('cancelNewChecklistBtn').addEventListener('click', function () {
    document.getElementById('newChecklistCard').style.display = 'none';
    document.getElementById('newChecklistBtn').style.display = 'inline-flex';
});

var countrySelect = document.getElementById('checklistCountry');
var categorySelect = document.getElementById('checklistCategory');
var createBtn = document.getElementById('createChecklistBtn');

countrySelect.addEventListener('change', function () {
    var options = checklistsByCountry[countrySelect.value] || [];
    categorySelect.innerHTML = '';
    if (!options.length) {
        categorySelect.innerHTML = '<option value="">Select country first</option>';
        categorySelect.disabled = true;
        createBtn.disabled = true;
        return;
    }
    var placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = 'Select visa category';
    categorySelect.appendChild(placeholder);
    options.forEach(function (o) {
        var opt = document.createElement('option');
        opt.value = o.id;
        opt.textContent = o.category;
        categorySelect.appendChild(opt);
    });
    categorySelect.disabled = false;
    createBtn.disabled = true;
});

categorySelect.addEventListener('change', function () {
    createBtn.disabled = !categorySelect.value;
});

document.getElementById('newChecklistForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var banner = document.getElementById('newChecklistBanner');
    createBtn.disabled = true;
    fetch('customer-checklist-create-handler.php', { method: 'POST', body: new FormData(this) })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.success) {
                window.location.href = 'customer-checklist-detail.php?id=' + data.checklist_id;
            } else {
                createBtn.disabled = false;
                banner.className = 'cp-form-banner is-error';
                banner.textContent = data.message;
                banner.style.display = 'block';
            }
        })
        .catch(function () {
            createBtn.disabled = false;
            banner.className = 'cp-form-banner is-error';
            banner.textContent = 'Something went wrong. Please try again.';
            banner.style.display = 'block';
        });
});
</script>

<?php require_once __DIR__ . '/includes/customer-portal-bottom.php'; ?>
