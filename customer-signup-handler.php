<?php
/**
 * AJAX JSON handler for customer-signup.php. Validates, creates a
 * pending_verification account (never a duplicate -- see TEST 6 in the
 * brief), issues a verify_email token and sends the verification email.
 * Never activates the account here -- that only happens in
 * customer-verify-email.php once the link is actually clicked.
 */
require_once __DIR__ . '/includes/customer-db.php';
require_once __DIR__ . '/includes/customer-csrf.php';
require_once __DIR__ . '/includes/rate-limit.php';
require_once __DIR__ . '/includes/email/customer-email-verification.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

customer_csrf_require_or_json403();

$pdo = customer_db();
if (!rate_limit_allow($pdo, 'customer-signup', 8, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait a minute and try again.']);
    exit;
}

// Honeypot -- a real visitor never sees or fills this field.
if (trim((string) ($_POST['website_hp'] ?? '')) !== '') {
    echo json_encode(['success' => false, 'message' => 'Something went wrong. Please try again.']);
    exit;
}

$fullName = trim((string) ($_POST['full_name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$countryCode = trim((string) ($_POST['country_code'] ?? '+91'));
$mobile = preg_replace('/\D/', '', (string) ($_POST['mobile'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$confirmPassword = (string) ($_POST['confirm_password'] ?? '');
$terms = !empty($_POST['terms']);

$errors = [];
if ($fullName === '' || mb_strlen($fullName) > 120) {
    $errors['full_name'] = 'Please enter your full name.';
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
    $errors['email'] = 'Please enter a valid email address.';
}
if (!preg_match('/^\+\d{1,4}$/', $countryCode)) {
    $countryCode = '+91';
}
if ($mobile === '' || strlen($mobile) < 7 || strlen($mobile) > 14) {
    $errors['mobile'] = 'Please enter a valid mobile number.';
}
if (strlen($password) < 8) {
    $errors['password'] = 'Password must be at least 8 characters.';
}
if ($password !== $confirmPassword) {
    $errors['confirm_password'] = 'Passwords do not match.';
}
if (!$terms) {
    $errors['terms'] = 'Please accept the Terms & Conditions and Privacy Policy.';
}

if ($errors) {
    echo json_encode(['success' => false, 'message' => 'Please correct the highlighted fields.', 'errors' => $errors]);
    exit;
}

$existing = customer_find_by_email($pdo, $email);
if ($existing) {
    if ($existing['status'] === 'pending_verification') {
        echo json_encode([
            'success' => false,
            'message' => 'An account with this email is already registered and awaiting email verification.',
            'code' => 'pending_exists',
            'redirect' => 'customer-verify-email?email=' . urlencode($email),
        ]);
        exit;
    }
    echo json_encode([
        'success' => false,
        'message' => 'An account with this email already exists. Please login, or use "Forgot password" if you need to reset it.',
        'code' => 'account_exists',
    ]);
    exit;
}

$customer = customer_create($pdo, $fullName, $email, $countryCode, $mobile, $password);

$token = customer_issue_token($pdo, (int) $customer['id'], 'verify_email');
$verifyUrl = email_base_url() . '/customer-verify-email?token=' . $token;

$emailContent = render_customer_email_verification_email([
    'customer_name' => $fullName,
    'verify_url' => $verifyUrl,
    'expires_hours' => (int) (CUSTOMER_VERIFY_TOKEN_TTL_SECONDS / 3600),
]);
email_send_multipart($email, $emailContent['subject'], $emailContent['html'], $emailContent['text'], 'info@visaagency.in');

echo json_encode([
    'success' => true,
    'message' => 'Account created. Please verify your email to activate it.',
    'redirect' => 'customer-verify-email?email=' . urlencode($email),
]);
