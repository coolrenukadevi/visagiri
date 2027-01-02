<?php
/**
 * Read-only JSON lookup for b2b-embassy-directory.php. Returns every
 * published visa-category page for one destination country that has
 * real authority/application-centre data -- reuses the exact same
 * country_visa_pages columns visa-checklist-lookup.php already reads
 * (authority_name, authority_url, application_centre, application_method),
 * just grouped by country across all categories instead of resolved for
 * one category at a time.
 */
require_once __DIR__ . '/includes/partner-auth.php';
require_once __DIR__ . '/includes/visa-content-db.php';
partner_require_login();

header('Content-Type: application/json');

$countrySlug = trim((string) ($_GET['country'] ?? ''));
if (!preg_match('#^[a-z0-9-]+$#', $countrySlug)) {
    echo json_encode(['ok' => false]);
    return;
}

$pdo = visa_content_db();
$stmt = $pdo->prepare("SELECT cvp.page_slug, cvp.authority_name, cvp.authority_url, cvp.application_centre,
        cvp.application_method, cvp.processing_time_text,
        c.name AS country_name, c.slug AS country_slug, c.flag AS country_flag,
        vc.name AS category_name, vc.slug AS category_slug
    FROM country_visa_pages cvp
    JOIN countries c ON c.id = cvp.country_id
    JOIN visa_categories vc ON vc.id = cvp.visa_category_id
    WHERE c.slug = ? AND cvp.status = 'published'
      AND ((cvp.authority_name IS NOT NULL AND cvp.authority_name != '')
        OR (cvp.application_centre IS NOT NULL AND cvp.application_centre != ''))
    ORDER BY vc.name ASC");
$stmt->execute([$countrySlug]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$rows) {
    echo json_encode(['ok' => false]);
    return;
}

$entries = array_map(function ($r) {
    return [
        'category_name' => $r['category_name'],
        'category_slug' => $r['category_slug'],
        'authority_name' => $r['authority_name'] ?: null,
        'authority_url' => $r['authority_url'] ?: null,
        'application_centre' => $r['application_centre'] ?: null,
        'application_method' => $r['application_method'] ?: null,
        'processing_time_text' => $r['processing_time_text'] ?: null,
        'page_url' => visa_category_page_url($r['country_slug'], $r['category_slug']),
    ];
}, $rows);

echo json_encode([
    'ok' => true,
    'country_name' => $rows[0]['country_name'],
    'country_flag' => $rows[0]['country_flag'],
    'entries' => $entries,
]);
