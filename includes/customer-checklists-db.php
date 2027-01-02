<?php
/**
 * Visa Checklists -- lets a customer track their own progress gathering
 * documents for a country/visa-type, separate from (and not a
 * replacement for) the real per-enquiry document upload in
 * customer-enquiry-detail.php. A checklist is always built from the
 * site's real, existing visa_documents data (includes/visa-content-db.php)
 * for a real published country_visa_pages row -- never a customer-typed
 * or invented document list -- and a customer can only create one for a
 * combination that genuinely has documents configured.
 *
 * Deliberately does NOT snapshot the document list at creation time: a
 * checklist's items are always read live from visa_documents for its
 * country_visa_page_id, so if staff later add/remove a required
 * document for that country+category, every customer's checklist for it
 * reflects that automatically -- item_status rows only exist for items
 * a customer has actually touched (marked obtained), everything else is
 * implicitly 'pending'.
 */
require_once __DIR__ . '/customer-db.php';
require_once __DIR__ . '/visa-content-db.php';

function customer_checklist_db(): PDO
{
    static $migrated = false;
    $pdo = customer_db();
    visa_content_db();
    if ($migrated) {
        return $pdo;
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS customer_checklists (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE CASCADE,
        country_visa_page_id INTEGER NOT NULL REFERENCES country_visa_pages(id) ON DELETE CASCADE,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL,
        UNIQUE(customer_id, country_visa_page_id)
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS customer_checklist_item_status (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        checklist_id INTEGER NOT NULL REFERENCES customer_checklists(id) ON DELETE CASCADE,
        visa_document_id INTEGER NOT NULL REFERENCES visa_documents(id) ON DELETE CASCADE,
        status TEXT NOT NULL DEFAULT 'pending',
        updated_at TEXT NOT NULL,
        UNIQUE(checklist_id, visa_document_id)
    )");

    $migrated = true;
    return $pdo;
}

/** Published country+category combinations that genuinely have at least one document -- the only valid choices for "New Checklist". */
function customer_checklist_available_pages(PDO $pdo): array
{
    return $pdo->query("SELECT cvp.id, c.name AS country_name, vc.name AS category_name
        FROM country_visa_pages cvp
        JOIN countries c ON c.id = cvp.country_id
        JOIN visa_categories vc ON vc.id = cvp.visa_category_id
        WHERE cvp.status = 'published' AND c.is_active = 1
        AND EXISTS (SELECT 1 FROM visa_documents vd WHERE vd.country_visa_page_id = cvp.id)
        ORDER BY c.name, vc.name")->fetchAll(PDO::FETCH_ASSOC);
}

function customer_checklist_list(PDO $pdo, int $customerId): array
{
    $stmt = $pdo->prepare("SELECT cc.*, c.name AS country_name, vc.name AS category_name
        FROM customer_checklists cc
        JOIN country_visa_pages cvp ON cvp.id = cc.country_visa_page_id
        JOIN countries c ON c.id = cvp.country_id
        JOIN visa_categories vc ON vc.id = cvp.visa_category_id
        WHERE cc.customer_id = ? ORDER BY cc.updated_at DESC");
    $stmt->execute([$customerId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/** Ownership-checked fetch of a single checklist row, or null if it doesn't exist or belongs to someone else. */
function customer_checklist_find(PDO $pdo, int $checklistId, int $customerId): ?array
{
    $stmt = $pdo->prepare("SELECT cc.*, c.name AS country_name, vc.name AS category_name
        FROM customer_checklists cc
        JOIN country_visa_pages cvp ON cvp.id = cc.country_visa_page_id
        JOIN countries c ON c.id = cvp.country_id
        JOIN visa_categories vc ON vc.id = cvp.visa_category_id
        WHERE cc.id = ? AND cc.customer_id = ?");
    $stmt->execute([$checklistId, $customerId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * Creates a checklist for $countryVisaPageId if one doesn't already
 * exist for this customer (idempotent -- clicking "Create" twice for
 * the same country/category just returns the existing one rather than
 * erroring or duplicating). Returns null if $countryVisaPageId isn't a
 * real published page with documents.
 */
function customer_checklist_get_or_create(PDO $pdo, int $customerId, int $countryVisaPageId): ?array
{
    $valid = $pdo->prepare("SELECT 1 FROM country_visa_pages cvp
        JOIN countries c ON c.id = cvp.country_id
        WHERE cvp.id = ? AND cvp.status = 'published' AND c.is_active = 1
        AND EXISTS (SELECT 1 FROM visa_documents vd WHERE vd.country_visa_page_id = cvp.id)");
    $valid->execute([$countryVisaPageId]);
    if (!$valid->fetchColumn()) {
        return null;
    }

    $now = gmdate('c');
    $pdo->prepare('INSERT INTO customer_checklists (customer_id, country_visa_page_id, created_at, updated_at)
        VALUES (?, ?, ?, ?) ON CONFLICT(customer_id, country_visa_page_id) DO NOTHING')
        ->execute([$customerId, $countryVisaPageId, $now, $now]);

    $stmt = $pdo->prepare('SELECT id FROM customer_checklists WHERE customer_id = ? AND country_visa_page_id = ?');
    $stmt->execute([$customerId, $countryVisaPageId]);
    $id = (int) $stmt->fetchColumn();

    return customer_checklist_find($pdo, $id, $customerId);
}

/** Real document items for a checklist's country/category, each carrying this customer's status (defaulting to 'pending' when untouched), grouped by category in the same order used site-wide. */
function customer_checklist_items(PDO $pdo, int $checklistId, int $countryVisaPageId): array
{
    $stmt = $pdo->prepare("SELECT vd.*, COALESCE(s.status, 'pending') AS my_status
        FROM visa_documents vd
        LEFT JOIN customer_checklist_item_status s ON s.checklist_id = ? AND s.visa_document_id = vd.id
        WHERE vd.country_visa_page_id = ? ORDER BY vd.category, vd.sort_order");
    $stmt->execute([$checklistId, $countryVisaPageId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function customer_checklist_progress(PDO $pdo, int $checklistId, int $countryVisaPageId): array
{
    $items = customer_checklist_items($pdo, $checklistId, $countryVisaPageId);
    $obtained = count(array_filter($items, fn($i) => $i['my_status'] === 'obtained'));
    return ['total' => count($items), 'obtained' => $obtained];
}

/**
 * Toggles one document's status for a checklist -- caller must already
 * have verified $checklistId belongs to the requesting customer (via
 * customer_checklist_find()) and that $visaDocumentId genuinely belongs
 * to that checklist's country_visa_page_id, so a customer can't mark
 * progress against a document from an unrelated country/category.
 */
function customer_checklist_set_item_status(PDO $pdo, int $checklistId, int $visaDocumentId, string $status): void
{
    $now = gmdate('c');
    $pdo->prepare('INSERT INTO customer_checklist_item_status (checklist_id, visa_document_id, status, updated_at)
        VALUES (?, ?, ?, ?) ON CONFLICT(checklist_id, visa_document_id) DO UPDATE SET status = excluded.status, updated_at = excluded.updated_at')
        ->execute([$checklistId, $visaDocumentId, $status, $now]);
    $pdo->prepare('UPDATE customer_checklists SET updated_at = ? WHERE id = ?')->execute([$now, $checklistId]);
}

/** Real country_visa_pages row for this checklist's page -- backs the Visa Requirements / Processing Time tabs. Never fabricated: every field here is whatever content has actually been published for this country+category. */
function customer_checklist_page(PDO $pdo, int $countryVisaPageId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM country_visa_pages WHERE id = ?');
    $stmt->execute([$countryVisaPageId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/** Real application-process steps for this checklist's page, in order -- empty array if none have been published yet (no fallback/generic steps). */
function customer_checklist_process_steps(PDO $pdo, int $countryVisaPageId): array
{
    $stmt = $pdo->prepare('SELECT * FROM visa_process_steps WHERE country_visa_page_id = ? ORDER BY step_number');
    $stmt->execute([$countryVisaPageId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/** Real published FAQs for this checklist's page -- empty array if none exist. */
function customer_checklist_faqs(PDO $pdo, int $countryVisaPageId): array
{
    $stmt = $pdo->prepare('SELECT * FROM visa_faqs WHERE country_visa_page_id = ? ORDER BY sort_order');
    $stmt->execute([$countryVisaPageId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function customer_checklist_delete(PDO $pdo, int $checklistId, int $customerId): bool
{
    $stmt = $pdo->prepare('DELETE FROM customer_checklists WHERE id = ? AND customer_id = ?');
    $stmt->execute([$checklistId, $customerId]);
    return $stmt->rowCount() > 0;
}
