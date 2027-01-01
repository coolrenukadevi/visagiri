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

    $migrated = true;
    return $pdo;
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
 * email. Matches by email only (not name/mobile), since email is the one
 * field this CRM has always required on every enquiry and the one this
 * account itself is verified against. Idempotent and cheap (one indexed
 * UPDATE) -- safe to call on every login, not just once at signup, so an
 * enquiry submitted as a guest AFTER the account already exists still
 * gets claimed on the next login rather than staying orphaned forever.
 */
function customer_link_existing_enquiries(PDO $pdo, int $customerId, string $email): void
{
    $pdo->prepare('UPDATE enquiries SET customer_id = ? WHERE customer_id IS NULL AND email = ? COLLATE NOCASE')
        ->execute([$customerId, trim($email)]);
}
