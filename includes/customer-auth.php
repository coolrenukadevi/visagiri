<?php
/**
 * Session-based auth for the customer portal. Mirrors the shape of
 * includes/partner-auth.php (attempt/require/session helpers,
 * session_regenerate_id on success) with its own session keys
 * ($_SESSION['customer_id'] etc., distinct from partner_user/admin_user/
 * forex_customer_mobile) so a customer, partner, admin and forex-OTP
 * session can all coexist in the same browser without colliding.
 *
 * Login identifier is email OR registered mobile number (brief
 * requirement) -- customer_attempt_login() tries both.
 *
 * Anti-enumeration: a wrong password and a nonexistent identifier both
 * return the exact same generic "Invalid email/mobile or password."
 * message. The more specific status messages (not verified / suspended
 * / disabled) are only ever returned AFTER the submitted password has
 * already been confirmed correct for a real account -- at that point the
 * caller has already proven they hold the real password, so revealing
 * the account's state is not a new enumeration vector the same way a
 * pre-password-check branch would be.
 */
require_once __DIR__ . '/customer-db.php';

const CUSTOMER_LOGIN_MAX_FAILS = 5;
const CUSTOMER_LOGIN_LOCKOUT_SECONDS = 30;

/**
 * How long a customer portal session stays valid after login, no matter
 * how the browser keeps sending the session cookie -- including with
 * "Remember Me" checked, which only extends the cookie's own lifetime
 * (see customer_attempt_login() below), not this. After this many
 * seconds since customer_login_at, the session is treated as expired
 * and customer_session_expire_if_stale() logs it out on the next
 * request, same as an explicit Logout click.
 */
const CUSTOMER_SESSION_MAX_AGE_SECONDS = 3600; // 1 hour

/**
 * Logs out a session whose login is older than
 * CUSTOMER_SESSION_MAX_AGE_SECONDS. Called from both customer_logged_in()
 * and customer_require_login() so every entry point into the portal (and
 * every public-page nav-state peek) enforces the same 1-hour cutoff,
 * rather than relying on PHP's own session.gc_maxlifetime, which is a
 * best-effort garbage-collection setting, not a guaranteed per-session
 * expiry.
 */
function customer_session_expire_if_stale(): void
{
    if (empty($_SESSION['customer_id']) || empty($_SESSION['customer_login_at'])) {
        return;
    }
    if (time() - (int) $_SESSION['customer_login_at'] > CUSTOMER_SESSION_MAX_AGE_SECONDS) {
        customer_logout();
    }
}

function customer_require_login(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    customer_session_expire_if_stale();
    if (empty($_SESSION['customer_id'])) {
        header('Location: customer-login');
        exit;
    }
}

function customer_logged_in(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    customer_session_expire_if_stale();
    return !empty($_SESSION['customer_id']);
}

function customer_session_id(): int
{
    return (int) ($_SESSION['customer_id'] ?? 0);
}

function customer_session_name(): string
{
    return $_SESSION['customer_name'] ?? 'Customer';
}

/**
 * @return array{success:bool,message:string,code?:string}
 * code (when present) distinguishes the failure reason for the caller's
 * UI (e.g. to show a "Resend verification email" action specifically
 * for 'not_verified') without the message text itself having to be
 * parsed.
 */
