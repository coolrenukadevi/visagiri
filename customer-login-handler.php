<?php
/**
 * AJAX JSON handler for customer-login.php. Thin wrapper around
 * customer_attempt_login() (includes/customer-auth.php), which already
 * implements the no-enumeration generic-failure + per-account lockout
 * logic -- this file just adds CSRF + an IP-level rate limit on top,
 * same layering as every other public POST endpoint in this codebase.
 */
require_once __DIR__ . '/includes/customer-auth.php';
require_once __DIR__ . '/includes/customer-csrf.php';
require_once __DIR__ . '/includes/rate-limit.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

customer_csrf_require_or_json403();

$pdo = customer_db();
if (!rate_limit_allow($pdo, 'customer-login', 15, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait a minute and try again.']);
    exit;
}

$identifier = trim((string) ($_POST['identifier'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$rememberMe = !empty($_POST['remember_me']);

if ($identifier === '' || $password === '') {
    echo json_encode(['success' => false, 'message' => 'Please enter your email/mobile and password.']);
    exit;
}

$result = customer_attempt_login($identifier, $password, $rememberMe);

if ($result['success']) {
    echo json_encode(['success' => true, 'redirect' => 'customer-dashboard.php']);
    exit;
}

echo json_encode($result);
