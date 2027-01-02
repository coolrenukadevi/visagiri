<?php
/**
 * Saved Countries -- lets a customer bookmark a real destination country
 * from the site's own countries catalog (includes/visa-content-db.php),
 * for quick access to its visa categories later. No invented countries
 * or categories -- every link this produces points at a real, published
 * country_visa_pages row.
 */
require_once __DIR__ . '/customer-db.php';
require_once __DIR__ . '/visa-content-db.php';

function customer_saved_countries_db(): PDO
{
    static $migrated = false;
    $pdo = customer_db();
    visa_content_db();
    if ($migrated) {
        return $pdo;
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS customer_saved_countries (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE CASCADE,
        country_id INTEGER NOT NULL REFERENCES countries(id) ON DELETE CASCADE,
        created_at TEXT NOT NULL,
        UNIQUE(customer_id, country_id)
    )");

    $migrated = true;
    return $pdo;
}

function customer_saved_countries_list(PDO $pdo, int $customerId): array
{
    $stmt = $pdo->prepare('SELECT sc.id AS saved_id, sc.created_at, c.id AS country_id, c.name, c.slug
        FROM customer_saved_countries sc JOIN countries c ON c.id = sc.country_id
        WHERE sc.customer_id = ? ORDER BY sc.created_at DESC');
    $stmt->execute([$customerId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/** Real published visa categories for a country, each with the exact /{country-slug}/{category-slug} URL the site already uses. */
function customer_country_categories(PDO $pdo, int $countryId): array
{
    $stmt = $pdo->prepare("SELECT vc.name AS category_name, vc.slug AS category_slug, c.slug AS country_slug
        FROM country_visa_pages cvp
        JOIN visa_categories vc ON vc.id = cvp.visa_category_id
        JOIN countries c ON c.id = cvp.country_id
        WHERE cvp.country_id = ? AND cvp.status = 'published'
        ORDER BY vc.sort_order, vc.name");
    $stmt->execute([$countryId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function customer_countries_available_to_save(PDO $pdo, int $customerId): array
{
    $stmt = $pdo->prepare("SELECT id, name FROM countries
        WHERE is_active = 1 AND id NOT IN (SELECT country_id FROM customer_saved_countries WHERE customer_id = ?)
        ORDER BY name");
    $stmt->execute([$customerId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/** Returns true if now saved, false if the country id wasn't real/active. Idempotent. */
function customer_save_country(PDO $pdo, int $customerId, int $countryId): bool
{
    $valid = $pdo->prepare('SELECT 1 FROM countries WHERE id = ? AND is_active = 1');
    $valid->execute([$countryId]);
    if (!$valid->fetchColumn()) {
        return false;
    }
    $pdo->prepare('INSERT INTO customer_saved_countries (customer_id, country_id, created_at) VALUES (?, ?, ?) ON CONFLICT(customer_id, country_id) DO NOTHING')
        ->execute([$customerId, $countryId, gmdate('c')]);
    return true;
}

function customer_unsave_country(PDO $pdo, int $customerId, int $countryId): void
{
    $pdo->prepare('DELETE FROM customer_saved_countries WHERE customer_id = ? AND country_id = ?')->execute([$customerId, $countryId]);
}

/** Real country record (capital/region/currency/flag etc.) -- used by the Saved Countries detail panel's Overview tab. Never fabricated: every field is whatever is actually stored, or omitted if empty. */
function customer_country_details(PDO $pdo, int $countryId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM countries WHERE id = ?');
    $stmt->execute([$countryId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/** Same published categories as customer_country_categories(), plus the real processing-time/fee/last-reviewed fields the Visa Requirements and Updates tabs need. */
function customer_country_categories_detailed(PDO $pdo, int $countryId): array
{
    $stmt = $pdo->prepare("SELECT cvp.id AS page_id, cvp.processing_time_text, cvp.government_fee_text, cvp.last_reviewed_date, cvp.updated_at,
        vc.name AS category_name, vc.slug AS category_slug, c.slug AS country_slug
        FROM country_visa_pages cvp
        JOIN visa_categories vc ON vc.id = cvp.visa_category_id
        JOIN countries c ON c.id = cvp.country_id
        WHERE cvp.country_id = ? AND cvp.status = 'published'
        ORDER BY vc.sort_order, vc.name");
    $stmt->execute([$countryId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/** Count of this customer's real checklists whose country is one of their saved countries -- used for the Saved Countries stat row. */
function customer_saved_countries_checklist_count(PDO $pdo, int $customerId): int
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM customer_checklists cc
        JOIN country_visa_pages cvp ON cvp.id = cc.country_visa_page_id
        WHERE cc.customer_id = ? AND cvp.country_id IN (SELECT country_id FROM customer_saved_countries WHERE customer_id = ?)");
    $stmt->execute([$customerId, $customerId]);
    return (int) $stmt->fetchColumn();
}
