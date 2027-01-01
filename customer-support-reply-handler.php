<?php
/**
 * AJAX JSON handler: customer-support-ticket.php's reply form. Ownership
 * re-checked server-side; emails the internal staff inbox for the same
 * reason as customer-support-create-handler.php.
 */
require_once __DIR__ . '/includes/customer-support-db.php';
require_once __DIR__ . '/includes/customer-auth.php';
require_once __DIR__ . '/includes/customer-csrf.php';
require_once __DIR__ . '/includes/rate-limit.php';
require_once __DIR__ . '/includes/email/internal-support-ticket-notification.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

customer_require_login();
customer_csrf_require_or_json403();

$pdo = customer_support_db();
if (!rate_limit_allow($pdo, 'customer-support-reply', 20, 300)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait a few minutes and try again.']);
    exit;
}

$customerId = customer_session_id();
$ticketId = filter_input(INPUT_POST, 'ticket_id', FILTER_VALIDATE_INT);
$message = trim((string) ($_POST['message'] ?? ''));

if ($message === '' || mb_strlen($message) > 4000) {
    echo json_encode(['success' => false, 'message' => 'Please enter a message (up to 4000 characters).']);
    exit;
}

$ticket = $ticketId ? customer_support_find_ticket($pdo, $ticketId, $customerId) : null;
if (!$ticket) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Ticket not found.']);
    exit;
}

customer_support_add_message($pdo, (int) $ticket['id'], $message);

$customer = customer_find_by_id($pdo, $customerId);
$emailContent = render_internal_support_ticket_notification_email([
    'customer_name' => $customer['full_name'],
    'customer_email' => $customer['email'],
    'ticket_ref' => $ticket['ticket_ref'],
    'subject' => $ticket['subject'],
    'message' => $message,
    'is_new' => false,
    'created_at' => gmdate('d M Y, g:i A') . ' UTC',
]);
email_send_multipart(CRM_STAFF_FORWARD_EMAIL, $emailContent['subject'], $emailContent['html'], $emailContent['text'], 'info@visaagency.in');

echo json_encode(['success' => true]);
