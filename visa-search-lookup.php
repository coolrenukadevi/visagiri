<?php
/**
 * Read-only JSON lookup used by the homepage visa search widget to resolve
 * a country + visa-category selection to the correct destination URL.
 */
require_once __DIR__ . '/includes/visa-content-db.php';
header('Content-Type: application/json');

$pdo = visa_content_db();
$countrySlug = trim((string) ($_GET['country'] ?? ''));
$categorySlug = trim((string) ($_GET['category'] ?? ''));

if (!preg_match('#^[a-z0-9-]+$#', $countrySlug)) {
    echo json_encode(['ok' => false]);
    return;
}

$countryStmt = $pdo->prepare('SELECT id, name FROM countries WHERE slug = ? AND is_active = 1');
$countryStmt->execute([$countrySlug]);
$country = $countryStmt->fetch(PDO::FETCH_ASSOC);

if (!$country) {
    echo json_encode(['ok' => false]);
    return;
}

/* visa_resolve_category_route() confirms a published route exists before
   returning anything -- never silently falls back to a hub-page anchor for
   a category that was never actually found. */
if ($categorySlug !== '' && preg_match('#^[a-z0-9-]+$#', $categorySlug)) {
    $route = visa_resolve_category_route($pdo, $countrySlug, $categorySlug);
    if ($route) {
        echo json_encode(['ok' => true, 'type' => 'page', 'url' => $route['url']]);
        return;
    }
}

echo json_encode([
    'ok' => true,
    'type' => 'hub',
    'url' => '/country-' . $countrySlug,
    'note' => 'Detailed information for this visa category is being finalised for ' . $country['name'] . '. Here\'s what we have so far, or talk to a consultant.',
]);
