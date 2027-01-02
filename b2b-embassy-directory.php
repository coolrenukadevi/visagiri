<?php
/**
 * Embassy / Consulate / VAC Directory -- reuses the real authority_name,
 * authority_url, application_centre and application_method columns
 * already researched per country+category in country_visa_pages (the
 * same columns b2b-visa-information.php's results panel shows) rather
 * than building a second, separate embassy database. 202 of the site's
 * countries already have real data here; this page is simply a
 * destination-first view over it: pick a country, see every visa
 * category's application authority/centre at once.
 */
$PP_PAGE_TITLE = 'Embassy & VAC Directory';
$PP_ACTIVE_NAV = 'embassy-directory';
require __DIR__ . '/includes/partner-layout-top.php';
require_once __DIR__ . '/includes/visa-content-db.php';

$edPdo = visa_content_db();
$edCountries = $edPdo->query("SELECT name, slug, flag, iso2, iso3 FROM countries WHERE is_active = 1 ORDER BY popularity DESC, name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="pp-page-header">
    <div>
        <h1 class="pp-page-title">Embassy &amp; VAC Directory</h1>
        <p class="pp-page-subtitle">Look up the application authority and visa application centre for a destination, across every visa category we've researched.</p>
    </div>
</div>

<div class="pp-card" style="max-width:500px;">
    <label for="edCountryInput" style="display:block;font-size:12.5px;font-weight:600;margin-bottom:5px;">Destination Country</label>
    <div style="position:relative;">
        <input type="text" id="edCountryInput" autocomplete="off" placeholder="Start typing a country name..." style="width:100%;border:1px solid var(--border);border-radius:8px;padding:9px 12px;font-family:inherit;font-size:13px;">
        <div id="edCountryResults" class="pp-card" style="position:absolute;top:100%;left:0;right:0;margin-top:4px;padding:6px;z-index:20;max-height:260px;overflow-y:auto;" hidden></div>
    </div>
    <div class="pp-form-note is-error" id="edError"></div>
</div>

<div id="edResult" style="margin-top:20px;"></div>

<script>
window.VSW_COUNTRIES = <?php echo json_encode($edCountries, JSON_UNESCAPED_SLASHES); ?>;

(function () {
    var input = document.getElementById('edCountryInput');
    var results = document.getElementById('edCountryResults');
    var errorEl = document.getElementById('edError');
    var resultPanel = document.getElementById('edResult');

    function findMatches(q) {
        q = q.toLowerCase();
        return window.VSW_COUNTRIES.filter(function (c) { return c.name.toLowerCase().indexOf(q) !== -1; }).slice(0, 12);
    }

    input.addEventListener('input', function () {
        var q = input.value.trim();
        if (q.length < 2) { results.hidden = true; return; }
        var matches = findMatches(q);
        results.innerHTML = '';
        if (!matches.length) {
            results.innerHTML = '<div style="padding:8px 14px;font-size:13px;color:var(--text);">No matching country.</div>';
        } else {
            matches.forEach(function (c) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'vsw-ac-option';
                btn.innerHTML = '<span>' + (c.flag || '') + '</span><span>' + c.name + '</span>';
                btn.addEventListener('click', function () { selectCountry(c); });
                results.appendChild(btn);
            });
        }
        results.hidden = false;
    });

    function selectCountry(c) {
        input.value = c.name;
        results.hidden = true;
        errorEl.textContent = '';
        resultPanel.innerHTML = '<p class="pp-empty-note">Loading...</p>';

        fetch('b2b-embassy-directory-lookup.php?country=' + encodeURIComponent(c.slug))
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.ok) {
                    resultPanel.innerHTML = '';
                    errorEl.textContent = 'We don\'t have application-authority information for ' + c.name + ' yet.';
                    return;
                }
                renderEntries(data);
            })
            .catch(function () {
                resultPanel.innerHTML = '';
                errorEl.textContent = 'Something went wrong. Please try again.';
            });
    }

    function cellOrDash(text) {
        return text ? text : '<span style="color:var(--text);">--</span>';
    }

    function renderEntries(data) {
        var html = '<div class="pp-card"><h2 style="margin-top:0;">' + (data.country_flag || '') + ' ' + data.country_name + '</h2>';
        html += '<div class="pp-table-wrap"><table class="pp-table"><thead><tr><th>Visa Category</th><th>Authority</th><th>Application Centre</th><th>Application Method</th><th></th></tr></thead><tbody>';
        data.entries.forEach(function (e) {
            var authorityCell = e.authority_name || '--';
            if (e.authority_name && e.authority_url) {
                authorityCell = '<a href="' + e.authority_url + '" target="_blank" rel="noopener">' + e.authority_name + '</a>';
            }
            html += '<tr><td>' + e.category_name + '</td><td>' + authorityCell + '</td><td>' + cellOrDash(e.application_centre) + '</td><td>' + cellOrDash(e.application_method) + '</td>'
                + '<td><a href="' + e.page_url + '" target="_blank" rel="noopener" class="pp-btn pp-btn-secondary">View Details</a></td></tr>';
        });
        html += '</tbody></table></div></div>';
        resultPanel.innerHTML = html;
    }

    document.addEventListener('click', function (e) {
        if (!results.contains(e.target) && e.target !== input) { results.hidden = true; }
    });
})();
</script>

<?php require __DIR__ . '/includes/partner-layout-bottom.php'; ?>
