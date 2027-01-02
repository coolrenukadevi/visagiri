<?php
/**
 * AJAX JSON handler: customer-profile.php's Contact Details tab
 * "Change Email" action. Sends a confirmation link to the NEW address;
 * customers.email (the verified login address) is untouched until that
 * link is clicked -- see customer_request_email_change() in
 * includes/customer-db.php and customer-verify-email-change.php.
 */
require_once __DIR__ . '/includes/customer-auth.php';
require_once __DIR__ . '/includes/customer-csrf.php';
require_once __DIR__ . '/includes/rate-limit.php';
require_once __DIR__ . '/includes/email/customer-email-change-confirmation.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

customer_require_login();
customer_csrf_require_or_json403();

$pdo = customer_db();
if (!rate_limit_allow($pdo, 'customer-email-change', 5, 300)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait a few minutes and try again.']);
    exit;
}

$customerId = customer_session_id();
$newEmail = trim((string) ($_POST['new_email'] ?? ''));

if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

$customer = customer_find_by_id($pdo, $customerId);
if (strcasecmp($newEmail, $customer['email']) === 0) {
    echo json_encode(['success' => false, 'message' => 'That is already your current login email.']);
    exit;
}

$token = customer_request_email_change($pdo, $customerId, $newEmail);
if ($token === null) {
    // Same message whether the address is free or already registered to
    // someone else -- no account-enumeration signal via this form.
    echo json_encode(['success' => false, 'message' => 'That email address could not be used. Please try a different one.']);
    exit;
}

$confirmUrl = email_base_url() . '/customer-verify-email-change?token=' . $token;
$emailContent = render_customer_email_change_confirmation_email([
    'customer_name' => $customer['full_name'],
    'new_email' => $newEmail,
    'confirm_url' => $confirmUrl,
    'expires_hours' => (int) (CUSTOMER_VERIFY_TOKEN_TTL_SECONDS / 3600),
]);
email_send_multipart($newEmail, $emailContent['subject'], $emailContent['html'], $emailContent['text'], 'info@visaagency.in');

echo json_encode(['success' => true, 'message' => "We've sent a confirmation link to $newEmail. Your login email won't change until you click it."]);
