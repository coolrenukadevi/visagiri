<?php
/**
 * Outputs a JSON list of URLs to exercise for the regression sweep
 * (tests/regression-sweep.js) -- used directly as a CLI script so the
 * sweep always tests real, currently-published content instead of a
 * hardcoded list that silently goes stale (or 404s) as countries and
 * categories are added, researched or retired over time.
 *
 * Static page types are a fixed list; the country x visa-category
 * sample is pulled live from country_visa_pages so it always reflects
 * what's actually published right now. Run standalone to inspect:
 *   php tests/sample-urls.php
 */

require_once __DIR__ . '/../includes/visa-content-db.php';

$pdo = visa_content_db();

$urls = [
    '/',
    '/about',
    '/contact',
    '/visa-services',
    '/travel-services',
    '/apostille',
    '/forex',
    '/country-list',
    '/news',
    '/resources',
    '/visa-consultant/bihar/patna',
];

// One country/category combo per distinct visa category (spread across
// categories, not just N tourist-visa pages), so the sweep actually
// exercises different template branches (e.g. the zero-document and
// long-name fallback paths this session has hit before).
$stmt = $pdo->query("
    SELECT c.slug AS country_slug, vc.slug AS category_slug
    FROM country_visa_pages cvp
    JOIN countries c ON c.id = cvp.country_id
    JOIN visa_categories vc ON vc.id = cvp.visa_category_id
    WHERE cvp.status = 'published'
    GROUP BY vc.slug
    HAVING cvp.id = MIN(cvp.id)
    ORDER BY vc.sort_order
");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $urls[] = '/' . $row['country_slug'] . '/' . $row['category_slug'];
}

// A couple of known edge cases worth always re-checking if they still
// exist: a long country name (wrapping/overflow risk) and a page with
// zero documents (must show the honest fallback message, never a blank
// checklist or another category's data).
$edgeCases = $pdo->query("
    SELECT c.slug AS country_slug, vc.slug AS category_slug
    FROM country_visa_pages cvp
    JOIN countries c ON c.id = cvp.country_id
    JOIN visa_categories vc ON vc.id = cvp.visa_category_id
    WHERE cvp.status = 'published' AND c.slug IN ('cook-islands', 'georgia')
    GROUP BY c.slug
    HAVING cvp.id = MIN(cvp.id)
")->fetchAll(PDO::FETCH_ASSOC);
foreach ($edgeCases as $row) {
    $urls[] = '/' . $row['country_slug'] . '/' . $row['category_slug'];
}

// A deliberately-invalid URL: must 404, never silently render another
// country/category's content or throw an uncaught error.
$urls[] = '/not-a-real-country/not-a-real-category';

echo json_encode(array_values(array_unique($urls)), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
