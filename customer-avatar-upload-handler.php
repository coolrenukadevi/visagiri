<?php
/**
 * AJAX JSON handler for uploading/replacing the logged-in customer's own
 * profile photo (customer-profile.php). Mirrors the validation/storage
 * convention of customer-document-upload-handler.php -- allowed
 * extensions/MIME types, size cap, crm_detect_mime_type() fallback,
 * random stored filename -- scoped to uploads/customers/<own id>/ only,
 * and always overwrites/replaces this customer's own single avatar
 * rather than accumulating files.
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
if (!rate_limit_allow($pdo, 'customer-avatar-upload', 10, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many uploads. Please wait a minute and try again.']);
    exit;
}

$customerId = customer_session_id();

if (empty($_FILES['photo']['name']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Please choose a photo to upload.']);
    exit;
}

$allowedExt = ['jpg', 'jpeg', 'png'];
$allowedMime = ['image/jpeg', 'image/png'];
$ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
$mime = crm_detect_mime_type($_FILES['photo']['tmp_name']);

if (!in_array($ext, $allowedExt, true) || !in_array($mime, $allowedMime, true)) {
    echo json_encode(['success' => false, 'message' => 'Only JPG and PNG photos are allowed.']);
    exit;
}
if ($_FILES['photo']['size'] > 3 * 1024 * 1024) {
    echo json_encode(['success' => false, 'message' => 'Photo is too large. Maximum size is 3 MB.']);
    exit;
}

$targetDir = __DIR__ . '/uploads/customers/' . $customerId;
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0770, true);
}

// A customer has exactly one avatar: remove any previous file (the old
// extension may differ from the new one) before saving the replacement,
// rather than letting uploads/customers/<id>/ accumulate every photo
// they've ever uploaded.
$existing = $pdo->prepare('SELECT profile_photo FROM customers WHERE id = ?');
$existing->execute([$customerId]);
$oldPhoto = $existing->fetchColumn();
if ($oldPhoto && is_file($targetDir . '/' . $oldPhoto)) {
    unlink($targetDir . '/' . $oldPhoto);
}

$stored = 'avatar-' . bin2hex(random_bytes(8)) . '.' . $ext;
if (!move_uploaded_file($_FILES['photo']['tmp_name'], $targetDir . '/' . $stored)) {
    echo json_encode(['success' => false, 'message' => 'Could not save the uploaded photo. Please try again.']);
    exit;
}

$pdo->prepare('UPDATE customers SET profile_photo = ?, updated_at = ? WHERE id = ?')
    ->execute([$stored, gmdate('c'), $customerId]);

echo json_encode(['success' => true, 'message' => 'Profile photo updated.']);
