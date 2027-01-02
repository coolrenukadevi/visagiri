<?php
/**
 * Work Visa was retired as a standalone service -- it was never one of
 * the researched, database-backed visa categories (see VISA_CATEGORY_DEFS
 * in includes/visa-content-db.php: tourist/business/family/transit/
 * medical/sports/crew/extension), only a separate marketing page. Every
 * internal link to it has been removed (nav, footer, sitemap, visa
 * services hub, service listings, enquiry forms); this permanent
 * redirect covers anyone who still has the old URL bookmarked or indexed.
 */
header('Location: /visa-services', true, 301);
exit;
