<?php
/**
 * POST-only AJAX endpoint backing the "Save to My Checklists" button on
 * b2b-visa-information.php and the "Remove" action on
 * b2b-visa-checklists.php. Always resolves country+category slugs to a
 * country_visa_page_id server-side (never trusts a raw id from the
 * client) and scopes every write to partner_id() -- the same tenant-
 * isolation pattern every other B2B page in this portal follows.
 */
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/includes/partner-auth.php';
require_once __DIR__ . '/includes/b2b-csrf.php';
require_once __DIR__ . '/includes/b2b-db.php';
require_once __DIR__ . '/includes/visa-content-db.php';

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
$pid = partner_id();
$action = trim($_POST['action'] ?? 'save');

if ($action === 'remove') {
    $checklistId = (int) ($_POST['checklist_id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM b2b_partner_checklists WHERE id = ? AND partner_id = ?');
    $stmt->execute([$checklistId, $pid]);
    echo json_encode(['success' => true, 'message' => 'Removed from My Checklists.']);
    exit;
}

$countrySlug = trim((string) ($_POST['country_slug'] ?? ''));
$categorySlug = trim((string) ($_POST['category_slug'] ?? ''));

if (!preg_match('#^[a-z0-9-]+$#', $countrySlug) || !preg_match('#^[a-z0-9-]+$#', $categorySlug)) {
    echo json_encode(['success' => false, 'message' => 'Invalid selection.']);
    exit;
}

$vicPdo = visa_content_db();
$pageStmt = $vicPdo->prepare("SELECT cvp.id
    FROM country_visa_pages cvp
    JOIN countries c ON c.id = cvp.country_id
    JOIN visa_categories vc ON vc.id = cvp.visa_category_id
    WHERE c.slug = ? AND vc.slug = ? AND cvp.status = 'published'");
$pageStmt->execute([$countrySlug, $categorySlug]);
$pageId = $pageStmt->fetchColumn();

if (!$pageId) {
    echo json_encode(['success' => false, 'message' => 'No published information found for that selection.']);
    exit;
}

$stmt = $pdo->prepare('INSERT OR IGNORE INTO b2b_partner_checklists (partner_id, country_visa_page_id, saved_by_user_id, created_at) VALUES (?, ?, ?, ?)');
$stmt->execute([$pid, (int) $pageId, partner_user_id(), gmdate('c')]);

echo json_encode(['success' => true, 'message' => 'Saved to My Checklists.']);
