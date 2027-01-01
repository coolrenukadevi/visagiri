<?php
/**
 * CSRF protection for the customer login/signup/verification module.
 * Exact copy of the pattern in includes/b2b-csrf.php, with its own
 * $_SESSION key ('customer_csrf_token') so a customer session and a
 * B2B/admin session in the same browser never share or collide on
 * tokens, matching how every other domain in this codebase (partner,
 * forex customer, admin) keeps its own separate session namespace.
 */

function customer_csrf_token(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['customer_csrf_token'])) {
        $_SESSION['customer_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['customer_csrf_token'];
}

function customer_csrf_field(): string
{
    return '<input type="hidden" name="customer_csrf" value="' . htmlspecialchars(customer_csrf_token()) . '">';
}

function customer_csrf_valid(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $expected = $_SESSION['customer_csrf_token'] ?? '';
    $submitted = $_POST['customer_csrf'] ?? '';
    return $expected !== '' && $submitted !== '' && hash_equals($expected, $submitted);
}

/** For JSON AJAX endpoints -- matches b2b_csrf_require_or_json403()'s response shape. */
function customer_csrf_require_or_json403(): void
{
    if (customer_csrf_valid()) {
        return;
    }
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Security check failed. Please refresh the page and try again.']);
    exit;
}
