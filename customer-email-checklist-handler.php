<?php
/**
 * AJAX JSON handler: "Email My Checklist" button on
 * customer-enquiry-detail.php. Ownership is re-checked here
 * server-side (not just trusted from the page that rendered the
 * button) -- the enquiry must belong to the logged-in customer, and a
 * real, non-empty checklist match must exist, or this refuses rather
 * than emailing a guess.
 */
require_once __DIR__ . '/includes/customer-auth.php';
require_once __DIR__ . '/includes/customer-csrf.php';
require_once __DIR__ . '/includes/rate-limit.php';
require_once __DIR__ . '/includes/email/customer-checklist-email.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

customer_require_login();
customer_csrf_require_or_json403();

$pdo = customer_db();
if (!rate_limit_allow($pdo, 'customer-email-checklist', 10, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait a minute and try again.']);
    exit;
}

$ref = trim((string) ($_POST['enquiry_ref'] ?? ''));
$stmt = $pdo->prepare('SELECT * FROM enquiries WHERE enquiry_ref = ? AND customer_id = ?');
$stmt->execute([$ref, customer_session_id()]);
$enquiry = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$enquiry) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Enquiry not found.']);
    exit;
}

$checklist = crm_find_checklist_for_enquiry($pdo, $enquiry['destination_country'], $enquiry['visa_type']);
if (!$checklist) {
    echo json_encode(['success' => false, 'message' => 'No checklist is available for this enquiry yet.']);
    exit;
}

$documentsByCategory = [];
foreach ($checklist['documents'] as $d) {
    $documentsByCategory[$d['category']][] = $d;
}

$customer = customer_find_by_id($pdo, customer_session_id());
$emailContent = render_customer_checklist_email([
    'customer_name' => $customer['full_name'],
    'country_name' => $enquiry['destination_country'],
    'category_name' => $enquiry['visa_type'],
    'enquiry_ref' => $enquiry['enquiry_ref'],
    'documents_by_category' => $documentsByCategory,
    'doc_category_order' => ['Basic Documents', 'Financial Documents', 'Travel Documents', 'Supporting Documents'],
    'requirement_level_labels' => ['mandatory' => 'Mandatory', 'conditional' => 'Conditional', 'recommended' => 'Recommended'],
]);
email_send_multipart($customer['email'], $emailContent['subject'], $emailContent['html'], $emailContent['text'], 'info@visaagency.in');

crm_log_activity($pdo, (int) $enquiry['id'], $customer['full_name'], 'emailed document checklist to self');

echo json_encode(['success' => true, 'message' => "Checklist sent to {$customer['email']}."]);
