<?php
/**
 * Visa Updates & Alerts -- reuses the exact same resource_articles table
 * and resource_articles_published()/resource_article_public_url() helpers
 * the public visa-updates.php/visa-alerts.php/embassy-news.php pages
 * already use (includes/resource-articles-db.php), so this is a partner-
 * branded front end onto the same real content pipeline, not a second
 * news system. Staff already have a working CMS for these at
 * admin/resource-articles.php; whatever they publish there appears here
 * automatically. If nothing has been published yet, this shows the same
 * honest empty state the public pages show -- never fabricated content.
 */
$PP_PAGE_TITLE = 'Visa Updates & Alerts';
$PP_ACTIVE_NAV = 'visa-updates';
require __DIR__ . '/includes/partner-layout-top.php';
require_once __DIR__ . '/includes/resource-articles-db.php';

$vuPdo = resource_articles_db();
$vuTabs = [
    'visa-update' => 'Visa Updates',
    'visa-alert' => 'Visa Alerts',
    'embassy-news' => 'Embassy News',
];
$vuActiveTab = $_GET['tab'] ?? 'visa-update';
if (!isset($vuTabs[$vuActiveTab])) {
    $vuActiveTab = 'visa-update';
}
$vuArticles = resource_articles_published($vuPdo, $vuActiveTab, 100);
?>
<div class="pp-page-header">
    <div>
        <h1 class="pp-page-title">Visa Updates &amp; Alerts</h1>
        <p class="pp-page-subtitle">Policy changes, urgent alerts and embassy announcements for the destinations we assist with.</p>
    </div>
</div>

<div class="pp-card" style="padding-bottom:0;">
    <div class="pp-detail-tabs">
        <?php foreach ($vuTabs as $key => $label): ?>
        <a href="?tab=<?php echo htmlspecialchars($key); ?>" class="pp-detail-tab<?php echo $key === $vuActiveTab ? ' is-active' : ''; ?>" style="text-decoration:none;"><?php echo htmlspecialchars($label); ?></a>
        <?php endforeach; ?>
    </div>

    <div style="padding:20px 4px;">
        <?php if (!$vuArticles): ?>
        <p class="pp-empty-note">No <?php echo htmlspecialchars(strtolower($vuTabs[$vuActiveTab])); ?> published yet -- check back soon, or ask your Relationship Manager for the current position on your destination.</p>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:14px;">
            <?php foreach ($vuArticles as $art): ?>
            <a href="<?php echo htmlspecialchars(resource_article_public_url($art['category'], $art['slug'])); ?>" target="_blank" rel="noopener" class="pp-card" style="display:block;text-decoration:none;">
                <div style="font-size:11px;color:var(--text);margin-bottom:4px;"><?php echo $art['published_at'] ? htmlspecialchars(date('j M Y', strtotime($art['published_at']))) : ''; ?></div>
                <h3 style="margin:0 0 6px;font-size:15px;color:var(--header);"><?php echo htmlspecialchars($art['title']); ?></h3>
                <p style="margin:0;font-size:13px;color:var(--text);"><?php echo htmlspecialchars($art['excerpt'] ?? ''); ?></p>
                <span style="font-size:12.5px;color:var(--theme);font-weight:600;">Read More &rarr;</span>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/partner-layout-bottom.php'; ?>
