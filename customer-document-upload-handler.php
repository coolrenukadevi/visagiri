<?php
/**
 * AJAX JSON handler for uploading a document to one of the logged-in
 * customer's own enquiries (customer-enquiry-detail.php). Mirrors
 * admin/enquiry.php's upload_document action exactly -- same allowed
 * extensions/MIME types/size cap, same crm_detect_mime_type() fallback,
 * same uploads/enquiries/<ref>/ storage path and random stored filename
 * -- the one difference is the ownership check: this can only ever
 * write into an enquiry that belongs to the logged-in customer.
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

customer_require_login();
customer_csrf_require_or_json403();

$pdo = customer_db();
if (!rate_limit_allow($pdo, 'customer-document-upload', 20, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many uploads. Please wait a minute and try again.']);
    exit;
}

$enquiryRef = trim((string) ($_POST['enquiry_ref'] ?? ''));
$category = trim((string) ($_POST['category'] ?? 'Other Documents'));
if (!in_array($category, CRM_DOC_CATEGORIES, true)) {
    $category = 'Other Documents';
}

$stmt = $pdo->prepare('SELECT * FROM enquiries WHERE enquiry_ref = ? AND customer_id = ?');
$stmt->execute([$enquiryRef, customer_session_id()]);
$enquiry = $stmt->fetch(PDO::FETCH_ASSOC);

// Identical 404-style response whether the ref doesn't exist at all or
// belongs to someone else -- no enumeration signal either way.
if (!$enquiry) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Enquiry not found.']);
    exit;
}

if (empty($_FILES['document']['name']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Please choose a file to upload.']);
    exit;
}

$allowedExt = ['pdf', 'jpg', 'jpeg', 'png'];
$allowedMime = ['application/pdf', 'image/jpeg', 'image/png'];
$name = $_FILES['document']['name'];
$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
$mime = crm_detect_mime_type($_FILES['document']['tmp_name']);

if (!in_array($ext, $allowedExt, true) || !in_array($mime, $allowedMime, true)) {
    echo json_encode(['success' => false, 'message' => 'Only PDF, JPG, JPEG and PNG files are allowed.']);
    exit;
}
if ($_FILES['document']['size'] > 5 * 1024 * 1024) {
    echo json_encode(['success' => false, 'message' => 'File is too large. Maximum size is 5 MB.']);
    exit;
}

$targetDir = __DIR__ . '/uploads/enquiries/' . $enquiry['enquiry_ref'];
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0770, true);
}
$stored = bin2hex(random_bytes(10)) . '.' . $ext;
if (!move_uploaded_file($_FILES['document']['tmp_name'], $targetDir . '/' . $stored)) {
    echo json_encode(['success' => false, 'message' => 'Could not save the uploaded file. Please try again.']);
    exit;
}

$pdo->prepare('INSERT INTO enquiry_documents (enquiry_id, category, original_filename, stored_filename, file_type, file_size, status, uploaded_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
    ->execute([$enquiry['id'], $category, $name, $stored, $mime, $_FILES['document']['size'], 'Uploaded', gmdate('c')]);

crm_log_activity($pdo, (int) $enquiry['id'], $enquiry['full_name'], "uploaded document: $category ($name)");

echo json_encode(['success' => true, 'message' => 'Document uploaded successfully.']);
