<?php
/**
 * Data export -- streams a JSON download of everything real this
 * customer's own account holds: profile fields, travellers, saved
 * countries, visa checklists, support tickets, and enquiries. Never
 * the password hash, and never another customer's data (every query
 * below is scoped to customer_session_id()).
 *
 * This is a plain GET download (not an AJAX POST) since it's a
 * same-origin, idempotent read triggered by following a link -- the
 * CSRF risk a state-changing POST carries doesn't apply here.
 */
require_once __DIR__ . '/includes/customer-db.php';
require_once __DIR__ . '/includes/customer-auth.php';
require_once __DIR__ . '/includes/customer-travellers-db.php';
require_once __DIR__ . '/includes/customer-saved-countries-db.php';
require_once __DIR__ . '/includes/customer-checklists-db.php';
require_once __DIR__ . '/includes/customer-support-db.php';

customer_require_login();

$pdo = customer_db();
$customerId = customer_session_id();
$customer = customer_find_by_id($pdo, $customerId);
unset($customer['password_hash']);

customer_travellers_db();
customer_saved_countries_db();
customer_checklist_db();
customer_support_db();

$enquiriesStmt = $pdo->prepare('SELECT * FROM enquiries WHERE customer_id = ? ORDER BY created_at DESC');
$enquiriesStmt->execute([$customerId]);

$ticketsStmt = $pdo->prepare('SELECT * FROM support_tickets WHERE customer_id = ? ORDER BY created_at DESC');
$ticketsStmt->execute([$customerId]);

$export = [
    'exported_at' => gmdate('c'),
    'profile' => $customer,
    'travellers' => customer_travellers_list($pdo, $customerId),
    'saved_countries' => customer_saved_countries_list($pdo, $customerId),
    'visa_checklists' => customer_checklist_list($pdo, $customerId),
    'support_tickets' => $ticketsStmt->fetchAll(PDO::FETCH_ASSOC),
    'enquiries' => $enquiriesStmt->fetchAll(PDO::FETCH_ASSOC),
];

$filename = 'visaagency-my-data-' . gmdate('Y-m-d') . '.json';
header('Content-Type: application/json');
header('Content-Disposition: attachment; filename="' . $filename . '"');
echo json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
