<?php
/**
 * POST-only handler for b2b-bulk-enquiry.php's CSV upload. Each valid row
 * becomes its own real enquiry via b2b_insert_application() -- the exact
 * same function and validation rules b2b-new-application-handler.php uses
 * for a single applicant, so a bulk submission is not a second, parallel
 * data path. Invalid rows are reported back per-row and never inserted;
 * valid rows in the same file are still inserted (partial success), since
 * one typo in row 30 of 40 shouldn't block the other 39.
 *
 * Per-case CRM logging (activity, status history, in-app notification)
 * still happens for every row so staff see each case individually in
 * their pipeline -- only the OUTBOUND EMAILS are batched into one staff
 * email and one partner email for the whole file, to avoid flooding both
 * inboxes with one email per row on a 50-row upload.
 */
header('Content-Type: application/json');
require_once __DIR__ . '/includes/partner-auth.php';
require_once __DIR__ . '/includes/b2b-csrf.php';
require_once __DIR__ . '/includes/rate-limit.php';
partner_require_login();

function b2b_bulk_fail(string $message, int $code = 422): void
{
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

if (!partner_has_permission('create_application')) {
    b2b_bulk_fail('Your account does not have permission to submit visa applications. Contact your account Owner.', 403);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    b2b_bulk_fail('Method not allowed.', 405);
}
if (!b2b_csrf_valid()) {
    b2b_bulk_fail('Security check failed. Please refresh the page and try again.', 403);
}

$pdo = b2b_db();
if (!rate_limit_allow($pdo, 'b2b-bulk-enquiry', 10, 600)) {
    b2b_bulk_fail('Too many bulk uploads. Please wait a few minutes and try again.', 429);
}

if (empty($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
    b2b_bulk_fail('Please choose a CSV file to upload.');
}
if ($_FILES['csv_file']['size'] > 2 * 1024 * 1024) {
    b2b_bulk_fail('File is too large (max 2 MB).');
}

$handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
if (!$handle) {
    b2b_bulk_fail('Could not read the uploaded file.');
}

$header = fgetcsv($handle);
if (!$header) {
    fclose($handle);
    b2b_bulk_fail('The file appears to be empty.');
}
$header = array_map(fn($h) => strtolower(trim((string) $h)), $header);

$requiredColumns = ['full_name', 'email', 'mobile', 'visa_category', 'destination_country', 'visa_type', 'travel_date'];
$missing = array_diff($requiredColumns, $header);
if ($missing) {
    fclose($handle);
    b2b_bulk_fail('Missing required column(s): ' . implode(', ', $missing) . '. Download the template and try again.');
}

$partnerStmt = $pdo->prepare('SELECT * FROM b2b_partners WHERE id = ?');
$partnerStmt->execute([partner_id()]);
$partner = $partnerStmt->fetch(PDO::FETCH_ASSOC);
if (!$partner) {
    fclose($handle);
    b2b_bulk_fail('Your partner account could not be found.', 403);
}

$results = [];
$rowNum = 1; // header was row 1
$dataRowCount = 0;
$successCount = 0;
$maxRows = 200;

while (($line = fgetcsv($handle)) !== false) {
    $rowNum++;
    if ($dataRowCount >= $maxRows) {
        $results[] = ['row' => $rowNum, 'status' => 'error', 'name' => '', 'message' => 'Row limit of ' . $maxRows . ' reached; remaining rows were not processed.'];
        break;
    }
    // Skip fully blank lines (common trailing-newline artifact).
    if (count($line) === 1 && trim((string) $line[0]) === '') {
        continue;
    }

    $dataRowCount++;
    $row = [];
    foreach ($header as $i => $col) {
        $row[$col] = $line[$i] ?? '';
    }

    $validated = b2b_validate_application_row($row);
    if ($validated['errors']) {
        $results[] = [
            'row' => $rowNum,
            'status' => 'error',
            'name' => trim((string) ($row['full_name'] ?? '')),
            'message' => implode(' ', $validated['errors']),
        ];
        continue;
    }

    $enquiryRef = b2b_insert_application(
        $pdo,
        $partner,
        $validated['clean'],
        'Submitted via B2B Partner Portal bulk upload by ' . partner_name() . ' (' . $partner['company_name'] . ', ' . $partner['application_ref'] . ').',
        false
    );
    $successCount++;
    $results[] = ['row' => $rowNum, 'status' => 'success', 'name' => $validated['clean']['full_name'], 'enquiry_ref' => $enquiryRef];
}
fclose($handle);

if ($successCount > 0) {
    $refList = implode(', ', array_column(array_filter($results, fn($r) => $r['status'] === 'success'), 'enquiry_ref'));
    crm_send_staff_email(
        'New B2B Bulk Upload — ' . $successCount . ' application(s) from ' . $partner['company_name'],
        "Partner: {$partner['company_name']} ({$partner['application_ref']})\nSubmitted by: " . partner_name() . "\n\n{$successCount} application(s) created:\n{$refList}\n\nView in CRM: admin/enquiries.php"
    );
    b2b_notify_partner(
        $pdo, $partner,
        'Bulk Upload Received — ' . $successCount . ' Application(s)',
        "Dear " . partner_name() . ",\n\nWe've received your bulk upload of {$successCount} visa application(s).\n\nReferences: {$refList}\n\nYou can track each case from your Partner Portal dashboard.\n\nRegards,\nVisaAgency.in B2B Partner Team"
    );
}

echo json_encode([
    'success' => true,
    'total' => $dataRowCount,
    'created' => $successCount,
    'failed' => $dataRowCount - $successCount,
    'results' => $results,
]);
