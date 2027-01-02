<?php
/**
 * B2B Visa Partner Portal + CRM module — schema + shared helpers. Shares the
 * same SQLite connection as includes/enquiry-db.php (enquiry_db()) rather
 * than a new database file, matching the pattern already established for
 * the Forex module (includes/forex-db.php).
 */
require_once __DIR__ . '/enquiry-db.php';

const B2B_PARTNER_STATUSES = [
    'Draft', 'Submitted', 'Under Review', 'Documents Required', 'Verification',
    'Approved', 'Rejected', 'Suspended', 'Deactivated',
];
const B2B_PARTNER_OPEN_STATUSES = ['Draft', 'Submitted', 'Under Review', 'Documents Required', 'Verification'];
const B2B_PARTNER_ACTIVE_STATUSES = ['Approved'];

const B2B_BUSINESS_TYPES = [
    'Travel Agency', 'Tour Operator', 'Visa Consultant', 'Corporate Travel Desk',
    'Immigration Consultant', 'Freelancer / Independent Consultant', 'Sub-Agent', 'Other',
];

const B2B_SERVICES_OFFERED = [
    'Visa Services', 'Flight Booking', 'Hotel Booking', 'Holiday Packages', 'Corporate Travel',
    'Forex', 'Travel Insurance', 'Passport Services', 'Apostille / Attestation', 'Immigration', 'Other',
];

const B2B_VISA_SPECIALIZATION = [
    'Schengen', 'USA', 'UK', 'Canada', 'Australia', 'New Zealand', 'UAE', 'Singapore',
    'Thailand', 'Japan', 'China', 'Hong Kong', 'Other Countries',
];

const B2B_MONTHLY_VOLUME_BANDS = ['1-10', '11-25', '26-50', '51-100', '100+'];

const B2B_DOC_TYPES = [
    'PAN' => 'PAN Card',
    'GST' => 'GST Certificate',
    'MSME' => 'MSME Certificate',
    'CompanyRegistration' => 'Company Registration Certificate',
    'TradeLicense' => 'Trade License',
    'IATA' => 'IATA Certificate',
    'TAFI' => 'TAFI Certificate',
    'AddressProof' => 'Office Address Proof',
    'SignatoryID' => 'Authorized Signatory ID',
    'CompanyProfile' => 'Company Profile',
    'Other' => 'Other Supporting Document',
];
const B2B_DOC_STATUSES = ['Pending', 'Verified', 'Rejected', 'Expired'];
/**
 * Every field a partner can request a correction to, keyed by field_type.
 * 'document_name' is handled specially (targets b2b_partner_documents, not
 * a b2b_partners column) -- see B2B_CORRECTION_FIELD_TYPES below and
 * b2b_apply_correction(). Every other entry here is a direct, data-driven
 * column update: adding a new correctable field only means adding one row
 * here, no new if/elseif branch anywhere.
 */
const B2B_CORRECTION_FIELD_COLUMNS = [
    'company_name' => 'company_name',
    'contact_name' => 'contact_name',
    'contact_email' => 'contact_email',
    'contact_secondary_email' => 'contact_secondary_email',
    'contact_mobile' => 'contact_mobile',
    'contact_alternate_mobile' => 'contact_alternate_mobile',
    'contact_whatsapp' => 'contact_whatsapp',
    'gst_number' => 'gst_number',
    'pan_number' => 'pan_number',
    'tafi_number' => 'tafi_number',
    'website' => 'website',
    'address' => 'address',
    'city' => 'city',
    'state' => 'state',
    'pin_code' => 'pin_code',
];
const B2B_CORRECTION_FIELD_TYPES = [
    'company_name' => 'Company Name',
    'contact_name' => 'Contact Person Name',
    'contact_email' => 'Primary Email',
    'contact_secondary_email' => 'Secondary Email',
    'contact_mobile' => 'Primary Mobile',
    'contact_alternate_mobile' => 'Secondary Mobile',
    'contact_whatsapp' => 'WhatsApp Number',
    'gst_number' => 'GST Number',
    'pan_number' => 'PAN Number',
    'tafi_number' => 'TAFI Number',
    'website' => 'Website',
    'address' => 'Office Address',
    'city' => 'City',
    'state' => 'State',
    'pin_code' => 'PIN Code',
    'document_name' => 'Document Name',
];
const B2B_CORRECTION_STATUSES = ['Pending', 'Approved', 'Rejected'];
/** Document types whose expiry is worth monitoring — see Phase 9. */
const B2B_DOC_TYPES_WITH_EXPIRY = ['GST', 'TradeLicense', 'IATA', 'CompanyRegistration', 'SignatoryID'];
/** Days-before-expiry thresholds that trigger a one-time alert each (see b2b_check_document_expiries()). */
const B2B_EXPIRY_ALERT_DAYS = [30, 15, 7];

const B2B_PARTNER_USER_ROLES = ['Owner', 'Manager', 'Visa Executive', 'Accounts Executive'];
const B2B_PARTNER_USER_STATUSES = ['Active', 'Suspended'];
/** Granular permission keys a partner admin can grant/revoke per sub-user (spec §35). */
const B2B_PARTNER_PERMISSIONS = [
    'create_application' => 'Create visa application',
    'view_applications' => 'View applications',
    'upload_documents' => 'Upload documents',
    'view_quotations' => 'View quotations',
    'view_invoices' => 'View invoices',
    'view_payments' => 'View payments',
    'manage_users' => 'Manage users',
];

const B2B_OTP_PURPOSES = ['register', 'login', 'password_reset'];
const B2B_OTP_TTL_SECONDS = 600; // 10 minutes
const B2B_OTP_MAX_ATTEMPTS = 5;

const B2B_TIER_NAMES = ['Silver', 'Gold', 'Platinum', 'Premium'];

const B2B_QUOTATION_STATUSES = ['Draft', 'Sent', 'Viewed', 'Accepted', 'Rejected', 'Revision Requested', 'Expired', 'Cancelled'];
const B2B_INVOICE_STATUSES = ['Draft', 'Issued', 'Partially Paid', 'Paid', 'Overdue', 'Cancelled'];
const B2B_WALLET_TXN_TYPES = ['Credit Added', 'Debit', 'Adjustment', 'Payment Applied'];
const B2B_ANNOUNCEMENT_TARGETS = ['All', 'Tier', 'Country', 'Partner'];

