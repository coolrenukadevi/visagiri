<?php
/**
 * AJAX JSON handler: customer-support-ticket.php's "Mark as Resolved"
 * button. Ownership re-checked server-side.
 */
require_once __DIR__ . '/includes/customer-support-db.php';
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

$pdo = customer_support_db();
if (!rate_limit_allow($pdo, 'customer-support-close', 20, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait a minute and try again.']);
    exit;
}

$ticketId = filter_input(INPUT_POST, 'ticket_id', FILTER_VALIDATE_INT);
$ticket = $ticketId ? customer_support_find_ticket($pdo, $ticketId, customer_session_id()) : null;
if (!$ticket) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Ticket not found.']);
    exit;
}

customer_support_close_ticket($pdo, (int) $ticket['id']);

echo json_encode(['success' => true]);
