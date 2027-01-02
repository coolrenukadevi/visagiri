<?php
/**
 * Support -- a real ticket + message thread a customer can open and
 * reply to, each new ticket or message emailed to the same internal
 * staff inbox every other internal notification in this codebase uses
 * (CRM_STAFF_FORWARD_EMAIL, see includes/enquiry-db.php), since there is
 * no dedicated staff-facing support inbox UI yet -- that real limitation
 * is stated plainly on the page itself rather than hidden.
 */
require_once __DIR__ . '/customer-db.php';

const SUPPORT_TICKET_STATUSES = ['Open', 'Resolved'];

function customer_support_db(): PDO
{
    static $migrated = false;
    $pdo = customer_db();
    if ($migrated) {
        return $pdo;
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS support_tickets (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ticket_ref TEXT UNIQUE NOT NULL,
        customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE CASCADE,
        subject TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT 'Open',
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS support_ticket_messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ticket_id INTEGER NOT NULL REFERENCES support_tickets(id) ON DELETE CASCADE,
        sender_type TEXT NOT NULL DEFAULT 'customer',
        message TEXT NOT NULL,
        created_at TEXT NOT NULL
    )");

    $migrated = true;
    return $pdo;
}

function customer_support_generate_ref(): string
{
    return 'TKT-' . gmdate('Y') . '-' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

function customer_support_create_ticket(PDO $pdo, int $customerId, string $subject, string $message): array
{
    $now = gmdate('c');
    $ref = customer_support_generate_ref();
    $pdo->prepare('INSERT INTO support_tickets (ticket_ref, customer_id, subject, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$ref, $customerId, $subject, 'Open', $now, $now]);
    $ticketId = (int) $pdo->lastInsertId();

    $pdo->prepare('INSERT INTO support_ticket_messages (ticket_id, sender_type, message, created_at) VALUES (?, ?, ?, ?)')
        ->execute([$ticketId, 'customer', $message, $now]);

    return customer_support_find_ticket($pdo, $ticketId, $customerId);
}

function customer_support_list_tickets(PDO $pdo, int $customerId): array
{
    $stmt = $pdo->prepare('SELECT * FROM support_tickets WHERE customer_id = ? ORDER BY updated_at DESC');
    $stmt->execute([$customerId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function customer_support_find_ticket(PDO $pdo, int $ticketId, int $customerId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM support_tickets WHERE id = ? AND customer_id = ?');
    $stmt->execute([$ticketId, $customerId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function customer_support_messages(PDO $pdo, int $ticketId): array
{
    $stmt = $pdo->prepare('SELECT * FROM support_ticket_messages WHERE ticket_id = ? ORDER BY created_at ASC');
    $stmt->execute([$ticketId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function customer_support_add_message(PDO $pdo, int $ticketId, string $message): void
{
    $now = gmdate('c');
    $pdo->prepare('INSERT INTO support_ticket_messages (ticket_id, sender_type, message, created_at) VALUES (?, ?, ?, ?)')
        ->execute([$ticketId, 'customer', $message, $now]);
    $pdo->prepare("UPDATE support_tickets SET status = 'Open', updated_at = ? WHERE id = ?")->execute([$now, $ticketId]);
}

function customer_support_close_ticket(PDO $pdo, int $ticketId): void
{
    $pdo->prepare("UPDATE support_tickets SET status = 'Resolved', updated_at = ? WHERE id = ?")->execute([gmdate('c'), $ticketId]);
}