function b2b_db(): PDO
{
    static $migrated = false;
    $pdo = enquiry_db();
    if ($migrated) {
        return $pdo;
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_partners (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        application_ref TEXT UNIQUE NOT NULL,
        status TEXT NOT NULL DEFAULT 'Draft',

        company_name TEXT NOT NULL,
        business_type TEXT,
        year_established TEXT,
        website TEXT,
        gst_number TEXT,
        pan_number TEXT,
        iata_registered INTEGER NOT NULL DEFAULT 0,
        iata_number TEXT,
        tafi_number TEXT,
        other_association TEXT,
        address TEXT,
        city TEXT,
        state TEXT,
        country TEXT,
        pin_code TEXT,

        services_offered TEXT,
        visa_specialization TEXT,
        monthly_visa_volume TEXT,

        contact_name TEXT NOT NULL,
        contact_designation TEXT,
        contact_email TEXT NOT NULL,
        contact_mobile TEXT NOT NULL,
        contact_whatsapp TEXT,
        contact_alternate_mobile TEXT,

        tier TEXT,
        credit_limit REAL NOT NULL DEFAULT 0,
        wallet_balance REAL NOT NULL DEFAULT 0,

        assigned_manager_id INTEGER REFERENCES users(id),
        rejection_reason TEXT,
        status_note TEXT,

        ip_address TEXT,
        submitted_at TEXT,
        approved_at TEXT,
        approved_by TEXT,
        created_at TEXT NOT NULL,
        updated_at TEXT,
        archived_at TEXT
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_partner_users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        partner_id INTEGER NOT NULL REFERENCES b2b_partners(id),
        name TEXT NOT NULL,
        designation TEXT,
        email TEXT NOT NULL,
        username TEXT UNIQUE NOT NULL,
        password_hash TEXT NOT NULL,
        mobile TEXT,
        whatsapp TEXT,
        alternate_mobile TEXT,
        role TEXT NOT NULL DEFAULT 'Owner',
        permissions TEXT,
        is_primary INTEGER NOT NULL DEFAULT 0,
        status TEXT NOT NULL DEFAULT 'Active',
        email_verified_at TEXT,
        last_login_at TEXT,
        created_at TEXT NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_otp_codes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        partner_user_id INTEGER REFERENCES b2b_partner_users(id),
        email TEXT NOT NULL,
        purpose TEXT NOT NULL,
        code_hash TEXT NOT NULL,
        expires_at TEXT NOT NULL,
        consumed_at TEXT,
        attempts INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL,
        ip_address TEXT
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_partner_documents (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        partner_id INTEGER NOT NULL REFERENCES b2b_partners(id),
        doc_type TEXT NOT NULL,
        original_filename TEXT,
        stored_filename TEXT,
        mime TEXT,
        size INTEGER,
        status TEXT NOT NULL DEFAULT 'Pending',
        expiry_date TEXT,
        rejection_reason TEXT,
        verification_remarks TEXT,
        replaces_document_id INTEGER REFERENCES b2b_partner_documents(id),
        verified_by TEXT,
        verified_at TEXT,
        uploaded_at TEXT NOT NULL,
        deleted_at TEXT,
        deleted_by TEXT
    )");

    // Typo/name-correction requests — a partner requests a fix (their
    // company name, primary contact name, or a document's display label)
    // but the change never applies itself; a Super Admin/B2B Admin has to
    // review and approve it first (spec: "change the name approval will
    // be from us"). Staff can also skip the request entirely and edit the
    // same fields directly — both paths write to b2b_audit_logs.
    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_correction_requests (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        partner_id INTEGER NOT NULL REFERENCES b2b_partners(id),
        field_type TEXT NOT NULL,
        target_document_id INTEGER REFERENCES b2b_partner_documents(id),
        old_value TEXT NOT NULL,
        new_value TEXT NOT NULL,
        reason TEXT,
        status TEXT NOT NULL DEFAULT 'Pending',
        requested_by TEXT NOT NULL,
        requested_at TEXT NOT NULL,
        reviewed_by TEXT,
        reviewed_at TEXT,
        review_note TEXT
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_tiers (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT UNIQUE NOT NULL,
        default_credit_limit REAL NOT NULL DEFAULT 0,
        default_discount_percent REAL NOT NULL DEFAULT 0,
        sla_hours INTEGER,
        priority_support INTEGER NOT NULL DEFAULT 0,
        is_active INTEGER NOT NULL DEFAULT 1
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_pricing_rules (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        partner_id INTEGER REFERENCES b2b_partners(id),
        tier_id INTEGER REFERENCES b2b_tiers(id),
        service_category TEXT NOT NULL,
        base_price REAL NOT NULL DEFAULT 0,
        partner_price REAL NOT NULL DEFAULT 0,
        markup_allowed INTEGER NOT NULL DEFAULT 0,
        effective_from TEXT NOT NULL,
        created_by TEXT,
        created_at TEXT NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_quotations (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        quotation_ref TEXT UNIQUE NOT NULL,
        partner_id INTEGER NOT NULL REFERENCES b2b_partners(id),
        enquiry_id INTEGER REFERENCES enquiries(id),
        service_category TEXT,
        country TEXT,
        visa_type TEXT,
        applicants_count INTEGER NOT NULL DEFAULT 1,
        visa_fee REAL NOT NULL DEFAULT 0,
        service_fee REAL NOT NULL DEFAULT 0,
        embassy_fee REAL NOT NULL DEFAULT 0,
        appointment_fee REAL NOT NULL DEFAULT 0,
        courier_fee REAL NOT NULL DEFAULT 0,
        other_charges REAL NOT NULL DEFAULT 0,
        discount REAL NOT NULL DEFAULT 0,
        gst REAL NOT NULL DEFAULT 0,
        total REAL NOT NULL DEFAULT 0,
        valid_until TEXT,
        status TEXT NOT NULL DEFAULT 'Draft',
        revision_note TEXT,
        created_by TEXT,
        created_at TEXT NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_invoices (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        invoice_number TEXT UNIQUE NOT NULL,
        partner_id INTEGER NOT NULL REFERENCES b2b_partners(id),
        quotation_id INTEGER REFERENCES b2b_quotations(id),
        enquiry_id INTEGER REFERENCES enquiries(id),
        taxable_amount REAL NOT NULL DEFAULT 0,
        gst REAL NOT NULL DEFAULT 0,
        discount REAL NOT NULL DEFAULT 0,
        total REAL NOT NULL DEFAULT 0,
        status TEXT NOT NULL DEFAULT 'Draft',
        due_date TEXT,
        created_by TEXT,
        created_at TEXT NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_invoice_payments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        invoice_id INTEGER NOT NULL REFERENCES b2b_invoices(id),
        amount REAL NOT NULL,
        method TEXT,
        transaction_id TEXT,
        reference TEXT,
        proof_stored_filename TEXT,
        remarks TEXT,
        recorded_by TEXT,
        payment_date TEXT NOT NULL,
        created_at TEXT NOT NULL
    )");

    // Append-only ledger — rows are never UPDATEd or DELETEd by application
    // code after insert; balance corrections are new Adjustment rows, not
    // edits to history, so the running balance is always reconstructable.
    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_wallet_transactions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        partner_id INTEGER NOT NULL REFERENCES b2b_partners(id),
        transaction_ref TEXT UNIQUE NOT NULL,
        type TEXT NOT NULL,
        amount REAL NOT NULL,
        balance_after REAL NOT NULL,
        reason TEXT,
        recorded_by TEXT,
        created_at TEXT NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        partner_id INTEGER NOT NULL REFERENCES b2b_partners(id),
        sender_type TEXT NOT NULL,
        sender_id INTEGER,
        sender_name TEXT,
        subject TEXT,
        body TEXT NOT NULL,
        is_read INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL
    )");

    // Formal ticket/reply thread, separate from b2b_messages (the free-form
    // direct chat with a Relationship Manager) -- mirrors
    // includes/customer-support-db.php's support_tickets/support_ticket_messages
    // exactly, just partner-scoped. Same real limitation: there is no
    // dedicated staff support-inbox UI yet, so every new ticket/reply emails
    // the internal staff inbox instead, same as every other internal
    // notification in this codebase.
    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_support_tickets (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ticket_ref TEXT UNIQUE NOT NULL,
        partner_id INTEGER NOT NULL REFERENCES b2b_partners(id) ON DELETE CASCADE,
        raised_by_user_id INTEGER REFERENCES b2b_partner_users(id),
        subject TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT 'Open',
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_support_ticket_messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ticket_id INTEGER NOT NULL REFERENCES b2b_support_tickets(id) ON DELETE CASCADE,
        sender_type TEXT NOT NULL DEFAULT 'Partner',
        sender_name TEXT,
        message TEXT NOT NULL,
        created_at TEXT NOT NULL
    )");

    // Deliberately its own table rather than reusing the shared `notifications`
    // table (which the staff CRM bell already reads with a `user_id IS NULL OR
    // user_id = ?` filter — partner-facing rows would either leak into every
    // staff member's bell, or need a fragile type-prefix filter retrofitted
    // onto admin/notifications.php and admin/includes/layout-top.php's "mark
    // all read" query, which could accidentally start marking a partner's
    // unread notifications as read too). Populated automatically by
    // b2b_notify_partner() using its already partner-safe $subject text, so
    // every existing and future call site gets an in-app alert for free.
    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_partner_notifications (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        partner_id INTEGER NOT NULL REFERENCES b2b_partners(id),
        message TEXT NOT NULL,
        is_read INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_announcements (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        body TEXT NOT NULL,
        target_type TEXT NOT NULL DEFAULT 'All',
        target_value TEXT,
        published_by TEXT,
        published_at TEXT NOT NULL,
        expires_at TEXT
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_ref_counters (
        prefix TEXT NOT NULL,
        year TEXT NOT NULL,
        next_number INTEGER NOT NULL DEFAULT 1,
        PRIMARY KEY (prefix, year)
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_audit_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        entity_type TEXT,
        entity_id INTEGER,
        user_name TEXT,
        role TEXT,
        action TEXT NOT NULL,
        previous_value TEXT,
        new_value TEXT,
        ip_address TEXT,
        created_at TEXT NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_settings (
        key TEXT PRIMARY KEY,
        value TEXT
    )");

    // Additive columns on existing tables — nullable, so every non-B2B row
    // is untouched. Lets B2B visa cases/enquiries live in the same CRM
    // table and notification system staff already use, instead of a
    // parallel set of tables (per the confirmed architecture decision).
    b2b_ensure_column($pdo, 'enquiries', 'partner_id', 'INTEGER REFERENCES b2b_partners(id)');
    b2b_ensure_column($pdo, 'enquiries', 'partner_user_id', 'INTEGER REFERENCES b2b_partner_users(id)');
    b2b_ensure_column($pdo, 'notifications', 'partner_id', 'INTEGER REFERENCES b2b_partners(id)');
    // Phase 3: a random, unguessable token issued at submission time so a
    // just-registered applicant can upload documents and preview them
    // before Phase 5's partner login exists — without exposing documents
    // via the sequential, guessable application_ref alone.
    b2b_ensure_column($pdo, 'b2b_partners', 'upload_token', 'TEXT');
    // Recycle bin: who archived/deleted a partner or document, alongside the
    // existing archived_at/deleted_at timestamps, so a restore action has
    // someone to attribute the original removal to in the audit trail.
    b2b_ensure_column($pdo, 'b2b_partners', 'archived_by', 'TEXT');
    b2b_ensure_column($pdo, 'b2b_partner_documents', 'deleted_at', 'TEXT');
    b2b_ensure_column($pdo, 'b2b_partner_documents', 'deleted_by', 'TEXT');
    // A second contact email (e.g. an accounts/ops inbox distinct from the
    // primary login email) and a self-service company logo -- captured at
    // registration or added later from the Company Profile page.
    b2b_ensure_column($pdo, 'b2b_partners', 'contact_secondary_email', 'TEXT');
    b2b_ensure_column($pdo, 'b2b_partners', 'company_logo', 'TEXT');

    // Quotation deepening: first-open tracking (the spec's "Viewed" status,
    // recorded only the first time a partner opens a Sent quotation) and a
    // forward link when a revised quotation is created from one the partner
    // sent back with "Revision Requested" -- gives quotations real version
    // history without inventing a new status for the superseded original.
    b2b_ensure_column($pdo, 'b2b_quotations', 'viewed_at', 'TEXT');
    b2b_ensure_column($pdo, 'b2b_quotations', 'supersedes_id', 'INTEGER');
    b2b_ensure_column($pdo, 'b2b_quotations', 'cancelled_reason', 'TEXT');

    // Visa Information Search + Checklist Library (B2B enterprise portal
    // brief): a partner's saved checklists, scoped to the partner account
    // itself (not the individual user who saved it) so any authorised team
    // member can see what the company has already looked up -- mirrors
    // customer_checklists in includes/customer-checklists-db.php exactly,
    // just keyed by partner_id instead of customer_id, and reusing the same
    // real country_visa_pages/visa_documents data rather than a parallel
    // B2B-only copy of visa content.
    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_partner_checklists (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        partner_id INTEGER NOT NULL REFERENCES b2b_partners(id) ON DELETE CASCADE,
        country_visa_page_id INTEGER NOT NULL REFERENCES country_visa_pages(id) ON DELETE CASCADE,
        saved_by_user_id INTEGER REFERENCES b2b_partner_users(id),
        created_at TEXT NOT NULL,
        UNIQUE(partner_id, country_visa_page_id)
    )");

    b2b_seed_default_settings($pdo);
    b2b_seed_default_tiers($pdo);

    $migrated = true;
    return $pdo;
}

/** Idempotently adds a column to an already-existing table — mirrors forex_ensure_column(). */
function b2b_ensure_column(PDO $pdo, string $table, string $column, string $definition): void
{
    $cols = $pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $c) {
        if ($c['name'] === $column) {
            return;
        }
    }
    $pdo->exec("ALTER TABLE $table ADD COLUMN $column $definition");
}

function b2b_seed_default_settings(PDO $pdo): void
{
    $defaults = [
        'approval_required' => '1',
        'otp_required' => '1',
        'max_upload_size_mb' => '10',
        'allowed_file_types' => json_encode(['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx']),
        'application_ref_prefix' => 'B2B',
        'enquiry_ref_prefix' => 'ENQ-B2B',
        'quotation_ref_prefix' => 'B2B-QT',
        'quotation_validity_days' => '15',
        'quotation_approval_threshold_inr' => '100000',
        'invoice_number_prefix' => 'B2B-INV',
        'invoice_due_days' => '15',
        'sms_gateway_status' => 'not_connected',
        'whatsapp_gateway_status' => 'not_connected',
        'email_notifications_enabled' => '1',
        // Shared secret for triggering b2b-cron-expiry-check.php over HTTP on
        // hosts (typical shared cPanel) that only offer "cron via URL", not a
        // real CLI cron. Auto-generated once at first seed, admin-rotatable
        // afterward from B2B Settings (Phase 15 pass).
        'cron_secret_token' => bin2hex(random_bytes(20)),
    ];
    $stmt = $pdo->prepare('INSERT OR IGNORE INTO b2b_settings (key, value) VALUES (?, ?)');
    foreach ($defaults as $k => $v) {
        $stmt->execute([$k, $v]);
    }
}

function b2b_seed_default_tiers(PDO $pdo): void
{
    $exists = (int) $pdo->query('SELECT COUNT(*) FROM b2b_tiers')->fetchColumn();
    if ($exists > 0) {
        return;
    }
    $defaults = [
        ['Silver', 0, 0, 72, 0],
        ['Gold', 50000, 5, 48, 0],
        ['Platinum', 200000, 10, 24, 1],
        ['Premium', 500000, 15, 12, 1],
    ];
    $stmt = $pdo->prepare('INSERT INTO b2b_tiers (name, default_credit_limit, default_discount_percent, sla_hours, priority_support, is_active) VALUES (?, ?, ?, ?, ?, 1)');
    foreach ($defaults as $t) {
        $stmt->execute($t);
    }
}

function b2b_setting(PDO $pdo, string $key, ?string $default = null): ?string
{
    $stmt = $pdo->prepare('SELECT value FROM b2b_settings WHERE key = ?');
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    return $val !== false ? $val : $default;
}

function b2b_set_setting(PDO $pdo, string $key, string $value): void
{
    $pdo->prepare('INSERT INTO b2b_settings (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value')
        ->execute([$key, $value]);
}

/**
 * Sequential, race-safe reference number generator shared by every B2B
 * prefix (application refs, quotations, invoices, wallet transactions) —
 * exact same transactional-counter pattern as forex_generate_ref(), just
 * parameterised by prefix so one function covers all of them.
 */
function b2b_generate_ref(PDO $pdo, string $prefix): string
{
    $year = gmdate('Y');

    $alreadyInTransaction = $pdo->inTransaction();
    if (!$alreadyInTransaction) {
        $pdo->beginTransaction();
    }
    try {
        $pdo->prepare('INSERT OR IGNORE INTO b2b_ref_counters (prefix, year, next_number) VALUES (?, ?, 1)')->execute([$prefix, $year]);
        $stmt = $pdo->prepare('SELECT next_number FROM b2b_ref_counters WHERE prefix = ? AND year = ?');
        $stmt->execute([$prefix, $year]);
        $number = (int) $stmt->fetchColumn();
        $pdo->prepare('UPDATE b2b_ref_counters SET next_number = ? WHERE prefix = ? AND year = ?')->execute([$number + 1, $prefix, $year]);
        if (!$alreadyInTransaction) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if (!$alreadyInTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return sprintf('%s-%s-%06d', $prefix, $year, $number);
}

/**
 * Support ticket helpers -- same shape as includes/customer-support-db.php's
 * functions, partner-scoped instead of customer-scoped, and using this
 * file's own b2b_generate_ref() (TKT-2027-000123) instead of a random ref.
 */
function b2b_support_create_ticket(PDO $pdo, int $partnerId, int $userId, string $subject, string $message): array
{
    $now = gmdate('c');
    $ref = b2b_generate_ref($pdo, 'TKT');
    $pdo->prepare('INSERT INTO b2b_support_tickets (ticket_ref, partner_id, raised_by_user_id, subject, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([$ref, $partnerId, $userId, $subject, 'Open', $now, $now]);
    $ticketId = (int) $pdo->lastInsertId();

    $pdo->prepare('INSERT INTO b2b_support_ticket_messages (ticket_id, sender_type, sender_name, message, created_at) VALUES (?, ?, ?, ?, ?)')
        ->execute([$ticketId, 'Partner', partner_name(), $message, $now]);

    return b2b_support_find_ticket($pdo, $ticketId, $partnerId);
}

function b2b_support_list_tickets(PDO $pdo, int $partnerId): array
{
    $stmt = $pdo->prepare('SELECT * FROM b2b_support_tickets WHERE partner_id = ? ORDER BY updated_at DESC');
    $stmt->execute([$partnerId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function b2b_support_find_ticket(PDO $pdo, int $ticketId, int $partnerId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM b2b_support_tickets WHERE id = ? AND partner_id = ?');
    $stmt->execute([$ticketId, $partnerId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function b2b_support_messages(PDO $pdo, int $ticketId): array
{
    $stmt = $pdo->prepare('SELECT * FROM b2b_support_ticket_messages WHERE ticket_id = ? ORDER BY created_at ASC');
    $stmt->execute([$ticketId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function b2b_support_add_message(PDO $pdo, int $ticketId, string $message): void
{
    $now = gmdate('c');
    $pdo->prepare('INSERT INTO b2b_support_ticket_messages (ticket_id, sender_type, sender_name, message, created_at) VALUES (?, ?, ?, ?, ?)')
        ->execute([$ticketId, 'Partner', partner_name(), $message, $now]);
    $pdo->prepare("UPDATE b2b_support_tickets SET status = 'Open', updated_at = ? WHERE id = ?")->execute([$now, $ticketId]);
}

function b2b_support_close_ticket(PDO $pdo, int $ticketId): void
{
    $pdo->prepare("UPDATE b2b_support_tickets SET status = 'Resolved', updated_at = ? WHERE id = ?")->execute([gmdate('c'), $ticketId]);
}

/**
 * Validates one application row (same fields/rules as
 * b2b-new-application-handler.php's inline validation, extracted so the
 * bulk/CSV path in b2b-bulk-enquiry-handler.php can reuse the exact same
 * rules instead of a second, possibly-drifting copy). $row is a raw
 * string-keyed array (superglobal-shaped: direct from $_POST, or one
 * parsed CSV row). Returns ['errors' => [...], 'clean' => [...]] --
 * $clean is only meaningful when $errors is empty.
 */
function b2b_validate_application_row(array $row): array
{
    require_once __DIR__ . '/countries-data.php';
    $errors = [];

    $fullName = trim((string) ($row['full_name'] ?? ''));
    if ($fullName === '') { $errors['full_name'] = 'Traveller name is required.'; }

    $email = filter_var(trim((string) ($row['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    if (!$email) { $errors['email'] = 'A valid email address is required.'; }

    $mobile = preg_replace('/\D/', '', (string) ($row['mobile'] ?? ''));
    if (!preg_match('/^[6-9]\d{9}$/', $mobile)) { $errors['mobile'] = 'A valid 10-digit Indian mobile number is required.'; }

    $passportNumber = strtoupper(trim((string) ($row['passport_number'] ?? '')));
    $nationality = trim((string) ($row['nationality'] ?? ''));

    $visaCategory = trim((string) ($row['visa_category'] ?? ''));
    if (!in_array($visaCategory, CRM_VISA_CATEGORIES, true)) { $errors['visa_category'] = 'Visa category must be one of: ' . implode(', ', CRM_VISA_CATEGORIES) . '.'; }

    $destinationCountry = trim((string) ($row['destination_country'] ?? ''));
    if ($destinationCountry === '') { $errors['destination_country'] = 'Destination country is required.'; }

    $visaType = trim((string) ($row['visa_type'] ?? ''));
    if ($visaType === '') { $errors['visa_type'] = 'Visa type is required.'; }

    $travelDate = trim((string) ($row['travel_date'] ?? ''));
    if ($travelDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $travelDate)) { $errors['travel_date'] = 'Travel date must be in YYYY-MM-DD format.'; }

    $travellers = (int) ($row['travellers'] ?? 1);
    if ($travellers < 1) { $travellers = 1; }

    $message = trim((string) ($row['message'] ?? ''));

    if ($errors) {
        return ['errors' => $errors, 'clean' => []];
    }

    return ['errors' => [], 'clean' => [
        'full_name' => $fullName,
        'email' => $email,
        'mobile' => $mobile,
        'passport_number' => $passportNumber,
        'nationality' => $nationality,
        'visa_category' => $visaCategory,
        'destination_country' => $destinationCountry,
        'visa_type' => $visaType,
        'travel_date' => $travelDate,
        'travellers' => $travellers,
        'message' => $message,
    ]];
}

/**
 * Inserts one already-validated application row into the shared
 * `enquiries` table and runs the same CRM logging every B2B-submitted
 * case gets. $notify controls the per-case staff email + partner email
 * (b2b-new-application-handler.php always wants both; the bulk path
 * sends one batch summary instead, so it passes false here to avoid
 * flooding both inboxes with one email per row).
 */
function b2b_insert_application(PDO $pdo, array $partner, array $clean, string $sourceNote, bool $notify = true): string
{
    $enquiryRef = b2b_generate_ref($pdo, b2b_setting($pdo, 'enquiry_ref_prefix', 'ENQ-B2B'));
    $trackingCode = crm_generate_tracking_code($pdo);
    $assignment = enquiry_auto_assign($pdo, $clean['visa_category']);
    $now = gmdate('c');

    $insert = $pdo->prepare('INSERT INTO enquiries (
        enquiry_ref, tracking_code, full_name, email, mobile, passport_number, nationality,
        visa_category, service_required, destination_country, visa_type, travel_date, travellers,
        message, source, status, assigned_to, partner_id, partner_user_id, ip_address, user_agent, created_at
    ) VALUES (
        :ref, :tracking_code, :full_name, :email, :mobile, :passport_number, :nationality,
        :visa_category, :service_required, :destination_country, :visa_type, :travel_date, :travellers,
        :message, :source, :status, :assigned_to, :partner_id, :partner_user_id, :ip, :ua, :created_at
    )');
    $insert->execute([
        'ref' => $enquiryRef,
        'tracking_code' => $trackingCode,
        'full_name' => $clean['full_name'],
        'email' => $clean['email'],
        'mobile' => '+91' . $clean['mobile'],
        'passport_number' => $clean['passport_number'] ?: null,
        'nationality' => $clean['nationality'] ?: null,
        'visa_category' => $clean['visa_category'],
        'service_required' => $clean['visa_category'],
        'destination_country' => $clean['destination_country'],
        'visa_type' => $clean['visa_type'],
        'travel_date' => $clean['travel_date'],
        'travellers' => $clean['travellers'],
        'message' => $clean['message'] . "\n\n" . $sourceNote,
        'source' => 'Partner',
        'status' => 'New Enquiry',
        'assigned_to' => $assignment['name'] ?? null,
        'partner_id' => $partner['id'],
        'partner_user_id' => partner_user_id(),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        'ua' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 300),
        'created_at' => $now,
    ]);
    $enquiryId = (int) $pdo->lastInsertId();

    crm_log_activity($pdo, $enquiryId, partner_name() . ' (B2B Partner)', 'Visa application submitted via B2B Partner Portal', $partner['company_name'] . ' — ' . $partner['application_ref']);
    crm_log_status_change($pdo, $enquiryId, null, 'New Enquiry', partner_name() . ' (B2B Partner)', 'Application submitted by our B2B partner ' . $partner['company_name'] . '.');
    crm_notify($pdo, null, 'new_enquiry', "New B2B application {$enquiryRef} from {$partner['company_name']} ({$clean['full_name']}, {$clean['destination_country']}).", $enquiryId);

    if ($notify) {
        crm_send_staff_email('New B2B Partner Application — ' . $enquiryRef, "Partner: {$partner['company_name']} ({$partner['application_ref']})\nSubmitted by: " . partner_name() . "\n\nTraveller: {$clean['full_name']}\nDestination: {$clean['destination_country']}\nVisa Type: {$clean['visa_type']}\nCategory: {$clean['visa_category']}\nTravel Date: {$clean['travel_date']}\nTravellers: {$clean['travellers']}\n\nView in CRM: admin/enquiry.php?ref=" . $enquiryRef);
        b2b_notify_partner(
            $pdo, $partner,
            "Application Received — $enquiryRef",
            "Dear " . partner_name() . ",\n\nWe've received the visa application you submitted for {$clean['full_name']}.\n\nReference: $enquiryRef\nDestination: {$clean['destination_country']}\nVisa Type: {$clean['visa_type']}\n\nYou can track this case from your Partner Portal dashboard.\n\nRegards,\nVisaAgency.in B2B Partner Team"
        );
    }

    return $enquiryRef;
}

/**
 * General B2B audit trail — mirrors forex_log_audit()'s exact shape.
 * $entityType is a free-text label ('partner', 'document', 'quotation',
 * 'invoice', 'wallet', 'settings', ...), $entityId nullable for
 * settings-level actions.
 */
function b2b_log_audit(PDO $pdo, ?string $entityType, ?int $entityId, string $userName, string $role, string $action, string $previousValue = '', string $newValue = ''): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $pdo->prepare('INSERT INTO b2b_audit_logs (entity_type, entity_id, user_name, role, action, previous_value, new_value, ip_address, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$entityType, $entityId, $userName, $role, $action, $previousValue, $newValue, $ip, gmdate('c')]);
}

/** Thin wrapper matching crm_notify()'s/forex_notify()'s shape, scoped to a partner via the additive notifications.partner_id column. */
function b2b_notify(PDO $pdo, ?int $userId, string $type, string $message, ?int $partnerId = null): void
{
    $pdo->prepare('INSERT INTO notifications (user_id, type, message, partner_id, created_at) VALUES (?, ?, ?, ?, ?)')
        ->execute([$userId, $type, $message, $partnerId, gmdate('c')]);
}

function b2b_notify_partner(PDO $pdo, array $partner, string $subject, string $bodyText): void
{
    $partnerId = (int) $partner['id'];

    // In-app bell entry first (always, regardless of email deliverability) —
    // $subject is already written to be partner-safe at every call site, so
    // it doubles as the short in-app message with no per-call-site changes.
    $pdo->prepare('INSERT INTO b2b_partner_notifications (partner_id, message, is_read, created_at) VALUES (?, ?, 0, ?)')
        ->execute([$partnerId, $subject, gmdate('c')]);

    $email = trim((string) ($partner['contact_email'] ?? ''));
    if ($email === '') {
        return;
    }
    $sent = crm_send_applicant_email($email, $subject, $bodyText);
    b2b_log_audit(
        $pdo,
        'partner',
        $partnerId,
        'System',
        'System',
        'partner_email_' . ($sent ? 'sent' : 'failed'),
        '',
        $subject
    );
}

/**
 * Applies an APPROVED correction request to its target row — the one place
 * that actually mutates company_name / contact_name / a document's display
 * filename, so the request table and the live data can never drift apart.
 * Caller is responsible for checking $request['status'] before calling this.
 */
function b2b_apply_correction(PDO $pdo, array $request): void
{
    $partnerId = (int) $request['partner_id'];
    $now = gmdate('c');
    $fieldType = $request['field_type'];

    if (isset(B2B_CORRECTION_FIELD_COLUMNS[$fieldType])) {
        $column = B2B_CORRECTION_FIELD_COLUMNS[$fieldType];
        $pdo->prepare("UPDATE b2b_partners SET $column = ?, updated_at = ? WHERE id = ?")
            ->execute([$request['new_value'], $now, $partnerId]);
    } elseif ($fieldType === 'document_name' && $request['target_document_id']) {
        $pdo->prepare('UPDATE b2b_partner_documents SET original_filename = ? WHERE id = ? AND partner_id = ?')
            ->execute([$request['new_value'], (int) $request['target_document_id'], $partnerId]);
    }
}

/**
 * Duplicate-application check (spec §27) — queries active/pending
 * applications by any of the identity fields a genuine duplicate would
 * share. Returns the matching partner row, or null if none found.
 */
function b2b_find_duplicate_partner(PDO $pdo, array $fields): ?array
{
    $conditions = [];
    $params = [];
    $map = [
        'contact_email' => $fields['contact_email'] ?? null,
        'contact_mobile' => $fields['contact_mobile'] ?? null,
        'company_name' => $fields['company_name'] ?? null,
        'gst_number' => $fields['gst_number'] ?? null,
        'pan_number' => $fields['pan_number'] ?? null,
        'iata_number' => $fields['iata_number'] ?? null,
    ];
    foreach ($map as $column => $value) {
        $value = trim((string) $value);
        if ($value === '') {
            continue;
        }
        $conditions[] = "$column = ?";
        $params[] = $value;
    }
    if (!$conditions) {
        return null;
    }
    $sql = 'SELECT * FROM b2b_partners WHERE archived_at IS NULL AND status != \'Rejected\' AND (' . implode(' OR ', $conditions) . ') LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * Looks up a partner by application_ref + upload_token (Phase 3's
 * pre-login document upload/preview gate). Returns null if the ref
 * doesn't exist or the token doesn't match — deliberately the same
 * generic failure for both, so a wrong token can't be used to probe
 * whether a given ref exists.
 */
function b2b_partner_by_token(PDO $pdo, string $applicationRef, string $token): ?array
{
    if ($token === '') {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM b2b_partners WHERE application_ref = ? AND archived_at IS NULL');
    $stmt->execute([$applicationRef]);
    $partner = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$partner || !$partner['upload_token'] || !hash_equals($partner['upload_token'], $token)) {
        return null;
    }
    return $partner;
}

/**
 * Shared validation + storage for a document upload — extracted from
 * b2b-document-upload.php so the same extension/MIME whitelist and size
 * cap also back the admin "manually add a document" path in
 * admin/b2b-partner.php, instead of a second, easily-drifting copy of
 * this logic. $autoVerify marks the document Verified immediately
 * (verified_by/verified_at set to the uploader) — used only for the
 * staff-added path, where a Super Admin/B2B Admin/Relationship Manager
 * is adding a document they've already reviewed (e.g. received by email
 * because the partner's own upload was blocked by a hosting firewall),
 * so it would be circular to re-queue it into their own verification list.
 *
 * @param array $file One element of $_FILES, e.g. $_FILES['file'].
 * @return array{success:bool,code?:int,message?:string,doc_id?:int,filename?:string,status?:string}
 */
function b2b_save_uploaded_document(PDO $pdo, array $partner, string $docType, array $file, string $uploadedBy, string $uploaderRole, bool $autoVerify = false): array
{
    if (!array_key_exists($docType, B2B_DOC_TYPES)) {
        return ['success' => false, 'code' => 422, 'message' => 'Unknown document type.'];
    }
    if ($docType === 'IATA' && !$partner['iata_registered']) {
        return ['success' => false, 'code' => 422, 'message' => 'IATA certificate is only applicable for IATA-registered partners.'];
    }
    if (empty($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['success' => false, 'code' => 422, 'message' => 'Please choose a file to upload.'];
    }

    $allowedExtensions = json_decode(b2b_setting($pdo, 'allowed_file_types', '["pdf","jpg","jpeg","png","doc","docx"]'), true) ?: ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
    $maxSizeMb = (int) b2b_setting($pdo, 'max_upload_size_mb', '10');
    $maxSizeBytes = $maxSizeMb * 1024 * 1024;

    $originalName = $file['name'];
    $tmpPath = $file['tmp_name'];
    $size = (int) $file['size'];

    if ($size > $maxSizeBytes) {
        return ['success' => false, 'code' => 422, 'message' => "File is too large. Maximum size is {$maxSizeMb} MB."];
    }

    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExtensions, true)) {
        return ['success' => false, 'code' => 422, 'message' => 'Unsupported file type. Allowed: ' . strtoupper(implode(', ', $allowedExtensions)) . '.'];
    }

    $mimeAllowlist = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'doc' => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
    ];
    $detectedMime = crm_detect_mime_type($tmpPath);
    $expectedMimes = $mimeAllowlist[$ext] ?? [];
    if (!in_array($detectedMime, $expectedMimes, true)) {
        return ['success' => false, 'code' => 422, 'message' => 'The file content does not match its extension. Please upload a genuine ' . strtoupper($ext) . ' file.'];
    }

    $targetDir = __DIR__ . '/../uploads/b2b-partners/' . $partner['application_ref'];
    if (!is_dir($targetDir) && !mkdir($targetDir, 0770, true) && !is_dir($targetDir)) {
        return ['success' => false, 'code' => 500, 'message' => 'Could not create the storage folder for this partner. Please check that uploads/b2b-partners/ is writable on the server.'];
    }
    $storedFilename = $partner['application_ref'] . '-' . $docType . '-' . time() . '.' . $ext;
    $targetPath = $targetDir . '/' . $storedFilename;

    if (!move_uploaded_file($tmpPath, $targetPath)) {
        return ['success' => false, 'code' => 500, 'message' => 'Could not save the uploaded file. Please try again.'];
    }

    // Versioning: find the current row for this doc_type (if any) so the new upload supersedes it.
    $existingStmt = $pdo->prepare('SELECT id FROM b2b_partner_documents WHERE partner_id = ? AND doc_type = ? ORDER BY id DESC LIMIT 1');
    $existingStmt->execute([$partner['id'], $docType]);
    $replacesId = $existingStmt->fetchColumn() ?: null;

    $now = gmdate('c');
    $status = $autoVerify ? 'Verified' : 'Pending';
    $insert = $pdo->prepare('INSERT INTO b2b_partner_documents (
        partner_id, doc_type, original_filename, stored_filename, mime, size, status, replaces_document_id, verified_by, verified_at, uploaded_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $insert->execute([
        $partner['id'], $docType, $originalName, $storedFilename, $detectedMime, $size, $status, $replacesId ?: null,
        $autoVerify ? $uploadedBy : null, $autoVerify ? $now : null, $now,
    ]);
    $docId = (int) $pdo->lastInsertId();

    b2b_log_audit(
        $pdo, 'document', $docId, $uploadedBy, $uploaderRole,
        'Document uploaded: ' . B2B_DOC_TYPES[$docType] . ($autoVerify ? ' (added by staff, auto-verified)' : ''),
        '', $originalName
    );
    b2b_notify(
        $pdo, null, 'b2b_document_uploaded',
        "{$partner['company_name']} " . ($autoVerify ? 'had a document added by staff' : 'uploaded a document') . " ({$docType}) for {$partner['application_ref']}.",
        $partner['id']
    );

    return ['success' => true, 'doc_id' => $docId, 'filename' => $originalName, 'status' => $status];
}

/** Matches forex_status_class()'s exact slug-generation pattern — one CSS rule per status lives in admin.css. */
function b2b_status_class(string $status): string
{
    return 'b2b-status-' . strtolower(str_replace([' ', '/'], ['-', ''], $status));
}

function b2b_doc_status_class(string $status): string
{
    return 'b2b-doc-' . strtolower(str_replace(' ', '-', $status));
}

function b2b_quote_status_class(string $status): string
{
    return 'b2b-quote-' . strtolower(str_replace(' ', '-', $status));
}

function b2b_invoice_status_class(string $status): string
{
    return 'b2b-inv-' . strtolower(str_replace(' ', '-', $status));
}

/**
 * Appends one row to the append-only b2b_wallet_transactions ledger and
 * updates the cached b2b_partners.wallet_balance to match — the single
 * place every wallet-affecting action (admin credit/debit/adjustment,
 * applying wallet credit to an invoice) goes through, so the cached
 * balance and the ledger's running total can never drift apart.
 */
function b2b_wallet_record(PDO $pdo, int $partnerId, string $type, float $amount, string $reason, string $recordedBy): float
{
    $stmt = $pdo->prepare('SELECT wallet_balance FROM b2b_partners WHERE id = ?');
    $stmt->execute([$partnerId]);
    $currentBalance = (float) $stmt->fetchColumn();

    $isDebit = in_array($type, ['Debit', 'Payment Applied'], true);
    $newBalance = round($isDebit ? $currentBalance - $amount : $currentBalance + $amount, 2);

    $ref = b2b_generate_ref($pdo, 'B2B-WLT');
    $pdo->prepare('INSERT INTO b2b_wallet_transactions (partner_id, transaction_ref, type, amount, balance_after, reason, recorded_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$partnerId, $ref, $type, $amount, $newBalance, $reason, $recordedBy, gmdate('c')]);
    $pdo->prepare('UPDATE b2b_partners SET wallet_balance = ?, updated_at = ? WHERE id = ?')->execute([$newBalance, gmdate('c'), $partnerId]);

    return $newBalance;
}

/** Recomputes and persists an invoice's status from its total vs. sum of recorded payments — Issued/Partially Paid/Paid, never touching Draft/Cancelled which are set explicitly elsewhere. */
function b2b_invoice_recalc_status(PDO $pdo, int $invoiceId): string
{
    $invStmt = $pdo->prepare('SELECT total, status FROM b2b_invoices WHERE id = ?');
    $invStmt->execute([$invoiceId]);
    $invoice = $invStmt->fetch(PDO::FETCH_ASSOC);
    if (!$invoice || in_array($invoice['status'], ['Draft', 'Cancelled'], true)) {
        return $invoice['status'] ?? '';
    }

    $paidStmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM b2b_invoice_payments WHERE invoice_id = ?');
    $paidStmt->execute([$invoiceId]);
    $paid = (float) $paidStmt->fetchColumn();
    $total = (float) $invoice['total'];

    if ($paid <= 0) {
        $status = 'Issued';
    } elseif ($paid + 0.01 >= $total) {
        $status = 'Paid';
    } else {
        $status = 'Partially Paid';
    }

    $pdo->prepare('UPDATE b2b_invoices SET status = ? WHERE id = ?')->execute([$status, $invoiceId]);
    return $status;
}

/**
 * Scans every Verified document of a type in B2B_DOC_TYPES_WITH_EXPIRY that
 * has an expiry_date set, and:
 *  - past its expiry_date: flips status to 'Expired' and notifies once (the
 *    status change itself is the dedup guard — an already-Expired document
 *    is skipped).
 *  - within B2B_EXPIRY_ALERT_DAYS (30/15/7) of expiring: sends one alert per
 *    threshold, ever. Dedup is a b2b_audit_logs lookup for an existing
 *    "Document expiry alert: N-day" entry for that document id — no new
 *    schema needed, and it's naturally visible in the partner's own
 *    Activities timeline as a record of what was already sent.
 *
 * Callable both from the admin-triggered "Run Now" button
 * (admin/b2b-documents.php) and from b2b-cron-expiry-check.php (the
 * documented cron entry point) — same function, same guarantees either way.
 *
 * @return array{expired:int,alerted:int,checked:int}
 */
function b2b_check_document_expiries(PDO $pdo): array
{
    $placeholders = implode(',', array_fill(0, count(B2B_DOC_TYPES_WITH_EXPIRY), '?'));
    $stmt = $pdo->prepare("SELECT d.*, p.company_name, p.contact_name, p.contact_email, p.application_ref, p.assigned_manager_id
        FROM b2b_partner_documents d JOIN b2b_partners p ON p.id = d.partner_id
        WHERE d.status = 'Verified' AND d.doc_type IN ($placeholders) AND d.expiry_date IS NOT NULL AND d.expiry_date != ''");
    $stmt->execute(B2B_DOC_TYPES_WITH_EXPIRY);
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $today = new DateTimeImmutable('today', new DateTimeZone('UTC'));
    $expiredCount = 0;
    $alertedCount = 0;

    foreach ($documents as $doc) {
        $expiry = DateTimeImmutable::createFromFormat('Y-m-d', substr($doc['expiry_date'], 0, 10), new DateTimeZone('UTC'));
        if (!$expiry) {
            continue;
        }
        $daysLeft = (int) $today->diff($expiry)->format('%r%a');
        $docLabel = B2B_DOC_TYPES[$doc['doc_type']] ?? $doc['doc_type'];
        // b2b_notify_partner() audit-logs against (int) $partner['id'] — $doc
        // itself has its *own* `id` (the document row's), not the partner's,
        // so a small explicit array is passed instead of $doc directly.
        $notifyPartner = [
            'id' => (int) $doc['partner_id'],
            'contact_name' => $doc['contact_name'],
            'contact_email' => $doc['contact_email'],
        ];

        if ($daysLeft < 0) {
            $pdo->prepare("UPDATE b2b_partner_documents SET status = 'Expired' WHERE id = ?")->execute([$doc['id']]);
            b2b_log_audit($pdo, 'document', (int) $doc['id'], 'System', 'System', 'Document expired', 'Verified', 'Expired');
            b2b_notify($pdo, $doc['assigned_manager_id'] ? (int) $doc['assigned_manager_id'] : null, 'b2b_document_expired', "$docLabel for {$doc['company_name']} ({$doc['application_ref']}) has expired.", (int) $doc['partner_id']);
            b2b_notify_partner(
                $pdo, $notifyPartner, "Document Expired — {$doc['application_ref']}",
                "Dear {$doc['contact_name']},\n\nYour $docLabel on file with us has expired (expiry date: " . date('d M Y', strtotime($doc['expiry_date'])) . ").\n\nPlease upload a renewed copy at your earliest convenience to keep your partner account in good standing.\n\nRegards,\nVisaAgency.in B2B Partner Team"
            );
            $expiredCount++;
            continue;
        }

        // Checks every threshold the document has crossed (not just the
        // nearest one) so a cron gap that skips straight past 30 days to,
        // say, 12 days left still fires the missed 15-day alert as well as
        // the newly-crossed one — each threshold is independently deduped
        // via its own audit-log entry, so re-checking an already-alerted
        // threshold on a later run is a harmless no-op, not a re-send.
        foreach (B2B_EXPIRY_ALERT_DAYS as $threshold) {
            if ($daysLeft > $threshold) {
                continue;
            }
            $alertAction = "Document expiry alert: {$threshold}-day";
            $existsStmt = $pdo->prepare("SELECT COUNT(*) FROM b2b_audit_logs WHERE entity_type = 'document' AND entity_id = ? AND action = ?");
            $existsStmt->execute([$doc['id'], $alertAction]);
            if ((int) $existsStmt->fetchColumn() > 0) {
                continue;
            }

            b2b_log_audit($pdo, 'document', (int) $doc['id'], 'System', 'System', $alertAction, '', "Expires " . date('d M Y', strtotime($doc['expiry_date'])));
            b2b_notify($pdo, $doc['assigned_manager_id'] ? (int) $doc['assigned_manager_id'] : null, 'b2b_document_expiring', "$docLabel for {$doc['company_name']} ({$doc['application_ref']}) expires in $daysLeft day(s).", (int) $doc['partner_id']);
            b2b_notify_partner(
                $pdo, $notifyPartner, "Document Expiring Soon — {$doc['application_ref']}",
                "Dear {$doc['contact_name']},\n\nYour $docLabel is due to expire on " . date('d M Y', strtotime($doc['expiry_date'])) . " ($daysLeft day(s) from now).\n\nPlease upload a renewed copy before it expires to avoid any disruption to your partner account.\n\nRegards,\nVisaAgency.in B2B Partner Team"
            );
            $alertedCount++;
        }
    }

    return ['expired' => $expiredCount, 'alerted' => $alertedCount, 'checked' => count($documents)];
}

/**
 * Auto-expires quotations a partner never acted on past their valid_until
 * date — only Sent or Viewed ones (Draft hasn't reached the partner yet;
 * Accepted/Rejected/Revision Requested/Cancelled/Expired are already
 * terminal). Mirrors b2b_check_document_expiries()'s shape so both can be
 * called from the same daily cron entry point.
 */
function b2b_check_quotation_expiries(PDO $pdo): array
{
    $stmt = $pdo->prepare("SELECT q.*, p.company_name, p.contact_name, p.contact_email, p.application_ref, p.assigned_manager_id
        FROM b2b_quotations q JOIN b2b_partners p ON p.id = q.partner_id
        WHERE q.status IN ('Sent', 'Viewed') AND q.valid_until IS NOT NULL AND q.valid_until != ''");
    $stmt->execute();
    $quotations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $now = gmdate('c');
    $expiredCount = 0;

    foreach ($quotations as $q) {
        if (strtotime($q['valid_until']) >= strtotime($now)) {
            continue;
        }

        $pdo->prepare("UPDATE b2b_quotations SET status = 'Expired' WHERE id = ?")->execute([$q['id']]);
        b2b_log_audit($pdo, 'quotation', (int) $q['id'], 'System', 'System', 'Quotation expired (validity date passed)', $q['status'], 'Expired');
        b2b_notify($pdo, $q['assigned_manager_id'] ? (int) $q['assigned_manager_id'] : null, 'b2b_quotation_expired', "Quotation {$q['quotation_ref']} for {$q['company_name']} ({$q['application_ref']}) has expired unanswered.", (int) $q['partner_id']);
        b2b_notify_partner(
            $pdo, ['id' => (int) $q['partner_id'], 'contact_name' => $q['contact_name'], 'contact_email' => $q['contact_email']],
            "Quotation Expired — {$q['quotation_ref']}",
            "Dear {$q['contact_name']},\n\nQuotation {$q['quotation_ref']} (valid until " . date('d M Y', strtotime($q['valid_until'])) . ") has expired without a response.\n\nIf you still need this service, please contact our team for a fresh quotation.\n\nRegards,\nVisaAgency.in B2B Partner Team"
        );
        $expiredCount++;
    }

    return ['expired' => $expiredCount, 'checked' => count($quotations)];
}

/** Same UTF-8-to-CP1252 transliteration FPDF needs, as forex_pdf_safe() — duplicated rather than cross-required so this module has no hard dependency on includes/forex-db.php. */
function b2b_pdf_safe(?string $text): string
{
    $text = (string) $text;
    $converted = @iconv('UTF-8', 'CP1252//TRANSLIT//IGNORE', $text);
    return $converted !== false ? $converted : preg_replace('/[^\x20-\x7E]/', '', $text);
}
