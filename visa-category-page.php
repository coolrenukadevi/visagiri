<?php
/**
 * Front controller for the dedicated /{country-slug}/{category-slug} URLs
 * (e.g. /japan/tourist-visa), reusing the already-built, full per-category
 * template at includes/visa-content/country-visa-page.php -- which existed
 * for the retired /countries/{slug}-{category} URL system but was never
 * actually reachable by a visitor, since countries.php 301-redirects every
 * request there back to the /country-{slug} hub page before this template
 * ever runs.
 *
 * This file is the ONLY thing that changes: it serves that same template at
 * a new, cleaner URL instead. The /country-{slug} hub pages, the
 * /countries/{slug} legacy redirect, and every other route are untouched.
 */
require_once __DIR__ . '/includes/visa-content-db.php';

$countrySlug = trim((string) ($_GET['country'] ?? ''), '/');
$categorySlug = trim((string) ($_GET['category'] ?? ''), '/');

if (!preg_match('#^[a-z0-9-]+$#', $countrySlug) || !preg_match('#^[a-z0-9-]+$#', $categorySlug)) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    return;
}

$pdo = visa_content_db();

$stmt = $pdo->prepare("SELECT cvp.*, c.id AS c_id, c.name AS country_name, c.slug AS country_slug, c.flag AS country_flag,
        vc.id AS vc_id, vc.name AS category_name, vc.slug AS category_slug, vc.default_process_steps_json AS default_process_steps_json
    FROM country_visa_pages cvp
    JOIN countries c ON c.id = cvp.country_id
    JOIN visa_categories vc ON vc.id = cvp.visa_category_id
    WHERE c.slug = ? AND vc.slug = ? AND c.is_active = 1 AND cvp.status = 'published'");
$stmt->execute([$countrySlug, $categorySlug]);
$page = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$page) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    return;
}

require __DIR__ . '/includes/visa-content/country-visa-page.php';
