<?php
/**
 * AJAX JSON handler: customer-saved-countries.php's save/unsave actions.
 * country_id is re-validated server-side against the real, active
 * countries table -- the <select> only ever offers real options, but
 * this never trusts that alone.
 */
require_once __DIR__ . '/includes/customer-saved-countries-db.php';
require_once __DIR__ . '/includes/customer-auth.php';
require_once __DIR__ . '/includes/customer-csrf.php';
require_once __DIR__ . '/includes/rate-limit.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

customer_require_login();
customer_csrf_require_or_json403();

$pdo = customer_saved_countries_db();
if (!rate_limit_allow($pdo, 'customer-saved-country-toggle', 30, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait a minute and try again.']);
    exit;
}

$customerId = customer_session_id();
$countryId = filter_input(INPUT_POST, 'country_id', FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? 'save';

if (!$countryId) {
    echo json_encode(['success' => false, 'message' => 'Please select a country.']);
    exit;
}

if ($action === 'unsave') {
    customer_unsave_country($pdo, $customerId, $countryId);
    echo json_encode(['success' => true]);
    exit;
}

if (!customer_save_country($pdo, $customerId, $countryId)) {
    echo json_encode(['success' => false, 'message' => 'That country is not available.']);
    exit;
}

echo json_encode(['success' => true]);