function customer_attempt_login(string $identifier, string $password, bool $rememberMe = false): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $pdo = customer_db();
    $identifier = trim($identifier);
    $digits = preg_replace('/\D/', '', $identifier);

    if (strpos($identifier, '@') !== false) {
        $customer = customer_find_by_email($pdo, $identifier);
    } else {
        $stmt = $pdo->prepare('SELECT * FROM customers WHERE mobile = ?');
        $stmt->execute([$digits]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    $generic = ['success' => false, 'message' => 'Invalid email/mobile or password.', 'code' => 'invalid_credentials'];

    if (!$customer) {
        // Still run password_hash's own verify cost against a dummy hash so a
        // nonexistent-account response takes about as long as a wrong-password
        // one -- otherwise a timing difference between "no such row" (fast)
        // and "row found, hash mismatch" (slower) becomes its own enumeration
        // side-channel.
        password_verify($password, '$2y$10$4KOAQAPUFCrUPBgka36X6OX7tf4VC3kT6lQ1eR9Ig8.jAuIveqt.a');
        return $generic;
    }

    $failCount = (int) $customer['fail_count'];
    $lastFail = $customer['last_fail_at'] ? strtotime($customer['last_fail_at']) : 0;
    if ($failCount >= CUSTOMER_LOGIN_MAX_FAILS && (time() - $lastFail) < CUSTOMER_LOGIN_LOCKOUT_SECONDS) {
        return ['success' => false, 'message' => 'Too many failed attempts. Please wait 30 seconds and try again.', 'code' => 'locked_out'];
    }

    if (!password_verify($password, $customer['password_hash'])) {
        $pdo->prepare('UPDATE customers SET fail_count = fail_count + 1, last_fail_at = ? WHERE id = ?')
            ->execute([gmdate('c'), $customer['id']]);
        return $generic;
    }

    // Password confirmed correct from here on -- safe to reveal account state.
    if ($customer['status'] === 'pending_verification') {
        return ['success' => false, 'message' => 'Please verify your email address before logging in.', 'code' => 'not_verified'];
    }
    if ($customer['status'] === 'suspended') {
        return ['success' => false, 'message' => 'Your account has been suspended. Please contact support.', 'code' => 'suspended'];
    }
    if ($customer['status'] === 'disabled') {
        return ['success' => false, 'message' => 'Your account is disabled. Please contact support.', 'code' => 'disabled'];
    }

    $pdo->prepare('UPDATE customers SET fail_count = 0, last_login_at = ?, updated_at = ? WHERE id = ?')
        ->execute([gmdate('c'), gmdate('c'), $customer['id']]);

    $_SESSION['customer_id'] = (int) $customer['id'];
    $_SESSION['customer_name'] = $customer['full_name'];
    $_SESSION['customer_email'] = $customer['email'];
    $_SESSION['customer_login_at'] = time();
    session_regenerate_id(true);

    if ($rememberMe) {
        // Extends only the cookie's own lifetime (30 days) -- the
        // server-side session data itself still expires on its normal
        // schedule, this just stops the browser from discarding the
        // cookie when it closes.
        $params = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires' => time() + 30 * 86400,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    customer_check_device_and_alert($pdo, $customer);
    customer_link_existing_enquiries($pdo, (int) $customer['id'], $customer['email']);

    return ['success' => true, 'message' => 'Logged in.'];
}

/**
 * New Login Alert: fires only for a device/browser this account hasn't
 * logged in from before (see customer_check_and_register_device() in
 * customer-db.php) -- not on every login, which would make the alert
 * meaningless noise instead of a signal worth paying attention to.
 * Identified by a long-lived ('cdt') cookie rather than IP/user-agent
 * alone, both of which change too often for genuine users (mobile
 * networks, VPNs, browser updates) to be a sound "is this really new"
 * signal by themselves.
 */
function customer_check_device_and_alert(PDO $pdo, array $customer): void
{
    require_once __DIR__ . '/email/customer-login-alert.php';

    $deviceToken = $_COOKIE['cdt'] ?? '';
    if (customer_check_and_register_device($pdo, (int) $customer['id'], $deviceToken)) {
        return; // known device -- stay silent
    }

    if ($deviceToken === '') {
        $deviceToken = bin2hex(random_bytes(32));
        setcookie('cdt', $deviceToken, [
            'expires' => time() + 365 * 86400,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    customer_register_device($pdo, (int) $customer['id'], $deviceToken);

    $emailContent = render_customer_login_alert_email([
        'customer_name' => $customer['full_name'],
        'login_time' => gmdate('j F Y, g:i A') . ' UTC',
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'Not available',
        'device_description' => customer_describe_user_agent((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')),
        'reset_url' => email_base_url() . '/customer-forgot-password',
    ]);
    email_send_multipart($customer['email'], $emailContent['subject'], $emailContent['html'], $emailContent['text'], 'info@visaagency.in');
}

function customer_logout(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['customer_email'], $_SESSION['customer_login_at']);
    session_regenerate_id(true);
}
