<?php
/**
 * AJAX JSON handler: request account deactivation from the Security &
 * Privacy tab. There is no public self-service deactivation -- this
 * only records deactivation_requested_at and alerts staff by email to
 * follow up and action it; the account's own status is untouched here.
 * Idempotent: a second request while one is already pending is a no-op
 * success rather than a duplicate staff email.
 */
require_once __DIR__ . '/includes/customer-db.php';
require_once __DIR__ . '/includes/customer-auth.php';
require_once __DIR__ . '/includes/customer-csrf.php';
require_once __DIR__ . '/includes/rate-limit.php';
require_once __DIR__ . '/includes/enquiry-db.php';
require_once __DIR__ . '/includes/email/internal-deactivation-request-notification.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

customer_require_login();
customer_csrf_require_or_json403();

$pdo = customer_db();
if (!rate_limit_allow($pdo, 'customer-security-deactivate', 5, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait a minute and try again.']);
    exit;
}

$customer = customer_find_by_id($pdo, customer_session_id());
if (!$customer) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Account not found.']);
    exit;
}

if ($customer['deactivation_requested_at']) {
    echo json_encode(['success' => true, 'message' => 'Your deactivation request is already pending with our team.', 'requested_at' => $customer['deactivation_requested_at']]);
    exit;
}

$requestedAt = gmdate('c');
$pdo->prepare('UPDATE customers SET deactivation_requested_at = ?, updated_at = ? WHERE id = ?')
    ->execute([$requestedAt, $requestedAt, $customer['id']]);

$emailContent = render_internal_deactivation_request_notification_email([
    'customer_name' => $customer['full_name'],
    'customer_email' => $customer['email'],
    'customer_ref' => $customer['customer_ref'],
    'requested_at' => gmdate('j F Y, g:i A') . ' UTC',
]);
email_send_multipart(CRM_STAFF_FORWARD_EMAIL, $emailContent['subject'], $emailContent['html'], $emailContent['text'], 'info@visaagency.in');

echo json_encode(['success' => true, 'message' => 'Your deactivation request has been submitted. Our team will contact you to confirm.', 'requested_at' => $requestedAt]);
