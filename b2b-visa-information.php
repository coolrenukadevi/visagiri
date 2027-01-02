<?php
/**
 * B2B enterprise portal brief, "Visa Information Search": reuses the
 * exact same real country/visa-category database and lookup endpoints
 * the public homepage's own Smart Visa Requirements widget already uses
 * (includes/visa-content-db.php, visa-checklist-lookup.php,
 * visa-checklist-pdf.php) -- nothing here is a second copy of that data,
 * just a partner-branded front end for partners to search it and act on
 * what they find (save it, download the real checklist PDF, or start a
 * case for their client).
 *
 * Deliberately does NOT reuse the homepage's own assets/js/custom.js
 * widget script: that script is a closure scoped to index.php's own
 * #visa-search-form and renders the public site's own 4 actions against
 * the thinner visa-search-lookup.php endpoint. This page needs a richer
 * results panel (real documents/fee/processing-time/authority, not just
 * a destination link) and B2B-specific actions, so it has its own short,
 * self-contained script below instead of fighting that closure.
 */
$PP_PAGE_TITLE = 'Visa Information Search';
$PP_ACTIVE_NAV = 'visa-information';
require __DIR__ . '/includes/partner-layout-top.php';
require_once __DIR__ . '/includes/visa-content-db.php';

$vicPdo = visa_content_db();
$vicCountries = $vicPdo->query("SELECT name, slug, flag, iso2, iso3 FROM countries WHERE is_active = 1 ORDER BY popularity DESC, name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="pp-page-header">
    <div>
        <h1 class="pp-page-title">Global Visa Information Search</h1>
        <p class="pp-page-subtitle">Retrieve destination-specific visa requirements, application procedures, official sources and document information.</p>
    </div>
</div>

<div class="hr-smart-search" id="b2bVisaSearch" style="max-width:720px;margin-bottom:24px;">
    <div class="hr-ss-head">
        <h3><i class="fa-solid fa-magnifying-glass"></i> Smart Visa Requirements</h3>
        <p>Search on behalf of your client to retrieve the correct requirements and document checklist.</p>
    </div>
    <form id="b2bVswForm" autocomplete="off">
        <div class="hr-ss-step" data-step="nationality">
            <button type="button" class="hr-ss-trigger">
                <span class="hr-ss-badge">01</span>
                <span class="hr-ss-info"><strong>Passport Nationality</strong><small id="b2bVswNationalitySummary">India</small></span>
                <i class="fa-solid fa-chevron-down"></i>
            </button>
            <div class="hr-ss-body">
                <div id="b2bVswNationalityList" class="hr-ss-option-list">
                    <button type="button" class="is-active" data-value="india">India</button>
                    <button type="button" data-value="nepal">Nepal</button>
                    <button type="button" data-value="sri-lanka">Sri Lanka</button>
                </div>
            </div>
        </div>
        <div class="hr-ss-step" data-step="destination">
            <button type="button" class="hr-ss-trigger">
                <span class="hr-ss-badge">02</span>
                <span class="hr-ss-info"><strong>Destination Country <span class="hr-req">*</span></strong><small id="b2bVswCountrySummary">Required</small></span>
                <i class="fa-solid fa-chevron-down"></i>
            </button>
            <div class="hr-ss-body">
                <div class="hr-ss-field-autocomplete vsw-field-autocomplete">
                    <input type="text" id="b2bVswCountryInput" placeholder="Select Country">
                    <input type="hidden" id="b2bVswCountrySlug">
                    <div id="b2bVswCountryResults" class="vsw-autocomplete-results" hidden></div>
                    <span class="vsw-field-error" id="b2bVswCountryError"></span>
                </div>
            </div>
        </div>
        <div class="hr-ss-step" data-step="category">
            <button type="button" class="hr-ss-trigger">
                <span class="hr-ss-badge">03</span>
                <span class="hr-ss-info"><strong>Visa Category <span class="hr-req">*</span></strong><small id="b2bVswCategorySummary"><?php echo htmlspecialchars(VISA_CATEGORY_DEFS[0]['name']); ?></small></span>
                <i class="fa-solid fa-chevron-down"></i>
            </button>
            <div class="hr-ss-body">
                <div id="b2bVswCategoryList" class="hr-ss-option-list">
                    <?php foreach (VISA_CATEGORY_DEFS as $i => $cat): ?>
                    <button type="button" class="<?php echo $i === 0 ? 'is-active' : ''; ?>" data-slug="<?php echo htmlspecialchars($cat['slug']); ?>" data-name="<?php echo htmlspecialchars($cat['name']); ?>"><?php echo htmlspecialchars($cat['name']); ?></button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="hr-ss-step" data-step="authority">
            <button type="button" class="hr-ss-trigger">
                <span class="hr-ss-badge">04</span>
                <span class="hr-ss-info"><strong>Application City</strong><small id="b2bVswAuthoritySummary">Delhi</small></span>
                <i class="fa-solid fa-chevron-down"></i>
            </button>
            <div class="hr-ss-body">
                <div id="b2bVswAuthorityList" class="hr-ss-option-list">
                    <button type="button" class="is-active" data-value="delhi">Delhi</button>
                    <button type="button" data-value="mumbai">Mumbai</button>
                    <button type="button" data-value="kolkata">Kolkata</button>
                    <button type="button" data-value="hyderabad">Hyderabad</button>
                    <button type="button" data-value="chennai">Chennai</button>
                </div>
            </div>
        </div>
        <button type="submit" class="hr-ss-submit"><i class="fa-solid fa-magnifying-glass"></i> Find Visa Requirements</button>
    </form>
</div>

<div id="b2bVswResult"></div>

<script>window.VSW_COUNTRIES = <?php echo json_encode($vicCountries, JSON_UNESCAPED_SLASHES); ?>;</script>
<script>
(function () {
    var form = document.getElementById('b2bVswForm');
    if (!form || !window.VSW_COUNTRIES) { return; }

    var steps = form.querySelectorAll('.hr-ss-step');
    function openStep(name) {
        steps.forEach(function (s) { s.classList.toggle('is-open', s.getAttribute('data-step') === name); });
    }
    steps.forEach(function (step) {
        step.querySelector('.hr-ss-trigger').addEventListener('click', function () {
            var isOpen = step.classList.contains('is-open');
            steps.forEach(function (s) { s.classList.remove('is-open'); });
            if (!isOpen) { step.classList.add('is-open'); }
        });
    });

    function selectFromList(listId, summaryId, onSelect) {
        var list = document.getElementById(listId);
        var summary = document.getElementById(summaryId);
        if (!list) { return; }
        list.querySelectorAll('button[data-value], button[data-slug]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                list.querySelectorAll('button').forEach(function (b) { b.classList.remove('is-active'); });
                btn.classList.add('is-active');
                summary.textContent = btn.textContent;
                if (onSelect) { onSelect(btn); }
            });
        });
    }

    var nationalitySlug = 'india';
    selectFromList('b2bVswNationalityList', 'b2bVswNationalitySummary', function (btn) { nationalitySlug = btn.getAttribute('data-value'); });

    var categorySlug = '<?php echo htmlspecialchars(VISA_CATEGORY_DEFS[0]['slug']); ?>';
    selectFromList('b2bVswCategoryList', 'b2bVswCategorySummary', function (btn) {
        categorySlug = btn.getAttribute('data-slug');
        openStep('authority');
    });

    var authorityValue = 'delhi';
    selectFromList('b2bVswAuthorityList', 'b2bVswAuthoritySummary', function (btn) { authorityValue = btn.getAttribute('data-value'); });

    // Destination autocomplete -- same matching logic (name + ISO2/ISO3 alias)
    // as the homepage widget, kept short since this page only needs one field.
    var countryInput = document.getElementById('b2bVswCountryInput');
    var countrySlugField = document.getElementById('b2bVswCountrySlug');
    var countryResults = document.getElementById('b2bVswCountryResults');
    var countryError = document.getElementById('b2bVswCountryError');
    var countrySummary = document.getElementById('b2bVswCountrySummary');

    function findCountryMatches(query) {
        var term = query.trim().toLowerCase();
        if (!term) { return []; }
        return window.VSW_COUNTRIES.filter(function (c) {
            return c.name.toLowerCase().indexOf(term) !== -1
                || (c.iso2 && c.iso2.toLowerCase() === term)
                || (c.iso3 && c.iso3.toLowerCase() === term);
        });
    }

    function selectCountry(c) {
        countryInput.value = c.name;
        countrySlugField.value = c.slug;
        countryResults.hidden = true;
        countryError.textContent = '';
        countrySummary.textContent = c.name;
        openStep('category');
    }

    countryInput.addEventListener('input', function () {
        countrySlugField.value = '';
        if (!countryInput.value.trim()) { countryResults.hidden = true; return; }
        var matches = findCountryMatches(countryInput.value).slice(0, 8);
        countryResults.innerHTML = '';
        if (!matches.length) {
            countryResults.innerHTML = '<div class="vsw-ac-empty">No country matches &ldquo;' + countryInput.value + '&rdquo;.</div>';
        } else {
            matches.forEach(function (c, i) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'vsw-ac-option' + (i === 0 ? ' is-active' : '');
                btn.innerHTML = '<span>' + (c.flag || '') + '</span><span>' + c.name + '</span>';
                btn.addEventListener('click', function () { selectCountry(c); });
                countryResults.appendChild(btn);
            });
        }
        countryResults.hidden = false;
    });

    openStep('destination');

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!countrySlugField.value) {
            countryError.textContent = 'Please select a destination country.';
            openStep('destination');
            return;
        }
        countryError.textContent = '';
        steps.forEach(function (s) { s.classList.remove('is-open'); });

        var result = document.getElementById('b2bVswResult');
        var submitBtn = form.querySelector('.hr-ss-submit');
        submitBtn.disabled = true;
        var originalLabel = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Checking&hellip;';

        fetch('visa-checklist-lookup.php?country=' + encodeURIComponent(countrySlugField.value) + '&category=' + encodeURIComponent(categorySlug))
            .then(function (r) { return r.json(); })
            .then(function (data) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalLabel;

                if (!data.ok) {
                    result.innerHTML = '<div class="pp-card pp-alert pp-alert-warning">' +
                        '<strong>No published information yet for ' + countryInput.value + ' &ndash; ' + form.querySelector('#b2bVswCategoryList .is-active').textContent + '.</strong>' +
                        '<p>Our research team is still verifying this destination/category combination. Contact your Partner Manager for manual guidance in the meantime.</p>' +
                        '</div>';
                    result.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    return;
                }

                var docsHtml = (data.documents || []).map(function (d) {
                    return '<tr><td>' + d.label + '</td><td><span class="pp-status-badge ' + (d.requirement_level === 'Mandatory' ? 'status-visa-approved' : 'status-documents-pending') + '">' + d.requirement_level + '</span></td></tr>';
                }).join('');

                result.innerHTML =
                    '<div class="pp-card">' +
                    '<div class="pp-page-header" style="margin-bottom:16px;">' +
                    '<div><h2 style="margin:0;font-size:18px;">' + data.country + ' &ndash; ' + data.category + '</h2>' +
                    '<p class="pp-page-subtitle">Passport Nationality: ' + form.querySelector('#b2bVswNationalityList .is-active').textContent + ' &middot; Application City: ' + form.querySelector('#b2bVswAuthorityList .is-active').textContent + '</p></div>' +
                    '</div>' +
                    '<div class="b2b-reg-grid" style="margin-bottom:18px;">' +
                    (data.authority_name ? '<div class="b2b-field"><label>Authority</label><div>' + data.authority_name + '</div></div>' : '') +
                    (data.application_method ? '<div class="b2b-field"><label>Application Method</label><div>' + data.application_method + '</div></div>' : '') +
                    (data.application_centre ? '<div class="b2b-field"><label>Application Centre</label><div>' + data.application_centre + '</div></div>' : '') +
                    (data.processing_time_text ? '<div class="b2b-field"><label>Processing Time</label><div>' + data.processing_time_text + '</div></div>' : '') +
                    (data.government_fee_text ? '<div class="b2b-field"><label>Official Government Fee</label><div>' + data.government_fee_text + '</div></div>' : '') +
                    '</div>' +
                    (docsHtml ? '<table class="pp-table"><thead><tr><th>Required Document</th><th>Requirement</th></tr></thead><tbody>' + docsHtml + '</tbody></table>' : '<p class="pp-empty">Document list not yet published for this combination.</p>') +
                    '<div class="pp-page-header" style="margin-top:20px;gap:10px;flex-wrap:wrap;">' +
                    '<a href="' + data.page_url + '" target="_blank" rel="noopener" class="pp-btn pp-btn-secondary"><i class="fa-solid fa-arrow-up-right-from-square"></i> View Full Details</a>' +
                    '<a href="visa-checklist-pdf.php?country=' + encodeURIComponent(countrySlugField.value) + '&category=' + encodeURIComponent(categorySlug) + '" target="_blank" rel="noopener" class="pp-btn pp-btn-secondary"><i class="fa-solid fa-file-pdf"></i> Download Checklist PDF</a>' +
                    '<button type="button" class="pp-btn pp-btn-secondary" id="b2bSaveChecklistBtn"><i class="fa-solid fa-bookmark"></i> Save to My Checklists</button>' +
                    '<a href="b2b-new-application.php?destination=' + encodeURIComponent(data.country) + '&service=' + encodeURIComponent(data.category) + '" class="pp-btn pp-btn-primary"><i class="fa-solid fa-circle-plus"></i> Start Enquiry for Customer</a>' +
                    '</div>' +
                    '<div id="b2bSaveChecklistMsg" class="pp-form-note"></div>' +
                    '</div>';
                result.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

                document.getElementById('b2bSaveChecklistBtn').addEventListener('click', function () {
                    var btn = this;
                    btn.disabled = true;
                    var msg = document.getElementById('b2bSaveChecklistMsg');
                    var body = new URLSearchParams();
                    body.set('b2b_csrf', '<?php echo b2b_csrf_token(); ?>');
                    body.set('country_slug', countrySlugField.value);
                    body.set('category_slug', categorySlug);
                    fetch('b2b-checklist-save-handler.php', { method: 'POST', body: body })
                        .then(function (r) { return r.json(); })
                        .then(function (res) {
                            msg.textContent = res.message || (res.success ? 'Saved to My Checklists.' : 'Could not save this checklist.');
                            msg.className = 'pp-form-note ' + (res.success ? 'is-success' : 'is-error');
                            if (res.success) { btn.innerHTML = '<i class="fa-solid fa-check"></i> Saved'; } else { btn.disabled = false; }
                        })
                        .catch(function () {
                            msg.textContent = 'Network error -- please try again.';
                            msg.className = 'pp-form-note is-error';
                            btn.disabled = false;
                        });
                });
            })
            .catch(function () {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalLabel;
                result.innerHTML = '<div class="pp-card pp-alert pp-alert-error">Something went wrong retrieving that information. Please try again.</div>';
            });
    });
})();
</script>

<?php require __DIR__ . '/includes/partner-layout-bottom.php'; ?>
