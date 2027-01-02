<?php
/**
 * AJAX JSON handler: b2b-support-ticket.php's reply form. Ownership
 * re-checked server-side; emails the internal staff inbox for the same
 * reason as b2b-support-create-handler.php.
 */
require_once __DIR__ . '/includes/b2b-db.php';
require_once __DIR__ . '/includes/partner-auth.php';
require_once __DIR__ . '/includes/b2b-csrf.php';
require_once __DIR__ . '/includes/rate-limit.php';
require_once __DIR__ . '/includes/email/internal-support-ticket-notification.php';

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
if (!rate_limit_allow($pdo, 'b2b-support-reply', 20, 300)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait a few minutes and try again.']);
    exit;
}

$partnerId = partner_id();
$ticketId = filter_input(INPUT_POST, 'ticket_id', FILTER_VALIDATE_INT);
$message = trim((string) ($_POST['message'] ?? ''));

if ($message === '' || mb_strlen($message) > 4000) {
    echo json_encode(['success' => false, 'message' => 'Please enter a message (up to 4000 characters).']);
    exit;
}

$ticket = $ticketId ? b2b_support_find_ticket($pdo, $ticketId, $partnerId) : null;
if (!$ticket) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Ticket not found.']);
    exit;
}

b2b_support_add_message($pdo, (int) $ticket['id'], $message);

$stmt = $pdo->prepare('SELECT * FROM b2b_partners WHERE id = ?');
$stmt->execute([$partnerId]);
$partner = $stmt->fetch(PDO::FETCH_ASSOC);

$emailContent = render_internal_support_ticket_notification_email([
    'customer_name' => partner_name() . ' (' . $partner['company_name'] . ')',
    'customer_email' => $partner['contact_email'] ?? '',
    'ticket_ref' => $ticket['ticket_ref'],
    'subject' => $ticket['subject'],
    'message' => $message,
    'is_new' => false,
    'created_at' => gmdate('d M Y, g:i A') . ' UTC',
    'party_label' => 'Partner',
]);
email_send_multipart(CRM_STAFF_FORWARD_EMAIL, $emailContent['subject'], $emailContent['html'], $emailContent['text'], 'info@visaagency.in');

echo json_encode(['success' => true]);
