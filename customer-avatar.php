<?php
/**
 * Gated profile-photo serving -- a customer's own photo is only ever
 * shown to that same logged-in customer (the portal sidebar/topbar
 * avatars), so it's gated exactly like customer-document-download.php
 * rather than served from a public path, even though a profile photo is
 * far less sensitive than a passport scan.
 */
require_once __DIR__ . '/includes/customer-auth.php';
customer_require_login();

$pdo = customer_db();
$customer = customer_find_by_id($pdo, customer_session_id());
if (!$customer || !$customer['profile_photo']) {
    http_response_code(404);
    exit;
}

$path = __DIR__ . '/uploads/customers/' . $customer['id'] . '/' . $customer['profile_photo'];
if (!is_file($path)) {
    http_response_code(404);
    exit;
}

$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$mime = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'][$ext] ?? 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=300');
header('X-Content-Type-Options: nosniff');
readfile($path);
