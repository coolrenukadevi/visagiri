<?php
/**
 * CSRF protection for the site's two public enquiry intake forms (the
 * sitewide Enquiry Now popup and the header Quick Enquiry dialogue) —
 * architecture audit Phase 2, extending the same session-token pattern
 * already used for the B2B and Forex portals (see includes/b2b-csrf.php)
 * to the one public POST path that didn't have it yet: the site's
 * single highest-traffic write path.
 *
 * This is in addition to, not instead of, each handler's existing
 * submission_token: that one is an idempotency guard against double
 * submits (same token -> same stored enquiry, no duplicate row), not an
 * anti-forgery check -- a forged cross-site request can supply any
 * submission_token value it likes, since that field carries no secret.
 * This token does, because it's tied to the visitor's own session.
 */

function public_csrf_token(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['public_csrf_token'])) {
        $_SESSION['public_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['public_csrf_token'];
}

/** Hidden form field to drop inside every public enquiry <form>. */
function public_csrf_field(): string
{
    return '<input type="hidden" name="public_csrf" value="' . htmlspecialchars(public_csrf_token()) . '">';
}

function public_csrf_valid(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $expected = $_SESSION['public_csrf_token'] ?? '';
    $submitted = $_POST['public_csrf'] ?? '';
    return $expected !== '' && $submitted !== '' && hash_equals($expected, $submitted);
}
