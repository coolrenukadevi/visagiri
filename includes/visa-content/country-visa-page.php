<?php
/**
 * Country x visa-category content page: /countries/{country-slug}-{category-slug}/
 * Expects $pdo (PDO) and $page (assoc array, joined countries+visa_categories+country_visa_pages)
 * from countries.php.
 */

$countryName = $page['country_name'];
$categoryName = $page['category_name'];
$titleBase = "{$countryName} {$categoryName}";

$categoryIcon = 'fa-passport';
foreach (VISA_CATEGORY_DEFS as $catDef) {
    if ($catDef['slug'] === $page['category_slug']) {
        $categoryIcon = $catDef['icon'];
        break;
    }
}

$requirementLevelLabels = ['mandatory' => 'Mandatory', 'conditional' => 'Conditional', 'recommended' => 'Recommended'];
function visa_requirement_badge_class(string $level): string
{
    return 'visa-doc-badge-' . ($level === 'mandatory' ? 'mandatory' : ($level === 'conditional' ? 'conditional' : 'recommended'));
}

/* Original/Copy + copy-count label -- only ever built from real,
   per-document researched values; returns null (no badge shown) for
   the many documents that haven't had this specific detail recorded
   yet, rather than guessing a default. */
function visa_copy_requirement_label(array $doc): ?string
{
    $copyReq = $doc['copy_requirement'] ?? null;
    $count = $doc['number_of_copies'] ?? null;
    if ($copyReq === null && $count === null) {
        return null;
    }
    if ($copyReq === 'original') {
        return 'Original';
    }
    $count = (int) $count;
    if ($count > 0) {
        return $count . ' ' . ($count === 1 ? 'Copy' : 'Copies');
    }
    return $copyReq === 'copy' ? 'Copy' : null;
}

/* A document's icon is chosen purely from keywords already present in
   its own real label text -- never a per-document fact that could be
   wrong, just a visual cue for a type the label itself names. */
function visa_document_icon(string $label): string
{
    $l = strtolower($label);
    $rules = [
        'fa-passport' => ['passport'],
        'fa-camera' => ['photo', 'photograph'],
        'fa-file-signature' => ['application form', 'covering letter', 'cover letter', 'declaration', 'consent', 'noc', 'no objection'],
        'fa-plane-departure' => ['itinerary', 'flight', 'ticket', 'onward journey', 'travel insurance'],
        'fa-bed' => ['hotel', 'accommodation'],
        'fa-sack-dollar' => ['bank statement', 'financial', 'income tax', 'itr', 'salary', 'funds', 'fee', 'sponsor'],
        'fa-briefcase' => ['business registration', 'employer', 'employment', 'company', 'incorporation'],
        'fa-envelope' => ['invitation letter', 'letter from'],
        'fa-house' => ['ties to india', 'property'],
        'fa-fingerprint' => ['biometric'],
        'fa-id-card' => ['residence pass', 'identity', 'id card', 'visa or long-term'],
        'fa-notes-medical' => ['medical', 'hospital', 'doctor'],
        'fa-ship' => ['seafarer', 'crew', 'vessel'],
    ];
    foreach ($rules as $icon => $keywords) {
        foreach ($keywords as $kw) {
            if (strpos($l, $kw) !== false) {
                return $icon;
            }
        }
    }
    return 'fa-file-lines';
}

$docsStmt = $pdo->prepare('SELECT * FROM visa_documents WHERE country_visa_page_id = ? ORDER BY category, sort_order');
$docsStmt->execute([$page['id']]);
$documentsByCategory = [];
foreach ($docsStmt->fetchAll(PDO::FETCH_ASSOC) as $d) {
    $documentsByCategory[$d['category']][] = $d;
}
$docCategoryOrder = ['Basic Documents', 'Financial Documents', 'Travel Documents', 'Supporting Documents'];

$stepsStmt = $pdo->prepare('SELECT * FROM visa_process_steps WHERE country_visa_page_id = ? ORDER BY step_number');
$stepsStmt->execute([$page['id']]);
$steps = $stepsStmt->fetchAll(PDO::FETCH_ASSOC);
if (!$steps) {
    $decoded = json_decode((string) $page['default_process_steps_json'], true);
    $steps = [];
    foreach ((array) $decoded as $i => $s) {
        $steps[] = ['step_number' => $i + 1, 'title' => $s['title'], 'description' => $s['description']];
    }
}

