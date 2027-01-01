<?php
/**
 * Lightweight, SQLite-backed rate limiting for the public POST endpoints
 * (architecture audit Phase 6) -- fixed-window counting per IP per
 * endpoint, using the same database every other module in this codebase
 * already shares (see includes/enquiry-db.php). No new infrastructure
 * (Redis, memcached) for what only needs to survive a handful of abusive
 * requests a minute; this is the same trade-off already made for every
 * other piece of this stack.
 *
 * Deliberately generous limits: this guards against scripted abuse
 * (a bot hammering the endpoint), not against a busy but legitimate day.
 * A real visitor submitting the same form twice in a minute is still
 * allowed through.
 */

function rate_limit_table(PDO $pdo): void
{
    static $created = false;
    if ($created) {
        return;
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS rate_limit_hits (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        bucket_key TEXT NOT NULL,
        window_start INTEGER NOT NULL,
        count INTEGER NOT NULL DEFAULT 0,
        UNIQUE(bucket_key, window_start)
    )");
    $created = true;
}

/**
 * Returns true if this request is within the limit (and counts it),
 * false if the caller should be rejected. $maxPerWindow requests are
 * allowed per $windowSeconds, per (IP, $endpoint) pair.
 */
function rate_limit_allow(PDO $pdo, string $endpoint, int $maxPerWindow = 12, int $windowSeconds = 60): bool
{
    rate_limit_table($pdo);

    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $windowStart = intdiv(time(), $windowSeconds) * $windowSeconds;
    $bucketKey = $endpoint . ':' . $ip;

    // Opportunistic cleanup of old windows -- cheap (indexed-ish via the
    // UNIQUE key) and keeps this table from growing without bound, same
    // "runs on every request, self-maintains" pattern used elsewhere in
    // this codebase rather than needing a separate cron job.
    $pdo->prepare('DELETE FROM rate_limit_hits WHERE window_start < ?')
        ->execute([$windowStart - $windowSeconds * 10]);

    $pdo->prepare('INSERT INTO rate_limit_hits (bucket_key, window_start, count) VALUES (?, ?, 1)
        ON CONFLICT(bucket_key, window_start) DO UPDATE SET count = count + 1')
        ->execute([$bucketKey, $windowStart]);

    $current = $pdo->prepare('SELECT count FROM rate_limit_hits WHERE bucket_key = ? AND window_start = ?');
    $current->execute([$bucketKey, $windowStart]);
    $count = (int) $current->fetchColumn();

    return $count <= $maxPerWindow;
}
