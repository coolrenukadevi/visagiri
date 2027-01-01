<?php
/**
 * AJAX JSON handler for customer-reset-password.php. Validates the
 * token (again -- the GET page already checked it to decide which view
 * to render, but that check and this POST can be arbitrarily far apart
 * in time, so it must be re-verified here rather than trusted from the
 * page load), sets the new password, consumes the token, and sends the
 * password-changed confirmation email.
 */
require_once __DIR__ . '/includes/customer-db.php';
require_once __DIR__ . '/includes/customer-csrf.php';
require_once __DIR__ . '/includes/rate-limit.php';
require_once __DIR__ . '/includes/email/customer-password-changed.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

customer_csrf_require_or_json403();

$pdo = customer_db();
if (!rate_limit_allow($pdo, 'customer-reset-password', 10, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait a minute and try again.']);
    exit;
}

$token = trim((string) ($_POST['token'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$confirmPassword = (string) ($_POST['confirm_password'] ?? '');

$errors = [];
if (strlen($password) < 8) {
    $errors['password'] = 'Password must be at least 8 characters.';
}
if ($password !== $confirmPassword) {
    $errors['confirm_password'] = 'Passwords do not match.';
}
if ($errors) {
    echo json_encode(['success' => false, 'message' => 'Please correct the highlighted fields.', 'errors' => $errors]);
    exit;
}

$lookup = customer_lookup_token($pdo, $token, 'reset_password');
if (!$lookup['ok']) {
    $messages = [
        'expired' => 'This reset link has expired. Please request a new one.',
        'used' => 'This reset link has already been used. Please request a new one.',
        'invalid' => 'This reset link is invalid. Please request a new one.',
    ];
    echo json_encode(['success' => false, 'message' => $messages[$lookup['reason']] ?? $messages['invalid'], 'code' => $lookup['reason']]);
    exit;
}

customer_consume_token($pdo, $lookup['token']['id']);
customer_set_password($pdo, (int) $lookup['customer']['id'], $password);

$changedAt = gmdate('j F Y, g:i A') . ' UTC';
$emailContent = render_customer_password_changed_email([
    'customer_name' => $lookup['customer']['full_name'],
    'changed_at' => $changedAt,
]);
email_send_multipart($lookup['customer']['email'], $emailContent['subject'], $emailContent['html'], $emailContent['text'], 'info@visaagency.in');

echo json_encode(['success' => true, 'message' => 'Your password has been updated successfully.']);
