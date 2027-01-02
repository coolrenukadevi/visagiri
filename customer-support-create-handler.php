<?php
/**
 * AJAX JSON handler: customer-support.php's "New Ticket" form. Emails
 * the internal staff inbox immediately -- there is no dedicated staff
 * support-inbox UI yet, so this is currently the only way staff learn
 * about a new ticket.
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
if (!rate_limit_allow($pdo, 'customer-support-create', 10, 300)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait a few minutes and try again.']);
    exit;
}

$customerId = customer_session_id();
$subject = trim((string) ($_POST['subject'] ?? ''));
$message = trim((string) ($_POST['message'] ?? ''));
$errors = [];

if ($subject === '' || mb_strlen($subject) > 150) {
    $errors['subject'] = 'Please enter a subject (up to 150 characters).';
}
if ($message === '' || mb_strlen($message) > 4000) {
    $errors['message'] = 'Please enter a message (up to 4000 characters).';
}

if ($errors) {
    echo json_encode(['success' => false, 'message' => 'Please fix the highlighted fields.', 'errors' => $errors]);
    exit;
}

$customer = customer_find_by_id($pdo, $customerId);
$ticket = customer_support_create_ticket($pdo, $customerId, $subject, $message);

$emailContent = render_internal_support_ticket_notification_email([
    'customer_name' => $customer['full_name'],
    'customer_email' => $customer['email'],
    'ticket_ref' => $ticket['ticket_ref'],
    'subject' => $subject,
    'message' => $message,
    'is_new' => true,
    'created_at' => gmdate('d M Y, g:i A') . ' UTC',
]);
email_send_multipart(CRM_STAFF_FORWARD_EMAIL, $emailContent['subject'], $emailContent['html'], $emailContent['text'], 'info@visaagency.in');

echo json_encode(['success' => true, 'ticket_id' => (int) $ticket['id']]);
