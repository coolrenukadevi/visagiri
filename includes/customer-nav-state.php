<?php
/**
 * Read-only peek at whether a customer portal account is logged in, for
 * the public site's header nav -- mirrors includes/forex-customer-nav-
 * state.php / includes/partner-nav-state.php exactly. Deliberately does
 * NOT require customer-auth.php/customer-db.php, so every public page
 * doesn't pay for a DB connection just to decide which nav link to
 * show. Still applies the same 1-hour absolute session cutoff as
 * customer_logged_in() (CUSTOMER_SESSION_MAX_AGE_SECONDS in
 * customer-auth.php) so a stale session doesn't show as "logged in" in
 * the header even on a page that never calls the real auth check --
 * it does NOT clear the session itself (no session_regenerate_id() on
 * a page that may already have sent output); the real logout happens
 * the moment the visitor lands on any page that does call
 * customer_logged_in()/customer_require_login().
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$customerNavSessionAge = !empty($_SESSION['customer_login_at']) ? (time() - (int) $_SESSION['customer_login_at']) : null;
$customerLoggedIn = !empty($_SESSION['customer_id']) && ($customerNavSessionAge === null || $customerNavSessionAge <= 3600);
$customerNavName = $customerLoggedIn ? (string) ($_SESSION['customer_name'] ?? '') : '';
