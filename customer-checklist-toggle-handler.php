<?php
/**
 * AJAX JSON handler: customer-checklist-detail.php's document checkbox
 * toggles. Re-checks ownership of the checklist AND that the document
 * being toggled genuinely belongs to that checklist's country/category
 * -- a customer can't mark progress against someone else's checklist,
 * or against a document from an unrelated country/visa-type by
 * guessing its id.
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
if (!rate_limit_allow($pdo, 'customer-checklist-toggle', 60, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait a minute and try again.']);
    exit;
}

$checklistId = filter_input(INPUT_POST, 'checklist_id', FILTER_VALIDATE_INT);
$itemId = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
$status = $_POST['status'] ?? '';

if (!$checklistId || !$itemId || !in_array($status, ['obtained', 'pending'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$checklist = customer_checklist_find($pdo, $checklistId, customer_session_id());
if (!$checklist) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Checklist not found.']);
    exit;
}

$itemBelongs = $pdo->prepare('SELECT 1 FROM visa_documents WHERE id = ? AND country_visa_page_id = ?');
$itemBelongs->execute([$itemId, $checklist['country_visa_page_id']]);
if (!$itemBelongs->fetchColumn()) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Document not found.']);
    exit;
}

customer_checklist_set_item_status($pdo, $checklistId, $itemId, $status);

echo json_encode(['success' => true]);
