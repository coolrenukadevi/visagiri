<?php
/**
 * AJAX JSON handler for uploading/replacing the logged-in partner's own
 * company logo (b2b-profile.php). Mirrors customer-avatar-upload-handler.php's
 * validation/storage convention (allowed extensions, size cap,
 * crm_detect_mime_type() fallback, random stored filename, always
 * replaces the single existing logo rather than accumulating files) --
 * but, unlike a customer's personal photo, a company logo is shown in
 * two different authenticated contexts (the partner's own portal sidebar,
 * and the internal admin's Company Information tab) and isn't
 * confidential, so it's deliberately served as a plain static file
 * (see uploads/b2b-logos/) rather than gated behind a streaming endpoint
 * the way customer-avatar.php gates a personal photo.
 */
require_once __DIR__ . '/includes/partner-auth.php';
require_once __DIR__ . '/includes/b2b-csrf.php';
require_once __DIR__ . '/includes/rate-limit.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (!partner_id()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in again.']);
    exit;
}
b2b_csrf_require_or_json403();

$pdo = b2b_db();
if (!rate_limit_allow($pdo, 'b2b-logo-upload', 10, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many uploads. Please wait a minute and try again.']);
    exit;
}

$partnerId = partner_id();

if (empty($_FILES['logo_file']['name']) || $_FILES['logo_file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Please choose a logo image to upload.']);
    exit;
}

$allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
$allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'];
$ext = strtolower(pathinfo($_FILES['logo_file']['name'], PATHINFO_EXTENSION));
// SVG is a text format -- crm_detect_mime_type()'s finfo-based sniff
// handles it inconsistently across hosts, so it's accepted by extension
// (still safe: served with a fixed image/svg+xml header, not executed).
$mime = $ext === 'svg' ? 'image/svg+xml' : crm_detect_mime_type($_FILES['logo_file']['tmp_name']);

if (!in_array($ext, $allowedExt, true) || !in_array($mime, $allowedMime, true)) {
    echo json_encode(['success' => false, 'message' => 'Only JPG, PNG, WEBP or SVG images are allowed.']);
    exit;
}
if ($_FILES['logo_file']['size'] > 2 * 1024 * 1024) {
    echo json_encode(['success' => false, 'message' => 'Logo is too large. Maximum size is 2 MB.']);
    exit;
}

$targetDir = __DIR__ . '/uploads/b2b-logos/' . $partnerId;
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0755, true);
}

$existing = $pdo->prepare('SELECT company_logo FROM b2b_partners WHERE id = ?');
$existing->execute([$partnerId]);
$oldLogo = $existing->fetchColumn();
if ($oldLogo) {
    $oldPath = __DIR__ . '/uploads/b2b-logos/' . $partnerId . '/' . basename($oldLogo);
    if (is_file($oldPath)) {
        unlink($oldPath);
    }
}

$stored = 'logo-' . bin2hex(random_bytes(8)) . '.' . $ext;
if (!move_uploaded_file($_FILES['logo_file']['tmp_name'], $targetDir . '/' . $stored)) {
    echo json_encode(['success' => false, 'message' => 'Could not save the uploaded logo. Please try again.']);
    exit;
}

$publicPath = 'uploads/b2b-logos/' . $partnerId . '/' . $stored;
$pdo->prepare('UPDATE b2b_partners SET company_logo = ?, updated_at = ? WHERE id = ?')
    ->execute([$publicPath, gmdate('c'), $partnerId]);

echo json_encode(['success' => true, 'message' => 'Company logo updated.', 'logo_url' => $publicPath]);
