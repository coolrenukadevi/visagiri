<?php
/**
 * AJAX JSON handler for "Resend Verification Email" on
 * customer-verify-email.php. Rate-limited per the brief's "rate-limit
 * resend requests" -- separately from the signup rate limit, since this
 * endpoint can be hit repeatedly by the same visitor clicking the
 * button, not just once at signup.
 *
 * Anti-enumeration: whether or not an account exists for the submitted
 * email, the response is identical ("if an account is pending
 * verification, we've sent a new link"), so this endpoint can't be used
 * to probe which emails are registered.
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
$email = trim((string) ($_POST['email'] ?? ''));

$generic = ['success' => true, 'message' => 'If an account is pending verification for this email, a new verification link has been sent.'];

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode($generic);
    exit;
}

// Rate-limited per email address (not just per IP) -- a shared office/
// NAT IP shouldn't block everyone else's resend just because one inbox
// got hammered, and this matters more for an auth flow than it did for
// the other public POST endpoints this module already protects.
if (!rate_limit_allow($pdo, 'customer-resend-verify:' . strtolower($email), 3, 300)) {
    echo json_encode($generic);
    exit;
}

$customer = customer_find_by_email($pdo, $email);
if ($customer && $customer['status'] === 'pending_verification') {
    $token = customer_issue_token($pdo, (int) $customer['id'], 'verify_email');
    $verifyUrl = email_base_url() . '/customer-verify-email?token=' . $token;
    $emailContent = render_customer_email_verification_email([
        'customer_name' => $customer['full_name'],
        'verify_url' => $verifyUrl,
        'expires_hours' => (int) (CUSTOMER_VERIFY_TOKEN_TTL_SECONDS / 3600),
    ]);
    email_send_multipart($customer['email'], $emailContent['subject'], $emailContent['html'], $emailContent['text'], 'info@visaagency.in');
}

echo json_encode($generic);
