<?php
/**
 * Gated document download for the customer portal -- mirrors
 * admin/document.php's exact pattern (auth check, ownership lookup,
 * readfile()) but scoped to the logged-in customer's own enquiries
 * instead of admin/staff access. This is the only way a customer's
 * uploaded document is ever served; uploads/.htaccess denies every
 * direct request to the raw file path.
 */
require_once __DIR__ . '/includes/customer-auth.php';
customer_require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Invalid document id.');
}

$pdo = customer_db();
$stmt = $pdo->prepare('SELECT d.*, e.enquiry_ref, e.customer_id FROM enquiry_documents d
    JOIN enquiries e ON e.id = d.enquiry_id WHERE d.id = ?');
$stmt->execute([$id]);
$doc = $stmt->fetch(PDO::FETCH_ASSOC);

// Ownership enforced server-side -- a customer changing ?id= in the URL
// to another enquiry's document id gets the identical 404 a genuinely
// missing document would, never a clue that the id belongs to someone
// else (see TEST 11 in the brief: access must be denied server-side,
// not just hidden from the UI).
if (!$doc || (int) $doc['customer_id'] !== customer_session_id()) {
    http_response_code(404);
    exit('Document not found.');
}

$path = __DIR__ . '/uploads/enquiries/' . $doc['enquiry_ref'] . '/' . $doc['stored_filename'];
if (!is_file($path)) {
    http_response_code(404);
    exit('File missing on disk.');
}

header('Content-Type: ' . $doc['file_type']);
header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $doc['original_filename']) . '"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
