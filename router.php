<?php
/**
 * Dev-only router for PHP's built-in server (php -S host:port -t . router.php).
 * Mirrors the clean-URL behaviour of .htaccess, since the built-in server does
 * not read .htaccess. Not used on real Apache/Nginx hosting.
 */
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = __DIR__ . $uri;

if ($uri !== '/' && file_exists($path) && !is_dir($path)) {
    return false; // serve the requested asset as-is (css/js/images/etc.)
}

if ($uri === '/' || $uri === '') {
    require __DIR__ . '/index.php';
    return true;
}

$clean = trim($uri, '/');

// Retired duplicate URLs — mirrors the 301s in .htaccess for local testing.
$retiredRedirects = [
    'news-grid' => '/news',
    'appointment' => '/visa-appointment',
    'why-us' => '/why-choose-us',
    'our-services' => '/visa-services',
    'visa-consultancy-services' => '/visa-services',
    'other-services' => '/travel-services',
];
if (isset($retiredRedirects[$clean])) {
    header('Location: ' . $retiredRedirects[$clean], true, 301);
    return true;
}

if ($clean !== '' && is_dir(__DIR__ . '/' . $clean) && file_exists(__DIR__ . '/' . $clean . '/index.php')) {
    require __DIR__ . '/' . $clean . '/index.php';
    return true;
}

if ($clean === 'sitemap.xml') {
    require __DIR__ . '/sitemap-xml.php';
    return true;
}

if ($clean === 'sitemap-pages.xml') {
    require __DIR__ . '/sitemap-pages-xml.php';
    return true;
}

if ($clean === 'sitemap-countries.xml') {
    require __DIR__ . '/sitemap-countries-xml.php';
    return true;
}

if ($clean === 'sitemap-locations.xml') {
    require __DIR__ . '/sitemap-locations-xml.php';
    return true;
}

if (preg_match('#^countries/([a-z0-9-]+)$#', $clean, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/countries.php';
    return true;
}

if (preg_match('#^visa-consultant/([a-z0-9-]+)/([a-z0-9-]+)$#', $clean, $m)) {
    $_GET['state'] = $m[1];
    $_GET['city'] = $m[2];
    require __DIR__ . '/visa-consultant-city.php';
    return true;
}

if (preg_match('#^visa-consultant/([a-z0-9-]+)$#', $clean, $m)) {
    $_GET['state'] = $m[1];
    require __DIR__ . '/visa-consultant-state.php';
    return true;
}

// Dedicated country x visa-category pages: /japan/tourist-visa, etc. (see .htaccess).
if (preg_match('#^([a-z0-9-]+)/([a-z0-9-]+)$#', $clean, $m)) {
    $_GET['country'] = $m[1];
    $_GET['category'] = $m[2];
    require __DIR__ . '/visa-category-page.php';
    return true;
}

if (preg_match('#^[a-zA-Z0-9_-]+$#', $clean) && file_exists(__DIR__ . '/' . $clean . '.php')) {
    require __DIR__ . '/' . $clean . '.php';
    return true;
}

http_response_code(404);
require __DIR__ . '/404.php';
return true;
