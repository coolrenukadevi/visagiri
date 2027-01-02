<?php
/**
 * Name Amendment requests: a staff-logged record that an applicant's name
 * (as recorded on the enquiry/application) needs correcting -- e.g. a
 * data-entry typo, or a mismatch against the passport discovered during
 * document verification. Each request carries its own supporting images
 * (passport page scan, signed declaration, etc.) via name_amendment_images.
 */

const NAME_AMENDMENT_STATUSES = ['Pending', 'Approved', 'Rejected', 'Completed'];

function name_amendments_db(): PDO
{
    static $migrated = false;
    $pdo = enquiry_db();
    if ($migrated) {
        return $pdo;
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS name_amendment_requests (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        enquiry_id INTEGER NOT NULL,
        enquiry_ref TEXT NOT NULL,
        old_name TEXT NOT NULL,
        new_name TEXT NOT NULL,
        reason TEXT,
        status TEXT NOT NULL DEFAULT 'Pending',
        requested_by TEXT NOT NULL,
        requested_at TEXT NOT NULL,
        reviewed_by TEXT,
        reviewed_at TEXT,
        reviewer_notes TEXT
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS name_amendment_images (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        request_id INTEGER NOT NULL,
        original_filename TEXT NOT NULL,
        stored_filename TEXT NOT NULL,
        file_size INTEGER NOT NULL,
        uploaded_by TEXT NOT NULL,
        uploaded_at TEXT NOT NULL
    )");

    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_name_amendment_requests_enquiry ON name_amendment_requests(enquiry_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_name_amendment_images_request ON name_amendment_images(request_id)');

    $migrated = true;
    return $pdo;
}

function name_amendment_status_class(string $status): string
{
    return match ($status) {
        'Approved' => 'na-status-approved',
        'Rejected' => 'na-status-rejected',
        'Completed' => 'na-status-completed',
        default => 'na-status-pending',
    };
}
