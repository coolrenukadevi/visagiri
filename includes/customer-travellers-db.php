<?php
/**
 * Family & Additional Travellers -- lets a customer keep separate
 * identity/passport records for people they travel with, under their
 * own account, without those people having a login of their own (a
 * traveller record is just data linked to the owning customer_id, never
 * a second account -- "primary applicant remains owner of the account"
 * from the brief). Each traveller's own fields are fully separate rows
 * from the primary customer's own profile and from every other
 * traveller's -- nothing here ever merges one traveller's passport data
 * with another's.
 *
 * A minor (DOB implying under 18) requires a guardian name before the
 * record can be saved -- enforced server-side, not just a UI hint.
 *
 * NOT YET WIRED: the public enquiry form (enquiry-handler.php /
 * contact.php) has no "select traveller" step -- creating an enquiry
 * for a saved traveller still means re-typing their details on the
 * public form. That linkage is a separate, larger change to the public
 * forms, not included in this pass.
 */
require_once __DIR__ . '/customer-db.php';

const TRAVELLER_RELATIONSHIPS = ['Spouse', 'Child', 'Parent', 'Sibling', 'Other Family Member', 'Other Traveller'];

function customer_travellers_db(): PDO
{
    static $migrated = false;
    $pdo = customer_db();
    if ($migrated) {
        return $pdo;
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS customer_travellers (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE CASCADE,
        full_name TEXT NOT NULL,
        date_of_birth TEXT,
        gender TEXT,
        nationality TEXT,
        relationship TEXT NOT NULL,
        passport_number TEXT,
        passport_expiry_date TEXT,
        guardian_name TEXT,
        guardian_relationship TEXT,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL
    )");

    $migrated = true;
    return $pdo;
}

function customer_traveller_is_minor(?string $dob): bool
{
    if (!$dob) {
        return false;
    }
    $birth = DateTimeImmutable::createFromFormat('Y-m-d', $dob);
    if (!$birth) {
        return false;
    }
    $age = (new DateTimeImmutable('today'))->diff($birth)->y;
    return $age < 18;
}

function customer_travellers_list(PDO $pdo, int $customerId): array
{
    $stmt = $pdo->prepare('SELECT * FROM customer_travellers WHERE customer_id = ? ORDER BY created_at DESC');
    $stmt->execute([$customerId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function customer_traveller_find(PDO $pdo, int $travellerId, int $customerId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM customer_travellers WHERE id = ? AND customer_id = ?');
    $stmt->execute([$travellerId, $customerId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function customer_traveller_create(PDO $pdo, int $customerId, array $data): int
{
    $now = gmdate('c');
    $pdo->prepare('INSERT INTO customer_travellers
        (customer_id, full_name, date_of_birth, gender, nationality, relationship, passport_number, passport_expiry_date, guardian_name, guardian_relationship, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([
            $customerId, $data['full_name'], $data['date_of_birth'] ?: null, $data['gender'] ?: null,
            $data['nationality'] ?: null, $data['relationship'], $data['passport_number'] ?: null,
            $data['passport_expiry_date'] ?: null, $data['guardian_name'] ?: null, $data['guardian_relationship'] ?: null,
            $now, $now,
        ]);
    return (int) $pdo->lastInsertId();
}

function customer_traveller_update(PDO $pdo, int $travellerId, array $data): void
{
    $pdo->prepare('UPDATE customer_travellers SET
        full_name = ?, date_of_birth = ?, gender = ?, nationality = ?, relationship = ?,
        passport_number = ?, passport_expiry_date = ?, guardian_name = ?, guardian_relationship = ?, updated_at = ?
        WHERE id = ?')
        ->execute([
            $data['full_name'], $data['date_of_birth'] ?: null, $data['gender'] ?: null, $data['nationality'] ?: null,
            $data['relationship'], $data['passport_number'] ?: null, $data['passport_expiry_date'] ?: null,
            $data['guardian_name'] ?: null, $data['guardian_relationship'] ?: null, gmdate('c'), $travellerId,
        ]);
}

function customer_traveller_delete(PDO $pdo, int $travellerId, int $customerId): bool
{
    $stmt = $pdo->prepare('DELETE FROM customer_travellers WHERE id = ? AND customer_id = ?');
    $stmt->execute([$travellerId, $customerId]);
    return $stmt->rowCount() > 0;
}
