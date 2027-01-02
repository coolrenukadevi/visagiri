<?php
/**
 * AJAX JSON handler: b2b-support-ticket.php's "Mark as Resolved" button.
 * Ownership re-checked server-side.
 */
require_once __DIR__ . '/includes/b2b-db.php';
require_once __DIR__ . '/includes/partner-auth.php';
require_once __DIR__ . '/includes/b2b-csrf.php';
require_once __DIR__ . '/includes/rate-limit.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (!partner_id()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in again.']);
    exit;
}
b2b_csrf_require_or_json403();

$pdo = b2b_db();
if (!rate_limit_allow($pdo, 'b2b-support-close', 20, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait a minute and try again.']);
    exit;
}

$ticketId = filter_input(INPUT_POST, 'ticket_id', FILTER_VALIDATE_INT);
$ticket = $ticketId ? b2b_support_find_ticket($pdo, $ticketId, partner_id()) : null;
if (!$ticket) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Ticket not found.']);
    exit;
}

b2b_support_close_ticket($pdo, (int) $ticket['id']);

echo json_encode(['success' => true]);
