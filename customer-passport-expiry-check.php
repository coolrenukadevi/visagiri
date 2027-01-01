<?php
/**
 * Cron entry point for customer passport expiry monitoring. Mirrors
 * b2b-cron-expiry-check.php's exact structure (CLI vs URL-token auth,
 * plain-text summary output) for the customer-facing passport reminder
 * instead of B2B partner documents.
 *
 * Deployment (cPanel):
 *   Preferred -- real CLI cron, once daily:
 *     0 7 * * *  /usr/bin/php /home/USERNAME/public_html/customer-passport-expiry-check.php
 *
 *   Fallback -- shared hosts that only offer "cron via URL" (wget/curl),
 *   not real CLI cron:
 *     0 7 * * *  wget -q -O /dev/null "https://visaagency.in/customer-passport-expiry-check.php?token=YOUR_CRON_SECRET_TOKEN"
 *   The token is the customer_settings 'cron_secret_token' value --
 *   generate one and save it with customer_set_setting() before relying
 *   on the URL fallback; requests without a valid token are rejected.
 */
require_once __DIR__ . '/includes/customer-db.php';
require_once __DIR__ . '/includes/email/customer-passport-expiry-reminder.php';

$isCli = PHP_SAPI === 'cli';

if (!$isCli) {
    $pdo = customer_db();
    $expected = customer_setting($pdo, 'cron_secret_token', '');
    $provided = $_GET['token'] ?? '';
    if ($expected === '' || !hash_equals($expected, (string) $provided)) {
        http_response_code(403);
        header('Content-Type: text/plain');
        exit("Forbidden.\n");
    }
}

$pdo = customer_db();
$result = customer_check_passport_expiries($pdo);

$summary = sprintf(
    "Customer passport expiry check complete. Checked: %d. Reminders sent: %d.\n",
    $result['checked'], $result['alerted']
);

if ($isCli) {
    fwrite(STDOUT, $summary);
} else {
    header('Content-Type: text/plain');
    echo $summary;
}
