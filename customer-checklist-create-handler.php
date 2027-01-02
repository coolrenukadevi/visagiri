<?php
/**
 * AJAX JSON handler: customer-checklists.php's "Create Checklist" form.
 * Ownership is implicit (a checklist always belongs to the requesting
 * customer) and the country_visa_page_id is re-validated server-side
 * against the real, published, documented combos -- the <select> on the
 * page only ever offers real options, but this never trusts that alone.
 */
require_once __DIR__ . '/includes/customer-checklists-db.php';
require_once __DIR__ . '/includes/customer-auth.php';
require_once __DIR__ . '/includes/customer-csrf.php';
require_once __DIR__ . '/includes/rate-limit.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

customer_require_login();
customer_csrf_require_or_json403();

$pdo = customer_checklist_db();
if (!rate_limit_allow($pdo, 'customer-checklist-create', 20, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait a minute and try again.']);
    exit;
}

$pageId = filter_input(INPUT_POST, 'country_visa_page_id', FILTER_VALIDATE_INT);
if (!$pageId) {
    echo json_encode(['success' => false, 'message' => 'Please select a country and visa category.']);
    exit;
}

$checklist = customer_checklist_get_or_create($pdo, customer_session_id(), $pageId);
if (!$checklist) {
    echo json_encode(['success' => false, 'message' => 'That combination is not available yet. Please choose another.']);
    exit;
}

echo json_encode(['success' => true, 'checklist_id' => (int) $checklist['id']]);
