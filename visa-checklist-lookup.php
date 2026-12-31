<?php
/**
 * Read-only JSON lookup used by the homepage "Build your document list"
 * widget to resolve a country + visa-category selection to the real,
 * researched document list and application channel (VFS/BLS/Consulate/
 * Embassy direct) for that specific country, instead of a generic
 * one-size-fits-all checklist.
 */
require_once __DIR__ . '/includes/visa-content-db.php';
header('Content-Type: application/json');

$pdo = visa_content_db();
$countrySlug = trim((string) ($_GET['country'] ?? ''));
$categorySlug = trim((string) ($_GET['category'] ?? ''));

if (!preg_match('#^[a-z0-9-]+$#', $countrySlug) || !preg_match('#^[a-z0-9-]+$#', $categorySlug)) {
    echo json_encode(['ok' => false]);
    return;
}

$stmt = $pdo->prepare("SELECT cvp.id, cvp.page_slug, cvp.application_method, cvp.application_centre,
        cvp.authority_name, cvp.processing_time_text, cvp.government_fee_text,
        c.name AS country_name, vc.name AS category_name
    FROM country_visa_pages cvp
    JOIN countries c ON c.id = cvp.country_id
    JOIN visa_categories vc ON vc.id = cvp.visa_category_id
    WHERE c.slug = ? AND vc.slug = ? AND cvp.status = 'published'");
$stmt->execute([$countrySlug, $categorySlug]);
$page = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$page) {
    echo json_encode(['ok' => false]);
    return;
}

$docStmt = $pdo->prepare('SELECT label, requirement_level FROM visa_documents WHERE country_visa_page_id = ? ORDER BY sort_order ASC, id ASC');
$docStmt->execute([$page['id']]);
$documents = $docStmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'ok' => true,
    'country' => $page['country_name'],
    'category' => $page['category_name'],
    'documents' => $documents,
    'application_centre' => $page['application_centre'] ?: null,
    'application_method' => $page['application_method'] ?: null,
    'authority_name' => $page['authority_name'] ?: null,
    'processing_time_text' => $page['processing_time_text'] ?: null,
    'government_fee_text' => $page['government_fee_text'] ?: null,
    /* /country-{slug}#{category-slug}, not visa_country_page_url()'s retired
       /countries/{slug}-{category} path -- see the note in
       visa-search-lookup.php for why that always 301-redirects away from
       the category-specific section. */
    'page_url' => '/country-' . $countrySlug . '#' . $categorySlug,
]);
