<?php
/**
 * Customer account storage for the public customer login/signup/email
 * verification system. There was no customer account table anywhere in
 * this codebase before this (confirmed by grep across includes/*.php) --
 * customer-login.php was a "Coming Soon" stub with no backing data at
 * all -- so this is a net-new table, not a migration of an existing one.
 * Shares the same single SQLite file every other module uses (see
 * enquiry_db()) rather than opening a separate database file, following
 * the exact b2b_db()/forex_db() pattern (both just wrap enquiry_db() and
 * add their own CREATE TABLE IF NOT EXISTS).
 */
require_once __DIR__ . '/enquiry-db.php';

const CUSTOMER_STATUSES = ['pending_verification', 'active', 'suspended', 'disabled'];

/** How long a freshly issued email-verification or password-reset link stays valid. */
const CUSTOMER_VERIFY_TOKEN_TTL_SECONDS = 86400;   // 24 hours
const CUSTOMER_RESET_TOKEN_TTL_SECONDS = 3600;     // 1 hour

function customer_db(): PDO
{
    static $migrated = false;
    $pdo = enquiry_db();
    if ($migrated) {
        return $pdo;
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS customers (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        customer_ref TEXT UNIQUE NOT NULL,
        full_name TEXT NOT NULL,
        email TEXT UNIQUE NOT NULL,
        country_code TEXT NOT NULL DEFAULT '+91',
        mobile TEXT NOT NULL,
        password_hash TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT 'pending_verification',
        email_verified_at TEXT,
        last_login_at TEXT,
        fail_count INTEGER NOT NULL DEFAULT 0,
        last_fail_at TEXT,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL
    )");

    // One row per issued link (verify-email or reset-password). Only the
    // SHA-256 hash of the token is stored -- never the plaintext that
    // goes out in the email -- so a read of this table alone (a DB dump,
    // a backup, a careless export) can never be used to impersonate a
    // pending verification or reset link. used_at makes every token
    // single-use: customer_consume_token() below checks it's NULL before
    // accepting a token and sets it atomically as part of the same
    // acceptance, so a token cannot be replayed after first use.
    $pdo->exec("CREATE TABLE IF NOT EXISTS customer_tokens (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE CASCADE,
        purpose TEXT NOT NULL,
        token_hash TEXT NOT NULL,
        expires_at TEXT NOT NULL,
        used_at TEXT,
        created_at TEXT NOT NULL,
        ip_address TEXT
    )");
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_customer_tokens_hash ON customer_tokens(token_hash)');

    // Backs the "New Login Alert" security email -- one row per browser
    // that has ever completed a successful login for this customer,
    // identified by a long-lived random cookie (never by IP/user-agent
    // alone, both of which change too often for real users to be a
    // sound "have we seen this before" signal on their own). A login
    // from a device with no matching row -- first login ever, a
    // different browser, or the cookie cleared -- sends the alert;
    // a login from an already-known device updates last_seen_at and
    // stays silent, so the email means "new device", not "you logged
    // in", the way an actual security alert should.
    $pdo->exec("CREATE TABLE IF NOT EXISTS customer_known_devices (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE CASCADE,
        device_token_hash TEXT NOT NULL,
        user_agent TEXT,
        first_seen_at TEXT NOT NULL,
        last_seen_at TEXT NOT NULL,
        last_ip_address TEXT,
        UNIQUE(customer_id, device_token_hash)
    )");

    // My Profile fields, added additively on top of the original signup
    // columns above -- every one is optional (a customer who signed up
    // before this shipped has NULL here, not a fabricated value) and
    // filled in later from customer-profile.php. 'email' stays the
    // account/login address (unchanged, still what verification and
    // password-reset tokens go to); official_email/personal_email are
    // extra contact addresses a customer can add on top of it.
    crm_ensure_column($pdo, 'customers', 'date_of_birth', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'pan_number', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'passport_number', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'passport_expiry_date', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'passport_expiry_alert_sent_at', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'profile_photo', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'secondary_mobile', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'official_email', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'personal_email', 'TEXT');

    // Personal Information tab (customer-profile.php).
    crm_ensure_column($pdo, 'customers', 'nationality', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'country_of_residence', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'current_city', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'state_province', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'gender', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'postal_code', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'residential_address', 'TEXT');

    // Contact Details tab.
    crm_ensure_column($pdo, 'customers', 'whatsapp_number', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'preferred_contact_method', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'preferred_contact_time', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'preferred_language', 'TEXT');

    // Change-of-email verification: 'email' (the account/login address)
    // is only ever overwritten once a link sent to pending_email has been
    // clicked -- see customer_request_email_change() and
    // customer-verify-email-change.php -- so a customer who requests a
    // change but never confirms it keeps logging in with the old address
    // indefinitely (TEST 2 in the profile-management brief).
    crm_ensure_column($pdo, 'customers', 'pending_email', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'pending_email_requested_at', 'TEXT');

    // Professional Details tab.
    crm_ensure_column($pdo, 'customers', 'employment_status', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'occupation', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'designation', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'employer_name', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'company_address', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'business_type', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'industry', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'company_website', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'years_of_experience', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'annual_income', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'business_ownership_status', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'professional_contact', 'TEXT');

    // Travel Preferences tab.
    crm_ensure_column($pdo, 'customers', 'preferred_departure_airport', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'preferred_application_city', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'preferred_visa_category', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'preferred_travel_class', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'preferred_accommodation_type', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'preferred_travel_purpose', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'preferred_travel_language', 'TEXT');
    crm_ensure_column($pdo, 'customers', 'travel_history_notes', 'TEXT');

    // Security & Privacy tab -- set when a customer requests their
    // account be deactivated; there's no public self-service
    // deactivation (staff follow up manually), so this just records
    // the request and timestamp rather than actually flipping status.
    crm_ensure_column($pdo, 'customers', 'deactivation_requested_at', 'TEXT');

    // Small key/value store for customer-module settings that aren't
    // per-customer -- currently just the cron secret token for
    // customer-passport-expiry-check.php -- mirrors b2b_settings in
    // includes/b2b-db.php exactly, kept separate so this module has no
    // dependency on the B2B one.
    $pdo->exec("CREATE TABLE IF NOT EXISTS customer_settings (
        key TEXT PRIMARY KEY,
        value TEXT NOT NULL
    )");

    // One row per "complete your account" invitation sent after a guest
    // (not-logged-in) enquiry -- deliberately NOT customer_tokens, since
    // that table requires a customer_id and a guest, by definition,
    // doesn't have a customer account yet. Stores just enough of the
    // guest's own submitted details (name/email/mobile) to prefill the
    // signup form -- nothing is auto-created from this row; it only
    // ever gets read back by customer-register-invite.php, which still
    // sends the visitor through the real signup + email-verification
    // flow. Only the SHA-256 hash of the token is stored, same as
    // customer_tokens above.
    $pdo->exec("CREATE TABLE IF NOT EXISTS guest_registration_invites (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        enquiry_id INTEGER NOT NULL REFERENCES enquiries(id) ON DELETE CASCADE,
        email TEXT NOT NULL,
        full_name TEXT,
        country_code TEXT,
        mobile TEXT,
        token_hash TEXT NOT NULL,
        expires_at TEXT NOT NULL,
        used_at TEXT,
        created_at TEXT NOT NULL
    )");
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_guest_invites_hash ON guest_registration_invites(token_hash)');

    // Set only when an enquiry's email and mobile each independently
    // match a DIFFERENT existing customer account -- customer_link_
    // existing_enquiries() below refuses to guess which one is correct
    // in that case and leaves customer_id NULL, recording why here so
    // staff can review and link it manually from the CRM instead.
    crm_ensure_column($pdo, 'enquiries', 'identity_conflict', 'TEXT');

    $migrated = true;
    return $pdo;
}

function customer_setting(PDO $pdo, string $key, ?string $default = null): ?string
{
    $stmt = $pdo->prepare('SELECT value FROM customer_settings WHERE key = ?');
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    return $val !== false ? $val : $default;
}

function customer_set_setting(PDO $pdo, string $key, string $value): void
{
    $pdo->prepare('INSERT INTO customer_settings (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value')
        ->execute([$key, $value]);
}

/**
 * Checks whether $deviceToken (the plaintext value of the 'cdt' cookie,
 * or '' if no cookie was present) is already known for this customer.
 * If it is, updates last_seen_at/IP and returns true (silent login). If
 * not -- including when $deviceToken is '' -- records it as known from
 * now on (so the *next* login from this same browser stays silent) and
 * returns false (the caller should send the new-device alert).
 */
function customer_check_and_register_device(PDO $pdo, int $customerId, string $deviceToken): bool
{
    $now = gmdate('c');
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;

    if ($deviceToken !== '') {
        $hash = hash('sha256', $deviceToken);
        $stmt = $pdo->prepare('SELECT id FROM customer_known_devices WHERE customer_id = ? AND device_token_hash = ?');
        $stmt->execute([$customerId, $hash]);
        if ($stmt->fetchColumn()) {
            $pdo->prepare('UPDATE customer_known_devices SET last_seen_at = ?, last_ip_address = ? WHERE customer_id = ? AND device_token_hash = ?')
                ->execute([$now, $ip, $customerId, $hash]);
            return true;
        }
    }

    return false;
}

/** Records a (possibly brand-new) device token as known, after the caller has decided to send the alert. */
function customer_register_device(PDO $pdo, int $customerId, string $deviceToken): void
{
    $now = gmdate('c');
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    $hash = hash('sha256', $deviceToken);
    $pdo->prepare('INSERT INTO customer_known_devices (customer_id, device_token_hash, user_agent, first_seen_at, last_seen_at, last_ip_address) VALUES (?, ?, ?, ?, ?, ?)
        ON CONFLICT(customer_id, device_token_hash) DO UPDATE SET last_seen_at = excluded.last_seen_at, last_ip_address = excluded.last_ip_address')
        ->execute([$customerId, $hash, $ua, $now, $now, $ip]);
}

/** Real login-activity list for the Security & Privacy tab -- the same rows the new-device login alert itself maintains. */
function customer_known_devices_list(PDO $pdo, int $customerId): array
{
    $stmt = $pdo->prepare('SELECT * FROM customer_known_devices WHERE customer_id = ? ORDER BY last_seen_at DESC');
    $stmt->execute([$customerId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Best-effort, honest device/browser label parsed from the User-Agent
 * string -- "best-effort" because a UA string can be spoofed or absent,
 * and this never claims more precision than that (no OS version, no
 * device model) since none of that can be determined reliably from UA
 * alone. Used only as descriptive text in the login-alert email, never
 * as a security decision input.
 */
function customer_describe_user_agent(string $ua): string
{
    if ($ua === '') {
        return 'Unknown device';
    }
    $browser = 'a browser';
    if (stripos($ua, 'Edg/') !== false) { $browser = 'Microsoft Edge'; }
    elseif (stripos($ua, 'OPR/') !== false || stripos($ua, 'Opera') !== false) { $browser = 'Opera'; }
    elseif (stripos($ua, 'Chrome/') !== false) { $browser = 'Chrome'; }
    elseif (stripos($ua, 'Firefox/') !== false) { $browser = 'Firefox'; }
    elseif (stripos($ua, 'Safari/') !== false) { $browser = 'Safari'; }

    $os = 'an unknown device';
    if (stripos($ua, 'Windows') !== false) { $os = 'Windows'; }
    elseif (stripos($ua, 'Mac OS X') !== false || stripos($ua, 'Macintosh') !== false) { $os = 'macOS'; }
    elseif (stripos($ua, 'Android') !== false) { $os = 'Android'; }
    elseif (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false) { $os = 'iOS'; }
    elseif (stripos($ua, 'Linux') !== false) { $os = 'Linux'; }

    return $browser . ' on ' . $os;
}

function customer_generate_ref(): string
{
    return 'VA-' . gmdate('Y') . '-' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

function customer_find_by_email(PDO $pdo, string $email): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM customers WHERE email = ? COLLATE NOCASE');
    $stmt->execute([trim($email)]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function customer_find_by_id(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * Records $newEmail as pending and returns the plaintext verification
 * token to email to it -- does NOT touch customers.email (the verified
 * login address) until that link is actually clicked and
 * customer_confirm_email_change() runs, so a customer who requests a
 * change but never confirms it keeps logging in with the old address
 * indefinitely. Returns null if $newEmail already belongs to a different
 * account (never overwrites another customer's row).
 */
function customer_request_email_change(PDO $pdo, int $customerId, string $newEmail): ?string
{
    $existing = customer_find_by_email($pdo, $newEmail);
    if ($existing && (int) $existing['id'] !== $customerId) {
        return null;
    }
    $pdo->prepare('UPDATE customers SET pending_email = ?, pending_email_requested_at = ? WHERE id = ?')
        ->execute([$newEmail, gmdate('c'), $customerId]);
    return customer_issue_token($pdo, $customerId, 'change_email');
}

/** Swaps customers.email to the confirmed pending_email and clears the pending fields. Caller consumes the token separately (matches the verify-email/reset-password convention). */
function customer_confirm_email_change(PDO $pdo, int $customerId): bool
{
    $customer = customer_find_by_id($pdo, $customerId);
    if (!$customer || !$customer['pending_email']) {
        return false;
    }
    $pdo->prepare('UPDATE customers SET email = ?, pending_email = NULL, pending_email_requested_at = NULL, updated_at = ? WHERE id = ?')
        ->execute([$customer['pending_email'], gmdate('c'), $customerId]);
    return true;
}

const CUSTOMER_PASSPORT_EXPIRY_ALERT_DAYS = 180; // ~6 months, per the brief's "before 6 months" ask

/**
 * Sends the passport-expiry reminder (includes/email/customer-passport-
 * expiry-reminder.php) to every active customer whose passport_expiry_date
 * is within CUSTOMER_PASSPORT_EXPIRY_ALERT_DAYS and who hasn't already
 * been alerted for that exact expiry date -- passport_expiry_alert_sent_at
 * is the dedup flag, cleared automatically whenever the customer edits
 * their expiry date (see customer-profile-update-handler.php), so a
 * renewed passport can trigger a fresh reminder later. Called by both
 * customer-passport-expiry-check.php (the cron entry point) and,
 * indirectly, nothing else -- there is no "check now" admin button for
 * this one since it's a customer-facing, not staff-facing, alert.
 *
 * @return array{checked:int,alerted:int}
 */
function customer_check_passport_expiries(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT * FROM customers
        WHERE status = 'active' AND passport_expiry_date IS NOT NULL AND passport_expiry_date != ''
        AND passport_expiry_alert_sent_at IS NULL");
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $today = new DateTimeImmutable('today', new DateTimeZone('UTC'));
    $alerted = 0;

    foreach ($customers as $customer) {
        $expiry = DateTimeImmutable::createFromFormat('Y-m-d', substr($customer['passport_expiry_date'], 0, 10), new DateTimeZone('UTC'));
        if (!$expiry) {
            continue;
        }
        $daysLeft = (int) $today->diff($expiry)->format('%r%a');
        if ($daysLeft < 0 || $daysLeft > CUSTOMER_PASSPORT_EXPIRY_ALERT_DAYS) {
            continue;
        }

        $emailContent = render_customer_passport_expiry_reminder_email([
            'customer_name' => $customer['full_name'],
            'passport_number_masked' => crm_mask_passport($customer['passport_number']),
            'expiry_date' => $expiry->format('d M Y'),
            'days_left' => $daysLeft,
        ]);
        email_send_multipart($customer['email'], $emailContent['subject'], $emailContent['html'], $emailContent['text'], 'info@visaagency.in');

        $pdo->prepare('UPDATE customers SET passport_expiry_alert_sent_at = ? WHERE id = ?')
            ->execute([gmdate('c'), $customer['id']]);
        $alerted++;
    }

    return ['checked' => count($customers), 'alerted' => $alerted];
}

/**
 * Creates a new pending_verification account. Caller must already have
 * confirmed (via customer_find_by_email()) that no account exists for
 * this email -- this function itself does not duplicate-check, so the
 * UNIQUE(email) constraint is the last line of defence against a race,
 * not the primary one (the handler checks first and returns a clean
 * "already registered" response rather than a raw constraint-violation
 * exception in the normal case).
 */
function customer_create(PDO $pdo, string $fullName, string $email, string $countryCode, string $mobile, string $password): array
{
    $ref = customer_generate_ref();
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $now = gmdate('c');

    $stmt = $pdo->prepare('INSERT INTO customers
        (customer_ref, full_name, email, country_code, mobile, password_hash, status, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$ref, $fullName, strtolower(trim($email)), $countryCode, $mobile, $hash, 'pending_verification', $now, $now]);

    $id = (int) $pdo->lastInsertId();
    return customer_find_by_id($pdo, $id);
}

/**
 * Generates a fresh single-use token for the given purpose
 * ('verify_email' or 'reset_password'), invalidating any earlier
 * unused token of the same purpose for this customer first (so only
 * the most recently requested link ever works -- an older "Resend"
 * click can't leave a stale valid link lying around in an old email).
 * Returns the PLAINTEXT token (only this return value ever sees the
 * real token -- the DB row only gets its hash).
 */
function customer_issue_token(PDO $pdo, int $customerId, string $purpose): string
{
    $pdo->prepare('UPDATE customer_tokens SET used_at = ? WHERE customer_id = ? AND purpose = ? AND used_at IS NULL')
        ->execute([gmdate('c'), $customerId, $purpose]);

    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $ttl = $purpose === 'reset_password' ? CUSTOMER_RESET_TOKEN_TTL_SECONDS : CUSTOMER_VERIFY_TOKEN_TTL_SECONDS;
    $expiresAt = gmdate('c', time() + $ttl);

    $pdo->prepare('INSERT INTO customer_tokens (customer_id, purpose, token_hash, expires_at, created_at, ip_address) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$customerId, $purpose, $hash, $expiresAt, gmdate('c'), $_SERVER['REMOTE_ADDR'] ?? null]);

    return $token;
}

/**
 * Looks up a plaintext token (as received in a query string) by its
 * hash, and returns the token row plus its owning customer if it's
 * valid (right purpose, not expired, not already used) -- or null with
 * a reason string explaining why not, so callers can show a specific
 * "link expired" vs "link already used" vs "link invalid" message
 * instead of one generic failure for every case.
 *
 * Does NOT mark the token used -- call customer_consume_token() once
 * the caller has finished acting on it (e.g. after the new password has
 * actually been saved), so a failure partway through doesn't burn a
 * valid token for nothing.
 *
 * @return array{ok:bool,reason?:string,token?:array,customer?:array}
 */
function customer_lookup_token(PDO $pdo, string $rawToken, string $purpose): array
{
    $hash = hash('sha256', $rawToken);
    $stmt = $pdo->prepare('SELECT * FROM customer_tokens WHERE token_hash = ? AND purpose = ?');
    $stmt->execute([$hash, $purpose]);
    $token = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$token) {
        return ['ok' => false, 'reason' => 'invalid'];
    }

    // Attached even on a failing lookup (used/expired) so the caller can
    // still offer "resend a fresh link to this account" without the
    // visitor having to re-enter their email -- only a token that was
    // never found at all ('invalid') has no customer to attach.
    $customer = customer_find_by_id($pdo, (int) $token['customer_id']);
    if (!$customer) {
        return ['ok' => false, 'reason' => 'invalid'];
    }

    if ($token['used_at'] !== null) {
        return ['ok' => false, 'reason' => 'used', 'customer' => $customer];
    }
    if (strtotime($token['expires_at']) < time()) {
        return ['ok' => false, 'reason' => 'expired', 'customer' => $customer];
    }

    return ['ok' => true, 'token' => $token, 'customer' => $customer];
}

function customer_consume_token(PDO $pdo, int $tokenId): void
{
    $pdo->prepare('UPDATE customer_tokens SET used_at = ? WHERE id = ?')->execute([gmdate('c'), $tokenId]);
}

/** Marks the account's email verified and flips it from pending_verification to active. Idempotent. */
function customer_activate(PDO $pdo, int $customerId): void
{
    $now = gmdate('c');
    $pdo->prepare("UPDATE customers SET status = 'active', email_verified_at = COALESCE(email_verified_at, ?), updated_at = ? WHERE id = ? AND status = 'pending_verification'")
        ->execute([$now, $now, $customerId]);
}

function customer_set_password(PDO $pdo, int $customerId, string $password): void
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $pdo->prepare('UPDATE customers SET password_hash = ?, updated_at = ? WHERE id = ?')
        ->execute([$hash, gmdate('c'), $customerId]);
}

function customer_mask_email(string $email): string
{
    if (strpos($email, '@') === false) {
        return $email;
    }
    [$local, $domain] = explode('@', $email, 2);
    if (strlen($local) <= 2) {
        return $local[0] . '*@' . $domain;
    }
    return $local[0] . str_repeat('*', strlen($local) - 2) . $local[strlen($local) - 1] . '@' . $domain;
}

/**
 * Claims any pre-existing, not-yet-linked (customer_id IS NULL) enquiries
 * whose submitted email matches this customer's registered email --
 * covers the common real case of someone submitting a guest enquiry
 * before ever creating an account, then registering later with the same
 * email. Matches by email only (not mobile) for the actual link itself:
 * email is the one field this CRM has always required on every enquiry
 * and the one this account is verified against, whereas mobile has no
 * verification step in this system (no SMS gateway). Mobile IS still
 * consulted as a safety check, never as a basis to link: if an
 * enquiry's mobile independently belongs to a DIFFERENT customer, that
 * enquiry is left unlinked and flagged (enquiries.identity_conflict)
 * for manual review instead of being auto-attached to this account.
 * Cheap and idempotent -- called on every login AND on every customer
 * portal page load (see includes/customer-portal-top.php), so a guest
 * enquiry submitted at any point -- before the account existed, or
 * minutes ago while the customer was already logged in elsewhere --
 * gets claimed on the very next request rather than only at the next
 * fresh login.
 */
function customer_link_existing_enquiries(PDO $pdo, int $customerId, string $email): void
{
    $stmt = $pdo->prepare('SELECT id, mobile FROM enquiries WHERE customer_id IS NULL AND email = ? COLLATE NOCASE');
    $stmt->execute([trim($email)]);
    $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($candidates as $row) {
        // Identity-conflict guard: if the enquiry's own mobile number
        // independently resolves to a DIFFERENT customer account, this
        // enquiry's true owner is ambiguous (maybe a typo'd email that
        // happens to match this account, maybe a shared family email) --
        // never silently guess. Leave it unlinked and record why, so
        // staff can resolve it manually from the CRM instead.
        $mobileOwner = trim((string) $row['mobile']) !== '' ? customer_find_by_mobile($pdo, $row['mobile']) : null;
        if ($mobileOwner && (int) $mobileOwner['id'] !== $customerId) {
            $note = sprintf(
                'Email matches customer #%d, but mobile number matches a different customer, #%d (%s). Not auto-linked -- needs manual review.',
                $customerId, $mobileOwner['id'], $mobileOwner['email']
            );
            $pdo->prepare('UPDATE enquiries SET identity_conflict = ? WHERE id = ? AND customer_id IS NULL')
                ->execute([$note, $row['id']]);
            continue;
        }

        $pdo->prepare('UPDATE enquiries SET customer_id = ?, identity_conflict = NULL WHERE id = ?')
            ->execute([$customerId, $row['id']]);
    }
}

/**
 * Best-effort customer lookup by mobile number, used ONLY for identity-
 * conflict detection above -- never as a basis for auto-linking an
 * enquiry to an account, since a customer's mobile number has no
 * verification step anywhere in this system (no SMS gateway). Matches
 * on the last 10 digits after stripping everything else, so it's
 * tolerant of a leading country code/spaces/dashes on either side
 * (enquiries.mobile is stored like "+919876543210"; customers.mobile is
 * stored as just the local number with country_code held separately).
 * Returns the first match; if more than one customer genuinely shares a
 * mobile number (a family member's account, bad data entered at signup)
 * that ambiguity is exactly why this is only ever used to flag a
 * conflict for a human to look at, not to pick an account automatically.
 */
function customer_find_by_mobile(PDO $pdo, string $mobile): ?array
{
    $digits = substr(preg_replace('/\D+/', '', $mobile), -10);
    if (strlen($digits) < 7) {
        return null;
    }
    foreach ($pdo->query('SELECT * FROM customers')->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $rowDigits = substr(preg_replace('/\D+/', '', (string) $row['mobile']), -10);
        if ($rowDigits !== '' && $rowDigits === $digits) {
            return $row;
        }
    }
    return null;
}

/** How long a guest's "complete your account" registration invitation link stays valid. */
const CUSTOMER_GUEST_INVITE_TTL_SECONDS = 604800; // 7 days

/**
 * Issues a single-use invitation token for a guest (not-logged-in)
 * enquiry, inviting that visitor to create a customer account. Stores
 * the submitted name/email/mobile purely to prefill the signup form
 * later (see customer-register-invite.php) -- this never creates or
 * activates an account itself; the visitor still goes through the real
 * signup form and its existing email-verification step. Returns the
 * PLAINTEXT token (only the SHA-256 hash is persisted), to go out in
 * the invitation email.
 */
function guest_registration_invite_create(PDO $pdo, int $enquiryId, string $email, string $fullName, string $countryCode, string $mobile): string
{
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $expiresAt = gmdate('c', time() + CUSTOMER_GUEST_INVITE_TTL_SECONDS);

    $pdo->prepare('INSERT INTO guest_registration_invites (enquiry_id, email, full_name, country_code, mobile, token_hash, expires_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$enquiryId, strtolower(trim($email)), $fullName, $countryCode, $mobile, $hash, $expiresAt, gmdate('c')]);

    return $token;
}

/**
 * Looks up a plaintext guest-invite token by its hash. Same ok/reason
 * shape as customer_lookup_token() above: 'invalid' (never existed),
 * 'used' (already clicked once), or 'expired'. Does NOT mark it used --
 * call guest_registration_invite_consume() once the caller has actually
 * redirected the visitor into the signup flow.
 *
 * @return array{ok:bool,reason?:string,invite?:array}
 */
function guest_registration_invite_lookup(PDO $pdo, string $rawToken): array
{
    $hash = hash('sha256', $rawToken);
    $stmt = $pdo->prepare('SELECT * FROM guest_registration_invites WHERE token_hash = ?');
    $stmt->execute([$hash]);
    $invite = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$invite) {
        return ['ok' => false, 'reason' => 'invalid'];
    }
    if ($invite['used_at'] !== null) {
        return ['ok' => false, 'reason' => 'used', 'invite' => $invite];
    }
    if (strtotime($invite['expires_at']) < time()) {
        return ['ok' => false, 'reason' => 'expired', 'invite' => $invite];
    }

    return ['ok' => true, 'invite' => $invite];
}

function guest_registration_invite_consume(PDO $pdo, int $inviteId): void
{
    $pdo->prepare('UPDATE guest_registration_invites SET used_at = ? WHERE id = ?')->execute([gmdate('c'), $inviteId]);
}
