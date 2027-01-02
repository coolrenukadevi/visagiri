<?php
/**
 * Bulk/CSV multi-applicant submission -- upload a CSV, each row becomes
 * its own real enquiry via the same b2b_insert_application() the single-
 * applicant form uses (see b2b-bulk-enquiry-handler.php). Not a separate
 * "batch" entity: every row is a normal case in the shared CRM pipeline,
 * just created in one request instead of one page visit each.
 */
ob_start();
$PP_PAGE_TITLE = 'Bulk Visa Enquiry';
$PP_ACTIVE_NAV = 'applications';
require __DIR__ . '/includes/partner-layout-top.php';
partner_require_permission('create_application');
?>
<div class="pp-page-header">
    <div>
        <h1 class="pp-page-title">Bulk Visa Enquiry</h1>
        <p class="pp-page-subtitle">Submit multiple travellers at once via CSV upload -- each row becomes its own case in our pipeline, same as a single application.</p>
    </div>
    <a href="b2b-new-application.php" class="pp-btn pp-btn-secondary"><i class="fa-solid fa-user"></i> Single Application</a>
</div>

<div class="pp-card" style="max-width:760px;">
    <h2 style="margin-top:0;">1. Download the Template</h2>
    <p style="font-size:13px;color:var(--text);">Fill in one row per traveller. Required columns: <code>full_name, email, mobile, visa_category, destination_country, visa_type, travel_date</code>. Optional: <code>passport_number, nationality, travellers, message</code>.</p>
    <a href="b2b-bulk-enquiry-template.php" class="pp-btn pp-btn-secondary"><i class="fa-solid fa-file-csv"></i> Download CSV Template</a>

    <h2 style="margin-top:28px;">2. Upload Your Completed File</h2>
    <form id="bulkUploadForm" method="post" enctype="multipart/form-data">
        <?php echo b2b_csrf_field(); ?>
        <input type="file" name="csv_file" id="bulkCsvFile" accept=".csv,text/csv" required style="margin-bottom:14px;">
        <div>
            <button type="submit" class="pp-btn pp-btn-primary" id="bulkSubmitBtn"><i class="fa-solid fa-upload"></i> Upload &amp; Submit</button>
        </div>
        <div class="pp-form-note is-error" id="bulkUploadError"></div>
    </form>
</div>

<div class="pp-card" id="bulkResultsCard" hidden style="margin-top:20px;">
    <h2 style="margin-top:0;">Results</h2>
    <p id="bulkSummary" style="font-size:13px;color:var(--text);"></p>
    <div class="pp-table-wrap">
    <table class="pp-table">
        <thead><tr><th>Row</th><th>Traveller</th><th>Status</th><th>Detail</th></tr></thead>
        <tbody id="bulkResultsBody"></tbody>
    </table>
    </div>
</div>

<script>
document.getElementById('bulkUploadForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var form = this;
    var btn = document.getElementById('bulkSubmitBtn');
    var err = document.getElementById('bulkUploadError');
    err.textContent = '';
    btn.disabled = true;
    fetch('b2b-bulk-enquiry-handler.php', { method: 'POST', body: new FormData(form) })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            btn.disabled = false;
            if (!data.success) {
                err.textContent = data.message || 'Something went wrong. Please try again.';
                return;
            }
            document.getElementById('bulkResultsCard').hidden = false;
            document.getElementById('bulkSummary').textContent = data.total + ' row(s) processed: ' + data.created + ' created, ' + data.failed + ' failed.';
            var body = document.getElementById('bulkResultsBody');
            body.innerHTML = '';
            function cell(text) { var td = document.createElement('td'); td.textContent = text; return td; }
            data.results.forEach(function (r) {
                var tr = document.createElement('tr');
                var badgeClass = r.status === 'success' ? 'status-ticket-resolved' : 'status-ticket-open';
                var detail = r.status === 'success' ? ('Created ' + r.enquiry_ref) : r.message;
                tr.appendChild(cell(r.row));
                tr.appendChild(cell(r.name || ''));
                var statusTd = document.createElement('td');
                var badge = document.createElement('span');
                badge.className = 'pp-status-badge ' + badgeClass;
                badge.textContent = r.status === 'success' ? 'Created' : 'Error';
                statusTd.appendChild(badge);
                tr.appendChild(statusTd);
                tr.appendChild(cell(detail));
                body.appendChild(tr);
            });
            document.getElementById('bulkResultsCard').scrollIntoView({ behavior: 'smooth' });
        })
        .catch(function () {
            btn.disabled = false;
            err.textContent = 'Network error. Please try again.';
        });
});
</script>

<?php require __DIR__ . '/includes/partner-layout-bottom.php'; ?>
