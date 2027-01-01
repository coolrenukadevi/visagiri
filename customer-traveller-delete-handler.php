<?php
/**
 * AJAX JSON handler: remove a traveller record. Ownership re-checked
 * server-side.
 */
require_once __DIR__ . '/includes/customer-travellers-db.php';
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

$pdo = customer_travellers_db();
if (!rate_limit_allow($pdo, 'customer-traveller-delete', 20, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait a minute and try again.']);
    exit;
}

$travellerId = filter_input(INPUT_POST, 'traveller_id', FILTER_VALIDATE_INT);
if (!$travellerId || !customer_traveller_delete($pdo, $travellerId, customer_session_id())) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Traveller not found.']);
    exit;
}

echo json_encode(['success' => true]);
