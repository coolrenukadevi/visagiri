<?php
/**
 * Notifications -- surfaces the customer's real status_updates history
 * (already populated by every admin status change, see admin/enquiry.php
 * and includes/enquiry-db.php's crm_log_status_change()) as a
 * notification feed, instead of inventing a separate notification-
 * generation system. Read state is a single per-customer
 * "last_read_at" timestamp rather than a per-row flag -- simpler, and
 * sufficient since notifications are only ever read in order (visiting
 * the page marks everything up to now as read).
 */
require_once __DIR__ . '/customer-db.php';

function customer_notifications_db(): PDO
{
    static $migrated = false;
    $pdo = customer_db();
    if ($migrated) {
        return $pdo;
    }

    crm_ensure_column($pdo, 'customers', 'notifications_last_read_at', 'TEXT');

    $migrated = true;
    return $pdo;
}

function customer_notifications_list(PDO $pdo, int $customerId, int $limit = 50): array
{
    $stmt = $pdo->prepare('SELECT su.*, e.enquiry_ref, e.destination_country, e.visa_type
        FROM status_updates su JOIN enquiries e ON e.id = su.enquiry_id
        WHERE e.customer_id = ? ORDER BY su.created_at DESC LIMIT ?');
    $stmt->bindValue(1, $customerId, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function customer_notifications_unread_count(PDO $pdo, int $customerId, ?string $lastReadAt): int
{
    if ($lastReadAt === null) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM status_updates su JOIN enquiries e ON e.id = su.enquiry_id WHERE e.customer_id = ?');
        $stmt->execute([$customerId]);
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM status_updates su JOIN enquiries e ON e.id = su.enquiry_id WHERE e.customer_id = ? AND su.created_at > ?');
        $stmt->execute([$customerId, $lastReadAt]);
    }
    return (int) $stmt->fetchColumn();
}

function customer_notifications_mark_read(PDO $pdo, int $customerId): void
{
    $pdo->prepare('UPDATE customers SET notifications_last_read_at = ? WHERE id = ?')->execute([gmdate('c'), $customerId]);
}
