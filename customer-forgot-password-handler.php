<?php
/**
 * AJAX JSON handler for customer-forgot-password.php. Always returns the
 * same generic response regardless of whether the email is registered,
 * pending verification, or doesn't exist -- so this endpoint can't be
 * used to enumerate accounts. A reset email is only actually sent for
 * an 'active' account.
 */
require_once __DIR__ . '/includes/customer-db.php';
require_once __DIR__ . '/includes/customer-csrf.php';
require_once __DIR__ . '/includes/rate-limit.php';
require_once __DIR__ . '/includes/email/customer-password-reset.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

customer_csrf_require_or_json403();

$pdo = customer_db();
$email = trim((string) ($_POST['email'] ?? ''));

$generic = ['success' => true, 'message' => "If an account exists for that email address, we've sent a password reset link."];

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode($generic);
    exit;
}

if (!rate_limit_allow($pdo, 'customer-forgot-password:' . strtolower($email), 3, 300)) {
    echo json_encode($generic);
    exit;
}

$customer = customer_find_by_email($pdo, $email);
if ($customer && $customer['status'] === 'active') {
    $token = customer_issue_token($pdo, (int) $customer['id'], 'reset_password');
    $resetUrl = email_base_url() . '/customer-reset-password?token=' . $token;
    $emailContent = render_customer_password_reset_email([
        'customer_name' => $customer['full_name'],
        'reset_url' => $resetUrl,
        'expires_minutes' => (int) (CUSTOMER_RESET_TOKEN_TTL_SECONDS / 60),
    ]);
    email_send_multipart($customer['email'], $emailContent['subject'], $emailContent['html'], $emailContent['text'], 'info@visaagency.in');
}

echo json_encode($generic);
