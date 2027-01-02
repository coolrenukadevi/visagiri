<?php
/**
 * AJAX JSON handler: change password from the Security & Privacy tab.
 * Re-authenticates with the current password before setting a new one
 * -- this is the one path in the app where a customer changes their
 * own password while already logged in, so (unlike the forgot-password
 * reset flow, which proves identity via an emailed token instead)
 * proof of identity here means the current password itself.
 */
require_once __DIR__ . '/includes/customer-db.php';
require_once __DIR__ . '/includes/customer-auth.php';
require_once __DIR__ . '/includes/customer-csrf.php';
require_once __DIR__ . '/includes/rate-limit.php';
require_once __DIR__ . '/includes/email/customer-password-changed.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

customer_require_login();
customer_csrf_require_or_json403();

$pdo = customer_db();
if (!rate_limit_allow($pdo, 'customer-security-password', 10, 60)) {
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

$currentPassword = (string) ($_POST['current_password'] ?? '');
$newPassword = (string) ($_POST['new_password'] ?? '');
$confirmPassword = (string) ($_POST['confirm_new_password'] ?? '');

$errors = [];
if (!password_verify($currentPassword, $customer['password_hash'])) {
    $errors['current_password'] = 'Your current password is incorrect.';
}
if (strlen($newPassword) < 8) {
    $errors['new_password'] = 'New password must be at least 8 characters.';
}
if ($newPassword !== $confirmPassword) {
    $errors['confirm_new_password'] = 'Passwords do not match.';
}
if (!$errors && $currentPassword === $newPassword) {
    $errors['new_password'] = 'New password must be different from your current password.';
}
if ($errors) {
    echo json_encode(['success' => false, 'message' => 'Please correct the highlighted fields.', 'errors' => $errors]);
    exit;
}

customer_set_password($pdo, (int) $customer['id'], $newPassword);

$changedAt = gmdate('j F Y, g:i A') . ' UTC';
$emailContent = render_customer_password_changed_email([
    'customer_name' => $customer['full_name'],
    'changed_at' => $changedAt,
]);
email_send_multipart($customer['email'], $emailContent['subject'], $emailContent['html'], $emailContent['text'], 'info@visaagency.in');

echo json_encode(['success' => true, 'message' => 'Your password has been updated successfully.']);