$faqsStmt = $pdo->prepare('SELECT * FROM visa_faqs WHERE country_visa_page_id = ? ORDER BY sort_order');
$faqsStmt->execute([$page['id']]);
$faqs = $faqsStmt->fetchAll(PDO::FETCH_ASSOC);

$feesStmt = $pdo->prepare('SELECT * FROM visa_fees WHERE country_visa_page_id = ? ORDER BY sort_order');
$feesStmt->execute([$page['id']]);
$fees = $feesStmt->fetchAll(PDO::FETCH_ASSOC);
$govFees = array_filter($fees, function ($f) { return (int) $f['is_government'] === 1; });
$serviceFees = array_filter($fees, function ($f) { return (int) $f['is_government'] === 0; });

$sourcesStmt = $pdo->prepare('SELECT * FROM visa_sources WHERE country_visa_page_id = ? ORDER BY id');
$sourcesStmt->execute([$page['id']]);
$sources = $sourcesStmt->fetchAll(PDO::FETCH_ASSOC);

$siblingStmt = $pdo->prepare("SELECT vc.name, vc.slug, cvp.page_slug
    FROM visa_categories vc
    LEFT JOIN country_visa_pages cvp ON cvp.visa_category_id = vc.id AND cvp.country_id = ? AND cvp.status = 'published'
    ORDER BY vc.sort_order");
$siblingStmt->execute([$page['c_id']]);
$siblingCategories = $siblingStmt->fetchAll(PDO::FETCH_ASSOC);

$relatedStmt = $pdo->prepare("SELECT c2.name, c2.slug, c2.flag, cvp2.page_slug
    FROM country_visa_pages cvp2
    JOIN countries c2 ON c2.id = cvp2.country_id
    WHERE cvp2.visa_category_id = ? AND cvp2.status = 'published' AND c2.id != ?
    ORDER BY c2.popularity DESC, c2.name ASC LIMIT 6");
$relatedStmt->execute([$page['vc_id'], $page['c_id']]);
$relatedDestinations = $relatedStmt->fetchAll(PDO::FETCH_ASSOC);

$pageUrl = 'https://visaagency.in' . visa_category_page_url($page['country_slug'], $page['category_slug']);
$page_title = $page['seo_title'] ?: "{$titleBase} from India | Requirements, Documents &amp; Application";
$page_description = $page['meta_description'] ?: "Apply for {$titleBase} from India. Check eligibility, documents, application process, fees, processing information and visa assistance.";
$page_canonical = $pageUrl;
$page_og_title = $page['og_title'] ?: $page_title;
$page_og_description = $page['og_description'] ?: $page_description;
$heroImageRel = 'assets/img/country-hero/' . $page['country_slug'] . '.jpg';
$heroImageHasFile = is_file(__DIR__ . '/../../' . $heroImageRel);
include __DIR__ . '/../header.php';
?>
        <!-- Hero: destination-specific (flag, country, category). Uses a
             real photo of the destination when one has been added for this
             country (assets/img/country-hero/{slug}.jpg); otherwise falls
             back to the plain brand gradient + flag so no country is ever
             left with a missing/broken image. -->
        <section class="vcp-hero<?php echo $heroImageHasFile ? ' vcp-hero-has-photo' : ''; ?>"<?php echo $heroImageHasFile ? ' style="background-image:url(' . htmlspecialchars($heroImageRel) . ')"' : ''; ?>>
            <div class="container">
                <div class="vcp-hero-flag"><?php echo htmlspecialchars($page['country_flag'] ?: ''); ?></div>
                <h1 class="vcp-hero-title">
                    <?php echo htmlspecialchars($countryName); ?>
                    <span class="vcp-hero-divider"></span>
                    <span class="vcp-hero-category"><i class="fa-solid <?php echo htmlspecialchars($categoryIcon); ?>"></i> <?php echo htmlspecialchars($categoryName); ?></span>
                </h1>
                <p class="vcp-hero-subtitle">Document Checklist</p>
                <p class="vcp-hero-lede">
                    Complete list of documents, requirements and guidelines for <?php echo htmlspecialchars($titleBase); ?> for Indian citizens applying from India.
                </p>
                <ul class="vcp-breadcrumb-list">
                    <li><a href="/">Home</a></li>
                    <li><i class="fa-solid fa-chevron-right"></i></li>
                    <li><a href="country-list">Countries</a></li>
                    <li><i class="fa-solid fa-chevron-right"></i></li>
                    <li><a href="country-<?php echo htmlspecialchars($page['country_slug']); ?>"><?php echo htmlspecialchars($countryName); ?></a></li>
                    <li><i class="fa-solid fa-chevron-right"></i></li>
                    <li><?php echo htmlspecialchars($categoryName); ?></li>
                    <li><i class="fa-solid fa-chevron-right"></i></li>
                    <li>Checklist</li>
                </ul>
            </div>
        </section>

        <nav class="svc-sibling-nav" aria-label="Visa categories for <?php echo htmlspecialchars($countryName); ?>">
            <div class="svc-sibling-inner">
                <?php foreach ($siblingCategories as $sib): ?>
                    <?php if ($sib['page_slug']): ?>
                    <a href="<?php echo htmlspecialchars(visa_category_page_url($page['country_slug'], $sib['slug'])); ?>" class="<?php echo $sib['slug'] === $page['category_slug'] ? 'current' : ''; ?>"><?php echo htmlspecialchars($countryName . ' ' . $sib['name']); ?></a>
                    <?php else: ?>
                    <span class="is-soon" style="opacity:.45;padding:0 10px;"><?php echo htmlspecialchars($countryName . ' ' . $sib['name']); ?></span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </nav>

        <!-- Horizontal section-tab navigation -->
        <nav class="vcp-tab-nav" aria-label="Checklist page sections">
            <a href="#documents" class="vcp-tab is-active"><i class="fa-solid fa-clipboard-list"></i> Document Checklist</a>
            <a href="#eligibility" class="vcp-tab"><i class="fa-solid fa-circle-info"></i> Visa Requirements</a>
            <a href="#process" class="vcp-tab"><i class="fa-solid fa-layer-group"></i> Application Process</a>
            <a href="#key-info" class="vcp-tab"><i class="fa-solid fa-clock"></i> Processing Time</a>
            <a href="#fees" class="vcp-tab"><i class="fa-solid fa-coins"></i> Visa Fees</a>
            <a href="#visa-faq" class="vcp-tab"><i class="fa-solid fa-circle-question"></i> FAQs</a>
        </nav>

        <!-- Main two-column layout: checklist + eligibility + process + fees + faqs (left), application details + key info (right) -->
        <section class="section-padding fix">
            <div class="container">
                <div class="vcp-layout">
                    <div class="vcp-main">

                        <!-- Documents -->
                        <div id="documents" class="vcp-card">
                            <div class="vcp-card-head">
                                <div>
                                    <h2><?php echo htmlspecialchars($categoryName); ?> &ndash; Required Documents</h2>
                                    <p>Documents to be submitted for a <?php echo htmlspecialchars($titleBase); ?> (Indian passport, applying from India).</p>
                                </div>
                                <?php if ($page['last_reviewed_date']): ?>
                                <span class="vcp-updated-badge"><i class="fa-solid fa-calendar-check"></i> Last Updated: <?php echo htmlspecialchars(date('d M Y', strtotime($page['last_reviewed_date']))); ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if ($documentsByCategory): ?>
                            <?php foreach ($docCategoryOrder as $catLabel): if (empty($documentsByCategory[$catLabel])) continue; ?>
                            <h4 class="vcp-doc-group-title"><?php echo htmlspecialchars($catLabel); ?></h4>
                            <?php foreach ($documentsByCategory[$catLabel] as $doc): $reqLevel = $doc['requirement_level'] ?: 'mandatory'; $copyLabel = visa_copy_requirement_label($doc); ?>
                            <div class="vcp-doc-row">
                                <div class="vcp-doc-icon"><i class="fa-solid <?php echo visa_document_icon($doc['label']); ?>"></i></div>
                                <div class="vcp-doc-text"><?php echo htmlspecialchars($doc['label']); ?></div>
                                <div class="vcp-doc-badges">
                                    <span class="vcp-doc-badge <?php echo visa_requirement_badge_class($reqLevel); ?>"><?php echo htmlspecialchars($requirementLevelLabels[$reqLevel] ?? 'Mandatory'); ?></span>
                                    <?php if ($copyLabel !== null): ?>
                                    <span class="vcp-doc-badge vcp-doc-badge-copies"><?php echo htmlspecialchars($copyLabel); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endforeach; ?>
                            <p class="vcp-doc-footnote"><i class="fa-solid fa-circle-info"></i> The embassy/consulate may ask for additional documents based on your profile or travel purpose.</p>
                            <?php else: ?>
                            <p class="svc-lede">Document checklist for this visa category is being finalised. <a href="contact" data-open-enquiry data-country="<?php echo htmlspecialchars($countryName); ?>" data-visa-type="<?php echo htmlspecialchars($categoryName); ?>">Contact us</a> for the current requirements &mdash; we never substitute another category's checklist here.</p>
                            <?php endif; ?>
                        </div>

                        <!-- Eligibility / Visa Requirements -->
                        <?php if ($page['eligibility_html'] || $page['indian_applicant_html']): ?>
                        <div id="eligibility" class="vcp-card">
                            <div class="vcp-card-head"><div><h2>Who Can Apply for <?php echo htmlspecialchars($titleBase); ?>?</h2></div></div>
                            <?php if ($page['eligibility_html']): ?>
                            <div class="vcp-prose"><?php echo $page['eligibility_html']; ?></div>
                            <?php endif; ?>
                            <?php if ($page['indian_applicant_html']): ?>
                            <h4 class="vcp-doc-group-title">For Indian Citizens</h4>
                            <div class="vcp-prose"><?php echo $page['indian_applicant_html']; ?></div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <!-- Application process -->
                        <div id="process" class="vcp-card">
                            <div class="vcp-card-head"><div><h2>Application Process</h2></div></div>
                            <div class="svc-steps">
                                <?php foreach ($steps as $i => $step): ?>
                                <div class="svc-step-row">
                                    <div class="svc-step-marker"><div class="svc-step-num"><?php echo $i + 1; ?></div><div class="svc-step-line"></div></div>
                                    <div class="svc-step-body"><h3><?php echo htmlspecialchars(html_entity_decode($step['title'])); ?></h3><p><?php echo htmlspecialchars(html_entity_decode($step['description'])); ?></p></div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Fees -->
                        <div id="fees" class="vcp-card">
                            <div class="vcp-card-head"><div><h2><?php echo htmlspecialchars($titleBase); ?> Fees</h2></div></div>
                            <div class="visa-fee-cols">
                                <div class="visa-fee-col">
                                    <h4>Government / Application Fees</h4>
                                    <?php if ($govFees): foreach ($govFees as $f): ?>
                                    <div class="visa-fee-row"><span><?php echo htmlspecialchars($f['label']); ?></span><strong><?php echo htmlspecialchars($f['amount_display']); ?></strong></div>
                                    <?php endforeach; else: ?>
                                    <p class="visa-info-note">Check current official fee before applying.</p>
                                    <?php endif; ?>
                                </div>
                                <div class="visa-fee-col">
                                    <h4>Visa Agency Service Fee</h4>
                                    <?php if ($serviceFees): foreach ($serviceFees as $f): ?>
                                    <div class="visa-fee-row"><span><?php echo htmlspecialchars($f['label']); ?></span><strong><?php echo htmlspecialchars($f['amount_display']); ?></strong></div>
                                    <?php endforeach; else: ?>
                                    <p class="visa-info-note">Contact us for our current service fee for this visa category.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <p class="visa-info-note">Visa fees may change without notice. Applicants should verify the latest fee with the relevant government authority before submission.</p>
                        </div>

                        <!-- FAQs -->
                        <?php if ($faqs): ?>
                        <div id="visa-faq" class="vcp-card">
                            <div class="vcp-card-head"><div><h2>Frequently Asked Questions &ndash; <?php echo htmlspecialchars($titleBase); ?></h2></div></div>
                            <div class="faq-accordion">
                                <?php foreach ($faqs as $i => $faq): ?>
                                <div class="faq-item<?php echo $i === 0 ? ' active' : ''; ?>">
                                    <div class="faq-question"><?php echo htmlspecialchars($faq['question']); ?> <i class="fa-solid fa-plus"></i></div>
                                    <div class="faq-answer"><p><?php echo $faq['answer']; ?></p></div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <aside class="vcp-sidebar">
                        <div class="vcp-side-card">
                            <h3><i class="fa-solid fa-id-card"></i> Your Application Details</h3>
                            <dl class="vcp-detail-list">
                                <div><dt>Destination Country</dt><dd><?php echo htmlspecialchars($page['country_flag'] ?: ''); ?> <?php echo htmlspecialchars($countryName); ?></dd></div>
                                <div><dt>Visa Category</dt><dd><?php echo htmlspecialchars($categoryName); ?></dd></div>
                                <div><dt>Nationality</dt><dd>&#127470;&#127475; Indian</dd></div>
                                <div><dt>Applying From</dt><dd>&#127470;&#127475; India</dd></div>
                                <div><dt>Application Authority</dt><dd><?php echo htmlspecialchars(visa_field_or_fallback($page['authority_name'])); ?></dd></div>
                                <div><dt>Application City</dt><dd><?php echo htmlspecialchars(visa_field_or_fallback($page['application_centre'])); ?></dd></div>
                            </dl>
                            <a href="index#visa-search" class="vcp-change-link"><i class="fa-solid fa-pen"></i> Change Application Details</a>
                        </div>

                        <a href="visa-checklist-pdf?country=<?php echo urlencode($page['country_slug']); ?>&amp;category=<?php echo urlencode($page['category_slug']); ?>" class="vcp-cta-primary"><i class="fa-solid fa-download"></i> Download <?php echo htmlspecialchars($categoryName); ?> Checklist (PDF)</a>
                        <a href="contact" class="vcp-cta-secondary" data-open-enquiry
                           data-country="<?php echo htmlspecialchars($countryName); ?>"
                           data-visa-type="<?php echo htmlspecialchars($categoryName); ?>"
                           data-purpose="<?php echo htmlspecialchars($categoryName); ?> &ndash; <?php echo htmlspecialchars($countryName); ?>"><i class="fa-solid fa-paper-plane"></i> Enquire for <?php echo htmlspecialchars($titleBase); ?></a>

                        <div id="key-info" class="vcp-side-card">
                            <h3><i class="fa-solid fa-circle-info"></i> Key Information</h3>
                            <dl class="vcp-detail-list vcp-detail-list-compact">
                                <div><dt><i class="fa-solid fa-clock"></i> Processing Time</dt><dd><?php echo htmlspecialchars(visa_field_or_fallback($page['processing_time_text'], 'Not available &mdash; confirm with the authority before applying.')); ?></dd></div>
                                <div><dt><i class="fa-solid fa-coins"></i> Official Government Fee</dt><dd><?php echo htmlspecialchars(visa_field_or_fallback($page['government_fee_text'], 'Not available &mdash; confirm with the authority before applying.')); ?></dd></div>
                                <div><dt><i class="fa-solid fa-right-left"></i> Entry Type</dt><dd><?php echo htmlspecialchars(visa_field_or_fallback($page['entry_type'])); ?></dd></div>
                                <div><dt><i class="fa-solid fa-hourglass-half"></i> Validity</dt><dd><?php echo htmlspecialchars(visa_field_or_fallback($page['validity_text'])); ?></dd></div>
                                <div><dt><i class="fa-solid fa-calendar-day"></i> Typical Stay</dt><dd><?php echo htmlspecialchars(visa_field_or_fallback($page['typical_stay'])); ?></dd></div>
                            </dl>
                            <p class="visa-info-note">*Fees shown are official government fees; agency service charges are separate and listed in the Visa Fees section. Information above is general and can vary by applicant profile.</p>
                        </div>
                    </aside>
                </div>
            </div>
        </section>

        <!-- Support footer CTA -->
        <section class="vcp-support-cta">
            <div class="container">
                <div class="vcp-support-inner">
                    <div class="vcp-support-icon"><i class="fa-solid fa-headset"></i></div>
                    <div class="vcp-support-text">
                        <h3>Need Help with Your <?php echo htmlspecialchars($titleBase); ?>?</h3>
                        <p>Our visa experts are here to guide you with document preparation, application and embassy coordination.</p>
                    </div>
                    <div class="vcp-support-actions">
                        <a href="<?php echo htmlspecialchars($site_whatsapp_url); ?>" target="_blank" rel="noopener" class="vcp-cta-whatsapp"><i class="fa-brands fa-whatsapp"></i> Chat on WhatsApp</a>
                        <a href="visa-appointment" class="vcp-cta-book"><i class="fa-solid fa-calendar-check"></i> Book a Consultation</a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Related destinations -->
        <section class="section-padding fix">
            <div class="container">
                <div class="section-title mb-3">
                    <h3 class="split-text-right split-text-in-right">Related Destinations &mdash; <?php echo htmlspecialchars($categoryName); ?></h3>
                </div>
                <?php if ($relatedDestinations): ?>
                <div class="country-explorer-grid country-nav-grid mb-4">
                    <?php foreach ($relatedDestinations as $rd): ?>
                    <a href="<?php echo htmlspecialchars(visa_category_page_url($rd['slug'], $page['category_slug'])); ?>" class="country-chip">
                        <span class="flag"><?php echo htmlspecialchars($rd['flag'] ?: ''); ?></span>
                        <span><?php echo htmlspecialchars($rd['name']); ?> <?php echo htmlspecialchars($categoryName); ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="svc-lede">More <?php echo htmlspecialchars($categoryName); ?> destinations are being added. <a href="country-<?php echo htmlspecialchars($page['country_slug']); ?>">View all <?php echo htmlspecialchars($countryName); ?> visa categories &rarr;</a></p>
                <?php endif; ?>

                <div class="compliance-note mt-4">
                    Visa requirements, fees, processing times and immigration policies may change without notice.
                    Information provided by VisaAgency.in is for general guidance and does not constitute legal or
                    immigration advice. Applicants should verify current requirements with the relevant government
                    or immigration authority before submitting an application. Visa approval is solely at the
                    discretion of the concerned authority.
                </div>

                <?php if ($page['last_reviewed_date'] || $sources): ?>
                <p class="visa-info-note mt-3">
                    <?php if ($page['last_reviewed_date']): ?>Last Reviewed: <?php echo htmlspecialchars(date('j F Y', strtotime($page['last_reviewed_date']))); ?><?php endif; ?>
                    <?php foreach ($sources as $src): ?>
                        &middot; Source: <?php if ($src['source_url']): ?><a href="<?php echo htmlspecialchars($src['source_url']); ?>" target="_blank" rel="noopener nofollow"><?php echo htmlspecialchars($src['source_authority']); ?></a><?php else: echo htmlspecialchars($src['source_authority']); endif; ?>
                    <?php endforeach; ?>
                </p>
                <?php endif; ?>
            </div>
        </section>

<script type="application/ld+json">
<?php
$serviceLd = [
    '@context' => 'https://schema.org',
    '@type' => 'Service',
    'name' => $titleBase . ' Consultancy',
    'serviceType' => $categoryName . ' Consultancy',
    'description' => $page_description,
    'url' => $pageUrl,
    'provider' => ['@id' => 'https://visaagency.in/#organization'],
    'areaServed' => ['@type' => 'Country', 'name' => 'India'],
    'audience' => ['@type' => 'Audience', 'audienceType' => 'Indian passport holders travelling to ' . $countryName],
];
echo json_encode($serviceLd, JSON_UNESCAPED_SLASHES);
?>
</script>
<script type="application/ld+json">
<?php
$webPageLd = [
    '@context' => 'https://schema.org',
    '@type' => 'WebPage',
    'name' => $titleBase,
    'url' => $pageUrl,
    'description' => $page_description,
    'isPartOf' => ['@id' => 'https://visaagency.in/#website'],
    'about' => ['@type' => 'Country', 'name' => $countryName],
];
if ($page['last_reviewed_date']) {
    $webPageLd['dateModified'] = $page['last_reviewed_date'];
}
echo json_encode($webPageLd, JSON_UNESCAPED_SLASHES);
?>
</script>
<script type="application/ld+json">
<?php
$breadcrumbLd = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => 'https://visaagency.in/'],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Countries', 'item' => 'https://visaagency.in/country-list'],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $countryName, 'item' => 'https://visaagency.in/country-' . $page['country_slug']],
        ['@type' => 'ListItem', 'position' => 4, 'name' => $titleBase, 'item' => $pageUrl],
    ],
];
echo json_encode($breadcrumbLd, JSON_UNESCAPED_SLASHES);
?>
</script>
<?php if ($faqs): ?>
<script type="application/ld+json">
<?php
$faqLd = [
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => array_map(function ($f) {
        return [
            '@type' => 'Question',
            'name' => $f['question'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($f['answer'])],
        ];
    }, $faqs),
];
echo json_encode($faqLd, JSON_UNESCAPED_SLASHES);
?>
</script>
<?php endif; ?>

<?php include __DIR__ . '/../footer.php'; ?>
