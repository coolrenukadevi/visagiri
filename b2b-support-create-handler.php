<?php
/**
 * AJAX JSON handler: b2b-support.php's "New Ticket" form. Emails the
 * internal staff inbox immediately -- there is no dedicated staff
 * support-inbox UI yet, same limitation as the customer-facing support
 * module (includes/customer-support-db.php).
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
if (!rate_limit_allow($pdo, 'b2b-support-create', 10, 300)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait a few minutes and try again.']);
    exit;
}

$partnerId = partner_id();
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

$stmt = $pdo->prepare('SELECT * FROM b2b_partners WHERE id = ?');
$stmt->execute([$partnerId]);
$partner = $stmt->fetch(PDO::FETCH_ASSOC);

$ticket = b2b_support_create_ticket($pdo, $partnerId, partner_user_id(), $subject, $message);

$emailContent = render_internal_support_ticket_notification_email([
    'customer_name' => partner_name() . ' (' . $partner['company_name'] . ')',
    'customer_email' => $partner['contact_email'] ?? '',
    'ticket_ref' => $ticket['ticket_ref'],
    'subject' => $subject,
    'message' => $message,
    'is_new' => true,
    'created_at' => gmdate('d M Y, g:i A') . ' UTC',
    'party_label' => 'Partner',
]);
email_send_multipart(CRM_STAFF_FORWARD_EMAIL, $emailContent['subject'], $emailContent['html'], $emailContent['text'], 'info@visaagency.in');

echo json_encode(['success' => true, 'ticket_id' => (int) $ticket['id']]);
