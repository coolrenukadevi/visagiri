<?php
/**
 * AJAX JSON handler: remove a checklist from customer-checklist-detail.php.
 * Ownership re-checked server-side.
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
if (!rate_limit_allow($pdo, 'customer-checklist-delete', 20, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait a minute and try again.']);
    exit;
}

$checklistId = filter_input(INPUT_POST, 'checklist_id', FILTER_VALIDATE_INT);
if (!$checklistId || !customer_checklist_delete($pdo, $checklistId, customer_session_id())) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Checklist not found.']);
    exit;
}

echo json_encode(['success' => true]);
