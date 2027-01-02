<?php
/**
 * POST-only handler for b2b-new-application.php. Inserts directly into the
 * shared `enquiries` table (same table every other channel — website,
 * phone, admin drawer — writes to) tagged with partner_id/partner_user_id
 * and source='Partner' (an existing CRM_SOURCES value, not a new one), so
 * staff see B2B-submitted cases in their normal Enquiries/Applications
 * pipeline exactly like any other channel.
 *
 * Reference numbers use b2b_generate_ref() with the admin-configurable
 * 'enquiry_ref_prefix' setting (defaults to 'ENQ-B2B') rather than
 * enquiry_generate_ref() — the latter only accepts a $serviceRequired
 * string and maps it through a fixed 4-prefix ladder (APOS/FOREX/TRAVEL/
 * GEN/VISA) with no way to inject a custom prefix, so it can't produce the
 * visibly-distinct ENQ-B2B-... refs the spec asks for. b2b_generate_ref()
 * already accepts an arbitrary prefix and uses its own independent
 * b2b_ref_counters table, so there's no collision risk with any other
 * ref series on the site.
 */
header('Content-Type: application/json');
require_once __DIR__ . '/includes/partner-auth.php';
require_once __DIR__ . '/includes/b2b-csrf.php';
require_once __DIR__ . '/includes/countries-data.php';
partner_require_login();

function b2b_app_fail(string $message, array $fieldErrors = [], int $code = 422): void
{
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $message, 'errors' => $fieldErrors]);
    exit;
}

if (!partner_has_permission('create_application')) {
    b2b_app_fail('Your account does not have permission to submit visa applications. Contact your account Owner.', [], 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    b2b_app_fail('Method not allowed.', [], 405);
}

if (!b2b_csrf_valid()) {
    b2b_app_fail('Security check failed. Please refresh the page and try again.', [], 403);
}

$pdo = b2b_db();

$validated = b2b_validate_application_row($_POST);
if ($validated['errors']) {
    b2b_app_fail('Please correct the highlighted fields.', $validated['errors']);
}

$partnerStmt = $pdo->prepare('SELECT * FROM b2b_partners WHERE id = ?');
$partnerStmt->execute([partner_id()]);
$partner = $partnerStmt->fetch(PDO::FETCH_ASSOC);
if (!$partner) {
    b2b_app_fail('Your partner account could not be found.', [], 403);
}

$enquiryRef = b2b_insert_application(
    $pdo,
    $partner,
    $validated['clean'],
    'Submitted via B2B Partner Portal by ' . partner_name() . ' (' . $partner['company_name'] . ', ' . $partner['application_ref'] . ').'
);

echo json_encode(['success' => true, 'enquiry_ref' => $enquiryRef]);
