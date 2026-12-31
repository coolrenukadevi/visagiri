<?php
require_once __DIR__ . '/countries-data.php';
require_once __DIR__ . '/exchange-rates.php';

/**
 * Live, verified indicative exchange rates for the Forex mega menu's
 * "Live Exchange Rates" table -- reads the same cache-backed feed as the
 * header currency ticker (includes/exchange-rates.php, Frankfurter/ECB
 * reference rates). Never calls the live API from here (this partial
 * renders on every single page load): only the local cache file, which
 * exchange-rate.php's background poll keeps warm. A pair with no cached
 * rate yet is simply omitted rather than shown with a made-up number.
 */
$navForexRates = [];
foreach (EXCHANGE_RATE_PAIRS as $navPairKey => $navPairDef) {
    $navRate = exchange_rate_get_cached_only($navPairKey);
    if ($navRate) {
        $navForexRates[$navPairKey] = $navRate;
    }
}
$navForexFlags = ['USD_INR' => '&#127482;&#127480;', 'EUR_INR' => '&#127466;&#127482;', 'GBP_INR' => '&#127468;&#127463;', 'AED_INR' => '&#127462;&#127466;', 'SGD_INR' => '&#127480;&#127468;'];
$navForexUpdatedAt = null;
foreach ($navForexRates as $navRateRow) {
    if ($navForexUpdatedAt === null || strtotime($navRateRow['updated_at']) > strtotime($navForexUpdatedAt)) {
        $navForexUpdatedAt = $navRateRow['updated_at'];
    }
}
?>
<nav id="mobile-menu">
    <ul>
        <li class="has-dropdown">
            <a href="visa-services">Visa Services</a>
            <ul class="submenu has-homemenu mega-panel mega-panel-visa-services">
                <li>
                    <div class="mega-panel-inner-visa mega-cols-5">
                        <div class="mega-col-intro">
                            <img src="assets/img/mega/visaservices.jpg" alt="" loading="lazy">
                            <h4>Visa Services</h4>
                            <p>Comprehensive visa assistance for travel, business, work, family and more.</p>
                        </div>
                        <div class="mega-col-icons mega-col-visa-types">
                            <h5><i class="fa-solid fa-layer-group"></i> Explore Visa Types</h5>
                            <div class="mega-icon-links-vert">
                                <a href="visa-tourist" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-camera-retro"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Tourist Visa</strong></span>
                                </a>
                                <a href="visa-business" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-briefcase"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Business Visa</strong></span>
                                </a>
                                <a href="visa-work" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-user-tie"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Work Visa</strong></span>
                                </a>
                                <a href="visa-family" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-people-roof"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Family &amp; Dependent Visa</strong></span>
                                </a>
                                <a href="visa-transit" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-plane"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Transit Visa</strong></span>
                                </a>
                                <a href="visa-medical" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-kit-medical"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Medical Visa</strong></span>
                                </a>
                                <a href="visa-sports" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-medal"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Sports Visa</strong></span>
                                </a>
                                <a href="visa-crew" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-user-group"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Crew Visa</strong></span>
                                </a>
                                <a href="visa-extension" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-calendar-plus"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Visa Extension</strong></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-icons mega-col-before-apply">
                            <h5><i class="fa-solid fa-clipboard-check"></i> Before You Apply</h5>
                            <div class="mega-icon-links-vert">
                                <a href="visa-requirements" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-magnifying-glass"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Visa Requirements Checker</strong></span>
                                </a>
                                <a href="visa-checklist" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-rectangle-list"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Document Checklist</strong></span>
                                </a>
                                <a href="visa-refusal" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-rotate"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Refusal &amp; Re-application Guidance</strong></span>
                                </a>
                                <a href="visa-appointment" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-calendar-check"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Book an Appointment</strong></span>
                                </a>
                                <a href="track-application" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-location-dot"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Track Your Application</strong></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-destinations">
                            <h5><i class="fa-solid fa-earth-americas"></i> Popular Destinations</h5>
                            <div class="mega-destinations-grid">
                                <a href="country-australia" class="mega-dest-chip"><span class="flag">&#127462;&#127482;</span>Australia</a>
                                <a href="country-canada" class="mega-dest-chip"><span class="flag">&#127464;&#127462;</span>Canada</a>
                                <a href="country-france" class="mega-dest-chip"><span class="flag">&#127467;&#127479;</span>France</a>
                                <a href="country-germany" class="mega-dest-chip"><span class="flag">&#127465;&#127466;</span>Germany</a>
                                <a href="country-singapore" class="mega-dest-chip"><span class="flag">&#127480;&#127468;</span>Singapore</a>
                                <a href="country-uae" class="mega-dest-chip"><span class="flag">&#127462;&#127466;</span>UAE</a>
                                <a href="country-uk" class="mega-dest-chip"><span class="flag">&#127468;&#127463;</span>United Kingdom</a>
                                <a href="country-usa" class="mega-dest-chip"><span class="flag">&#127482;&#127480;</span>United States</a>
                                <a href="country-schengen" class="mega-dest-chip"><span class="flag">&#127466;&#127482;</span>Schengen</a>
                            </div>
                            <a href="country-list" class="mega-dest-viewall">View All Countries (203+) <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                        <div class="mega-col-cta-visa">
                            <h4>Get Expert Visa Assistance</h4>
                            <ul class="mega-cta-checklist">
                                <li><i class="fa-solid fa-circle-check"></i> Document Preparation</li>
                                <li><i class="fa-solid fa-circle-check"></i> Application &amp; Submission</li>
                                <li><i class="fa-solid fa-circle-check"></i> Embassy Coordination</li>
                                <li><i class="fa-solid fa-circle-check"></i> End-to-End Support</li>
                            </ul>
                            <a href="contact" class="mega-cta-btn-block"><span class="mega-cta-btn-label"><i class="fa-solid fa-comment-dots"></i> Talk to a Visa Expert</span> <i class="fa-solid fa-arrow-right"></i></a>
                            <a href="<?php echo htmlspecialchars($site_whatsapp_url); ?>" target="_blank" rel="noopener" class="mega-cta-whatsapp"><i class="fa-brands fa-whatsapp"></i> Chat on WhatsApp</a>
                        </div>
                    </div>
                    <div class="mega-stats-strip">
                        <div class="mega-stat"><i class="fa-solid fa-earth-americas"></i> <strong>203+</strong> Destination Countries</div>
                        <div class="mega-stat"><i class="fa-solid fa-layer-group"></i> <strong>9</strong> Visa Categories</div>
                        <div class="mega-stat"><i class="fa-solid fa-shield-halved"></i> Secure &amp; Compliant Process</div>
                        <div class="mega-stat"><i class="fa-solid fa-user-group"></i> Dedicated Visa Case Manager</div>
                    </div>
                </li>
            </ul>
        </li>

        <li class="has-dropdown">
            <a href="country-list">Countries</a>
            <ul class="submenu has-homemenu mega-panel mega-panel-countries">
                <li>
                    <div class="mega-panel-inner-visa mega-panel-inner-countries mega-cols-5">
                        <div class="mega-col-intro">
                            <img src="assets/img/mega/countries.jpg" alt="" loading="lazy">
                            <h4>Countries</h4>
                            <p>Explore visa information, requirements and checklists for 203+ destination countries.</p>
                        </div>
                        <div class="mega-col-find-country">
                            <h5><i class="fa-solid fa-earth-americas"></i> Find Visa by Country</h5>
                            <form action="country-list" method="get" class="mega-country-search-form">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <input type="text" name="q" placeholder="Search country (e.g. Japan, USA)">
                            </form>
                            <div class="mega-quicklinks">
                                <a href="country-list" class="mega-quicklink"><i class="fa-solid fa-globe"></i> All Countries (<?php echo count($VISA_AGENCY_COUNTRIES); ?>+)</a>
                                <a href="country-schengen" class="mega-quicklink"><i class="fa-solid fa-circle-dot"></i> Schengen Countries (29)</a>
                                <a href="country-india" class="mega-quicklink"><i class="fa-solid fa-flag"></i> India Visa Information</a>
                                <a href="country-list" class="mega-quicklink"><i class="fa-solid fa-list"></i> Country Directory (A&ndash;Z)</a>
                            </div>
                        </div>
                        <div class="mega-col-regions">
                            <h5><i class="fa-solid fa-layer-group"></i> Browse by Region</h5>
                            <div class="mega-region-list">
                                <a href="country-list?region=Asia" class="mega-region-row"><span>Asia</span><span class="mega-region-count">34 Countries</span><i class="fa-solid fa-chevron-right"></i></a>
                                <a href="country-list?region=Europe" class="mega-region-row"><span>Europe</span><span class="mega-region-count">45 Countries</span><i class="fa-solid fa-chevron-right"></i></a>
                                <a href="country-list?region=North America" class="mega-region-row"><span>North America</span><span class="mega-region-count">26 Countries</span><i class="fa-solid fa-chevron-right"></i></a>
                                <a href="country-list?region=South America" class="mega-region-row"><span>South America</span><span class="mega-region-count">12 Countries</span><i class="fa-solid fa-chevron-right"></i></a>
                                <a href="country-list?region=Middle East" class="mega-region-row"><span>Middle East</span><span class="mega-region-count">15 Countries</span><i class="fa-solid fa-chevron-right"></i></a>
                                <a href="country-list?region=Africa" class="mega-region-row"><span>Africa</span><span class="mega-region-count">53 Countries</span><i class="fa-solid fa-chevron-right"></i></a>
                                <a href="country-list?region=Oceania" class="mega-region-row"><span>Oceania</span><span class="mega-region-count">18 Countries</span><i class="fa-solid fa-chevron-right"></i></a>
                            </div>
                        </div>
                        <div class="mega-col-destinations">
                            <h5><i class="fa-solid fa-star"></i> Popular Destinations</h5>
                            <div class="mega-destinations-grid">
                                <a href="country-australia" class="mega-dest-chip"><span class="flag">&#127462;&#127482;</span>Australia</a>
                                <a href="country-canada" class="mega-dest-chip"><span class="flag">&#127464;&#127462;</span>Canada</a>
                                <a href="country-usa" class="mega-dest-chip"><span class="flag">&#127482;&#127480;</span>United States</a>
                                <a href="country-uk" class="mega-dest-chip"><span class="flag">&#127468;&#127463;</span>United Kingdom</a>
                                <a href="country-germany" class="mega-dest-chip"><span class="flag">&#127465;&#127466;</span>Germany</a>
                                <a href="country-singapore" class="mega-dest-chip"><span class="flag">&#127480;&#127468;</span>Singapore</a>
                            </div>
                            <a href="country-list" class="mega-dest-viewall">View All Countries (203+) <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                        <div class="mega-col-cta-visa">
                            <h4>Country Visa Assistance</h4>
                            <ul class="mega-cta-checklist">
                                <li><i class="fa-solid fa-circle-check"></i> Visa Requirements &amp; Eligibility</li>
                                <li><i class="fa-solid fa-circle-check"></i> Country-Specific Document Checklist</li>
                                <li><i class="fa-solid fa-circle-check"></i> Embassy / Consulate / VAC Details</li>
                                <li><i class="fa-solid fa-circle-check"></i> Application Guidance &amp; Support</li>
                            </ul>
                            <a href="country-list" class="mega-cta-btn-block"><span class="mega-cta-btn-label"><i class="fa-solid fa-earth-americas"></i> Explore Country Visas</span> <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </div>
                </li>
            </ul>
        </li>

        <li class="has-dropdown">
            <a href="locations">Locations</a>
            <ul class="submenu has-homemenu mega-panel mega-panel-locations">
                <li>
                    <div class="mega-panel-inner-visa mega-cols-4">
                        <div class="mega-col-intro">
                            <img src="assets/img/mega/locations.jpg" alt="" loading="lazy">
                            <h4>Our Locations</h4>
                            <p>Visit our offices for personal consultation, document support and application assistance.</p>
                        </div>
                        <div class="mega-col-icons mega-col-office-network">
                            <h5><i class="fa-solid fa-location-dot"></i> Our Office Network</h5>
                            <div class="mega-icon-links-vert">
                                <a href="visa-consultant/bihar/patna" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-building"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Patna</strong><small>Bihar &mdash; Head Office</small></span>
                                </a>
                                <a href="visa-consultant/jharkhand/ranchi" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-building"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Ranchi</strong><small>Jharkhand</small></span>
                                </a>
                                <a href="visa-consultant/chhattisgarh/raipur" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-building"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Raipur</strong><small>Chhattisgarh</small></span>
                                </a>
                                <a href="visa-consultant/madhya-pradesh/bhopal" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-building"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Bhopal</strong><small>Madhya Pradesh</small></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-icons mega-col-visit-offices">
                            <h5><i class="fa-solid fa-calendar-check"></i> Visit Our Offices</h5>
                            <div class="mega-icon-links-vert mega-icon-links-plain">
                                <span class="mega-icon-link-sm mega-icon-link-static"><span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-check"></i></span><span class="mega-icon-text-sm">In-Person Visa Consultation</span></span>
                                <span class="mega-icon-link-sm mega-icon-link-static"><span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-check"></i></span><span class="mega-icon-text-sm">Document Review &amp; Verification</span></span>
                                <span class="mega-icon-link-sm mega-icon-link-static"><span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-check"></i></span><span class="mega-icon-text-sm">Application Form Support</span></span>
                                <span class="mega-icon-link-sm mega-icon-link-static"><span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-check"></i></span><span class="mega-icon-text-sm">Biometric / VAC Coordination</span></span>
                                <span class="mega-icon-link-sm mega-icon-link-static"><span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-check"></i></span><span class="mega-icon-text-sm">Apostille &amp; Attestation Assistance</span></span>
                                <a href="visa-appointment" class="mega-icon-link-sm"><span class="mega-icon-badge-sm"><i class="fa-solid fa-calendar-plus"></i></span><span class="mega-icon-text-sm"><strong>Book an Appointment</strong></span></a>
                            </div>
                        </div>
                        <div class="mega-col-cta-visa">
                            <h4>Prefer Online Assistance?</h4>
                            <ul class="mega-cta-checklist">
                                <li><i class="fa-solid fa-circle-check"></i> Virtual Consultations Nationwide</li>
                                <li><i class="fa-solid fa-circle-check"></i> Document Support By WhatsApp</li>
                                <li><i class="fa-solid fa-circle-check"></i> Talk To A Consultant Directly</li>
                            </ul>
                            <a href="contact" class="mega-cta-btn-block"><span class="mega-cta-btn-label"><i class="fa-solid fa-video"></i> Book a Virtual Consultation</span> <i class="fa-solid fa-arrow-right"></i></a>
                            <a href="<?php echo htmlspecialchars($site_whatsapp_url); ?>" target="_blank" rel="noopener" class="mega-cta-whatsapp"><i class="fa-brands fa-whatsapp"></i> Chat on WhatsApp</a>
                        </div>
                    </div>
                </li>
            </ul>
        </li>

        <li class="has-dropdown">
            <a href="apostille">Apostille &amp; Attestation</a>
            <ul class="submenu has-homemenu mega-panel mega-panel-apostille">
                <li>
                    <div class="mega-panel-inner-visa mega-cols-5">
                        <div class="mega-col-intro">
                            <img src="assets/img/mega/apostille.jpg" alt="" loading="lazy">
                            <h4>Apostille &amp; Attestation</h4>
                            <p>End-to-end document legalisation for personal, educational and business documents for global use.</p>
                        </div>
                        <div class="mega-col-icons mega-col-apostille-services">
                            <h5><i class="fa-solid fa-stamp"></i> Our Services</h5>
                            <div class="mega-icon-links-vert">
                                <a href="apostille-mea" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-landmark"></i></span>
                                    <span class="mega-icon-text-sm"><strong>MEA Apostille (India)</strong></span>
                                </a>
                                <a href="apostille-embassy-attestation" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-building-flag"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Embassy Attestation</strong></span>
                                </a>
                                <a href="apostille-embassy-attestation" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-building-columns"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Consulate Attestation</strong></span>
                                </a>
                                <a href="apostille-certificate-attestation" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-certificate"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Certificate Attestation</strong></span>
                                </a>
                                <a href="apostille-document-legalisation" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-scale-balanced"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Document Legalisation</strong></span>
                                </a>
                                <a href="apostille-translation-services" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-language"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Translation &amp; Notary Assistance</strong></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-icons mega-col-document-types">
                            <h5><i class="fa-solid fa-layer-group"></i> Document Types</h5>
                            <div class="mega-icon-links-vert">
                                <a href="apostille-document-legalisation" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-id-card"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Personal Documents</strong><small>Birth, marriage, PCC, etc.</small></span>
                                </a>
                                <a href="apostille-document-legalisation" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-graduation-cap"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Educational Documents</strong><small>Degree, diploma, marksheets</small></span>
                                </a>
                                <a href="apostille-document-legalisation" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-briefcase"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Commercial Documents</strong><small>POA, MOA, invoices, etc.</small></span>
                                </a>
                                <a href="apostille-document-legalisation" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-kit-medical"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Medical Documents</strong><small>Medical reports, fitness</small></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-destinations">
                            <h5><i class="fa-solid fa-earth-americas"></i> Most Popular For</h5>
                            <div class="mega-destinations-grid mega-destinations-grid-narrow">
                                <a href="country-uae" class="mega-dest-chip"><span class="flag">&#127462;&#127466;</span>UAE</a>
                                <a href="country-saudi-arabia" class="mega-dest-chip"><span class="flag">&#127480;&#127462;</span>Saudi Arabia</a>
                                <a href="country-qatar" class="mega-dest-chip"><span class="flag">&#127984;&#127462;</span>Qatar</a>
                                <a href="country-kuwait" class="mega-dest-chip"><span class="flag">&#127472;&#127484;</span>Kuwait</a>
                                <a href="country-oman" class="mega-dest-chip"><span class="flag">&#127476;&#127474;</span>Oman</a>
                            </div>
                            <a href="apostille" class="mega-dest-viewall">View All Countries (203+) <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                        <div class="mega-col-cta-visa">
                            <h4>Why Choose Us?</h4>
                            <ul class="mega-cta-checklist">
                                <li><i class="fa-solid fa-circle-check"></i> End-to-End Processing</li>
                                <li><i class="fa-solid fa-circle-check"></i> Document Verification</li>
                                <li><i class="fa-solid fa-circle-check"></i> Government Compliant</li>
                                <li><i class="fa-solid fa-circle-check"></i> Secure &amp; Confidential</li>
                            </ul>
                            <a href="contact" class="mega-cta-btn-block"><span class="mega-cta-btn-label"><i class="fa-solid fa-paper-plane"></i> Get a Quote</span> <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </div>
                </li>
            </ul>
        </li>

        <li class="has-dropdown">
            <a href="forex">Forex</a>
            <ul class="submenu has-homemenu mega-panel mega-panel-forex">
                <li>
                    <div class="mega-panel-inner-visa mega-cols-5">
                        <div class="mega-col-intro">
                            <img src="assets/img/mega/forex.jpg" alt="" loading="lazy">
                            <h4>Forex Services</h4>
                            <p>Buy and sell foreign currency at competitive rates for your travel, study, business or medical needs.</p>
                        </div>
                        <div class="mega-col-icons mega-col-forex-services">
                            <h5><i class="fa-solid fa-coins"></i> Our Forex Services</h5>
                            <div class="mega-icon-links-vert">
                                <a href="forex-foreign-currency" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-money-bill-wave"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Buy Foreign Currency</strong></span>
                                </a>
                                <a href="forex-foreign-currency" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-right-left"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Sell Foreign Currency</strong></span>
                                </a>
                                <a href="forex-card" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-credit-card"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Reload Forex Card</strong></span>
                                </a>
                                <a href="forex-card" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-wallet"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Prepaid Travel Card</strong></span>
                                </a>
                                <a href="forex-travel" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-graduation-cap"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Currency for Students</strong></span>
                                </a>
                                <a href="forex-currency-exchange" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-briefcase"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Business Travel Forex</strong></span>
                                </a>
                                <a href="forex-travel" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-kit-medical"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Medical Travel Forex</strong></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-rates">
                            <h5><i class="fa-solid fa-chart-line"></i> Live Exchange Rates</h5>
                            <table class="mega-rates-table">
                                <thead><tr><th>Currency</th><th>Rate (&#8377;)</th></tr></thead>
                                <tbody id="megaRatesBody">
                                <?php foreach (EXCHANGE_RATE_PAIRS as $navPairKey => $navPairDef): ?>
                                    <tr data-pair="<?php echo htmlspecialchars($navPairKey); ?>">
                                        <td><span class="flag"><?php echo $navForexFlags[$navPairKey] ?? ''; ?></span> <?php echo htmlspecialchars($navPairDef['from']); ?></td>
                                        <td data-rate-cell><?php echo isset($navForexRates[$navPairKey]) ? number_format((float) $navForexRates[$navPairKey]['rate'], 2) : '&hellip;'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                            <div class="mega-rates-updated"><i class="fa-solid fa-rotate"></i> <span data-rates-updated><?php echo $navForexUpdatedAt ? 'Updated: ' . htmlspecialchars(date('d M Y, g:i A', strtotime($navForexUpdatedAt))) . ' IST' : 'Refreshing live rates&hellip;'; ?></span></div>
                            <a href="forex" class="mega-dest-viewall">View All Currencies <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                        <div class="mega-col-icons mega-col-forex-why">
                            <h5><i class="fa-solid fa-shield-halved"></i> Why Choose Our Forex</h5>
                            <div class="mega-icon-links-vert mega-icon-links-plain">
                                <span class="mega-icon-link-sm mega-icon-link-static"><span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-check"></i></span><span class="mega-icon-text-sm">RBI &amp; FEMA Compliant</span></span>
                                <span class="mega-icon-link-sm mega-icon-link-static"><span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-check"></i></span><span class="mega-icon-text-sm">Competitive Exchange Rates</span></span>
                                <span class="mega-icon-link-sm mega-icon-link-static"><span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-check"></i></span><span class="mega-icon-text-sm">Wide Range of Currencies</span></span>
                                <span class="mega-icon-link-sm mega-icon-link-static"><span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-check"></i></span><span class="mega-icon-text-sm">Secure &amp; Transparent Process</span></span>
                                <span class="mega-icon-link-sm mega-icon-link-static"><span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-check"></i></span><span class="mega-icon-text-sm">Support for Travel, Study &amp; Business</span></span>
                            </div>
                        </div>
                        <div class="mega-col-cta-visa mega-col-forex-calc">
                            <h4>Forex Calculator</h4>
                            <?php if ($navForexRates): ?>
                            <div class="mega-forex-calc" data-mega-forex-calc>
                                <label>From Currency
                                    <select data-fc-currency>
                                        <?php foreach ($navForexRates as $navPairKey => $navRateRow): ?>
                                        <option value="<?php echo htmlspecialchars($navPairKey); ?>"><?php echo htmlspecialchars(explode('_', $navPairKey)[0]); ?> &rarr; INR</option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <label>Amount
                                    <input type="number" min="0" step="1" value="1000" data-fc-amount>
                                </label>
                                <div class="mega-forex-calc-result">
                                    <span>You Get (Approx.)</span>
                                    <strong>&#8377; <span data-fc-result>&hellip;</span></strong>
                                </div>
                            </div>
                            <?php else: ?>
                            <p class="mega-forex-calc-empty">Live rates are refreshing. Use the full calculator on our Forex page.</p>
                            <?php endif; ?>
                            <a href="forex" class="mega-cta-btn-block"><span class="mega-cta-btn-label"><i class="fa-solid fa-right-left"></i> Get Forex Assistance</span> <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </div>
                    <script>
                    window.MEGA_FOREX_RATES = <?php echo json_encode($navForexRates, JSON_UNESCAPED_SLASHES); ?>;
                    window.MEGA_FOREX_PAIRS = <?php echo json_encode(array_keys(EXCHANGE_RATE_PAIRS), JSON_UNESCAPED_SLASHES); ?>;
                    </script>
                    <div class="mega-bottom">
                        <div class="mega-bottom-text"><strong>Already have a request?</strong>Track its status, or log in to see all your requests.</div>
                        <div class="mega-bottom-actions">
                            <a href="forex-my-requests" class="mega-cta-btn mega-cta-btn-ghost">My Requests</a>
                            <a href="forex-track" class="mega-cta-btn">Track Forex Request <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </div>
                </li>
            </ul>
        </li>

        <li class="has-dropdown">
            <a href="travel-services">Travel Services</a>
            <ul class="submenu has-homemenu mega-panel mega-panel-forex mega-align-right">
                <li>
                    <div class="mega-panel-inner-visa mega-cols-5">
                        <div class="mega-col-intro">
                            <img src="assets/img/mega/travel.jpg" alt="" loading="lazy">
                            <h4>Travel Services</h4>
                            <p>Complete travel solutions for your personal and business journeys worldwide.</p>
                        </div>
                        <div class="mega-col-icons mega-col-travel-services">
                            <h5><i class="fa-solid fa-suitcase-rolling"></i> Our Travel Services</h5>
                            <div class="mega-icon-links-vert">
                                <a href="flight-hotel" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-plane-departure"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Flight Booking</strong></span>
                                </a>
                                <a href="flight-hotel" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-hotel"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Hotel Booking</strong></span>
                                </a>
                                <a href="travel-services" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-umbrella-beach"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Tour Packages</strong><small>Domestic &amp; International</small></span>
                                </a>
                                <a href="airport-assist" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-car"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Cab &amp; Airport Transfers</strong></span>
                                </a>
                                <a href="travel-insurance" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-umbrella"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Travel Insurance</strong></span>
                                </a>
                                <a href="travel-services" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-ship"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Cruise Holidays</strong></span>
                                </a>
                                <a href="corporate-travel" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-people-group"></i></span>
                                    <span class="mega-icon-text-sm"><strong>MICE &amp; Group Travel</strong><small>Meetings, incentives, conferences, events</small></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-tour-packages">
                            <h5><i class="fa-solid fa-map-location-dot"></i> Explore Tour Packages</h5>
                            <div class="mega-tour-cards">
                                <a href="travel-services" class="mega-tour-card"><span>Domestic Tours</span><small>3,000+ Packages</small></a>
                                <a href="travel-services" class="mega-tour-card"><span>International Tours</span><small>450+ Packages</small></a>
                            </div>
                            <div class="mega-tour-chip-grid">
                                <a href="travel-services">Holidays</a>
                                <a href="travel-services">Pilgrimage</a>
                                <a href="travel-services">Beach</a>
                                <a href="travel-services">Adventure</a>
                                <a href="travel-services">Family</a>
                                <a href="travel-services">Custom Tours</a>
                            </div>
                            <a href="travel-services" class="mega-dest-viewall">View All Tour Packages <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                        <div class="mega-col-icons mega-col-business-travel">
                            <h5><i class="fa-solid fa-building"></i> Business Travel Solutions</h5>
                            <div class="mega-icon-links-vert mega-icon-links-plain">
                                <span class="mega-icon-link-sm mega-icon-link-static"><span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-check"></i></span><span class="mega-icon-text-sm">Corporate Flight &amp; Hotel Booking</span></span>
                                <span class="mega-icon-link-sm mega-icon-link-static"><span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-check"></i></span><span class="mega-icon-text-sm">Travel Policy &amp; Cost Optimisation</span></span>
                                <span class="mega-icon-link-sm mega-icon-link-static"><span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-check"></i></span><span class="mega-icon-text-sm">Group &amp; Incentive Travel</span></span>
                                <span class="mega-icon-link-sm mega-icon-link-static"><span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-check"></i></span><span class="mega-icon-text-sm">Conference &amp; Event Travel (MICE)</span></span>
                                <span class="mega-icon-link-sm mega-icon-link-static"><span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-check"></i></span><span class="mega-icon-text-sm">End-to-End Travel Management</span></span>
                            </div>
                            <a href="corporate-travel" class="mega-dest-viewall mega-dest-viewall-sub"><i class="fa-solid fa-briefcase"></i> Corporate Travel Desk</a>
                        </div>
                        <div class="mega-col-cta-visa">
                            <h4>Plan Your Trip</h4>
                            <div class="mega-cta-link-list">
                                <a href="flight-hotel"><i class="fa-solid fa-plane"></i> Book a Flight</a>
                                <a href="flight-hotel"><i class="fa-solid fa-bed"></i> Book a Hotel</a>
                                <a href="travel-services"><i class="fa-solid fa-umbrella-beach"></i> Enquire Tour Package</a>
                                <a href="travel-insurance"><i class="fa-solid fa-shield-halved"></i> Get Travel Insurance</a>
                            </div>
                            <a href="contact" class="mega-cta-btn-block"><span class="mega-cta-btn-label"><i class="fa-solid fa-paper-plane"></i> Send Travel Enquiry</span> <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </div>
                </li>
            </ul>
        </li>

        <li class="has-dropdown">
            <a href="resources">Resources</a>
            <ul class="submenu has-homemenu mega-panel mega-panel-resources mega-align-right">
                <li>
                    <div class="mega-panel-inner-resources mega-panel-inner-resources-5">
                        <div class="mega-col-intro">
                            <img src="assets/img/mega/resources.jpg" alt="" loading="lazy">
                            <h4>Resources</h4>
                            <p>Useful information, guides, updates and tools to plan your visa and travel with confidence.</p>
                        </div>
                        <div class="mega-col-icons">
                            <h5><i class="fa-solid fa-book-open"></i> Visa Information</h5>
                            <div class="mega-icon-links-vert">
                                <a href="visa-requirements" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-clipboard-check"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Visa Requirements</strong></span>
                                </a>
                                <a href="visa-checklist" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-rectangle-list"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Document Checklist</strong></span>
                                </a>
                                <a href="visa-application-process" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-file-signature"></i></span>
                                    <span class="mega-icon-text-sm"><strong>How to Apply</strong></span>
                                </a>
                                <a href="visa-processing-time-checker" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-clock"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Processing Time</strong></span>
                                </a>
                                <a href="visa-fee-calculator" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-calculator"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Visa Fees</strong></span>
                                </a>
                                <a href="visa-refusal" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-rotate"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Refusal &amp; Re-application</strong></span>
                                </a>
                                <a href="visa-faqs" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-question"></i></span>
                                    <span class="mega-icon-text-sm"><strong>FAQ &ndash; Visa &amp; Travel</strong></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-icons">
                            <h5><i class="fa-solid fa-toolbox"></i> Guides &amp; Tools</h5>
                            <div class="mega-icon-links-vert">
                                <a href="visa-guides" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-location-dot"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Visa Guide by Country</strong></span>
                                </a>
                                <a href="travel-services" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-calendar-days"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Travel Planning Guide</strong></span>
                                </a>
                                <a href="visa-requirements-guide" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-camera"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Visa Photo Guidelines</strong></span>
                                </a>
                                <a href="downloads" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-file-lines"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Cover Letter Samples</strong></span>
                                </a>
                                <a href="travel-insurance" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-shield-halved"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Travel Insurance Guide</strong></span>
                                </a>
                                <a href="forex" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-coins"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Forex &amp; Travel Money Guide</strong></span>
                                </a>
                                <a href="downloads" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-download"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Useful Travel Tools</strong></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-updates">
                            <h5><i class="fa-solid fa-bullhorn"></i> Updates &amp; Insights</h5>
                            <div class="mega-update-cards">
                                <a href="visa-updates" class="mega-update-card">
                                    <img src="assets/img/mega/visa-updates.jpg" alt="" loading="lazy">
                                    <span><strong>Visa Updates</strong><small>Latest visa, fee &amp; policy changes</small></span>
                                </a>
                                <a href="embassy-news" class="mega-update-card">
                                    <img src="assets/img/mega/travel-alerts.jpg" alt="" loading="lazy">
                                    <span><strong>Travel Alerts</strong><small>Important travel advisories &amp; entry updates</small></span>
                                </a>
                                <a href="news" class="mega-update-card">
                                    <img src="assets/img/mega/travel-blog.jpg" alt="" loading="lazy">
                                    <span><strong>Travel Blog</strong><small>Destinations, tips &amp; expert insights</small></span>
                                </a>
                            </div>
                            <a href="resources" class="mega-dest-viewall">View All Resources <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                        <div class="mega-col-cta-visa">
                            <h4>Quick Links</h4>
                            <div class="mega-cta-link-list">
                                <a href="visa-fee-calculator"><i class="fa-solid fa-circle-check"></i> Visa Fee Updates</a>
                                <a href="index#visa-search"><i class="fa-solid fa-circle-check"></i> Embassy / Consulate Details</a>
                                <a href="index#visa-search"><i class="fa-solid fa-circle-check"></i> VAC (Visa Application Centre)</a>
                                <a href="entry-requirements"><i class="fa-solid fa-circle-check"></i> Immigration &amp; Travel Rules</a>
                                <a href="forex"><i class="fa-solid fa-circle-check"></i> RBI / FEMA Travel Guidelines</a>
                                <a href="downloads"><i class="fa-solid fa-circle-check"></i> Useful Forms &amp; Templates</a>
                            </div>
                            <a href="downloads" class="mega-cta-btn-block"><span class="mega-cta-btn-label"><i class="fa-solid fa-download"></i> Download Resources</span> <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </div>
                </li>
            </ul>
        </li>

        <li class="has-dropdown">
            <a href="about">Company</a>
            <ul class="submenu has-homemenu mega-panel mega-panel-company mega-align-right">
                <li>
                    <div class="mega-panel-inner-visa mega-cols-5">
                        <div class="mega-col-intro">
                            <img src="assets/img/mega/company.jpg" alt="" loading="lazy">
                            <h4>About VISA AGENCY</h4>
                            <p>A trusted travel and visa solutions partner for individuals, corporates and institutions worldwide.</p>
                        </div>
                        <div class="mega-col-icons mega-col-company-about">
                            <h5><i class="fa-solid fa-building"></i> About Us</h5>
                            <div class="mega-icon-links-vert">
                                <a href="about" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-info"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Company Overview</strong></span>
                                </a>
                                <a href="our-journey" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-flag"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Our Journey</strong></span>
                                </a>
                                <a href="vision-mission" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-compass"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Vision &amp; Mission</strong></span>
                                </a>
                                <a href="leadership" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-user-group"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Leadership Team</strong></span>
                                </a>
                                <a href="why-choose-us" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-trophy"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Awards &amp; Recognition</strong></span>
                                </a>
                                <a href="about" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-clipboard-list-check"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Registrations &amp; Compliance</strong></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-icons mega-col-company-work">
                            <h5><i class="fa-solid fa-handshake"></i> Work With Us</h5>
                            <div class="mega-icon-links-vert">
                                <a href="careers" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-briefcase"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Careers</strong></span>
                                </a>
                                <a href="careers" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-graduation-cap"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Internships</strong></span>
                                </a>
                                <a href="b2b-partners" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-people-group"></i></span>
                                    <span class="mega-icon-text-sm"><strong>B2B Partner Program</strong></span>
                                </a>
                                <a href="partners" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-store"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Become a Vendor</strong></span>
                                </a>
                                <a href="partners" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-diagram-project"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Channel Partner / Franchise</strong></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-icons mega-col-company-policies">
                            <h5><i class="fa-solid fa-scale-balanced"></i> Policies &amp; Legal</h5>
                            <div class="mega-icon-links-vert">
                                <a href="privacy-policy" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-user-shield"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Privacy Policy</strong></span>
                                </a>
                                <a href="terms-and-conditions" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-file-contract"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Terms &amp; Conditions</strong></span>
                                </a>
                                <a href="refund-policy" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-rotate-left"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Cancellation &amp; Refund</strong></span>
                                </a>
                                <a href="disclaimer" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-shield-halved"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Disclaimer</strong></span>
                                </a>
                                <a href="sitemap" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-sitemap"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Sitemap</strong></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-cta-visa">
                            <h4>Our Commitment</h4>
                            <ul class="mega-cta-checklist">
                                <li><i class="fa-solid fa-circle-check"></i> Reliable &amp; Transparent Services</li>
                                <li><i class="fa-solid fa-circle-check"></i> Customer-First Approach</li>
                                <li><i class="fa-solid fa-circle-check"></i> Global Travel &amp; Visa Support</li>
                                <li><i class="fa-solid fa-circle-check"></i> Regulatory &amp; Security Compliant</li>
                            </ul>
                            <a href="contact" class="mega-cta-btn-block"><span class="mega-cta-btn-label"><i class="fa-solid fa-user-group"></i> Contact Our Team</span> <i class="fa-solid fa-arrow-right"></i></a>
                            <a href="track-application" class="mega-cta-whatsapp"><i class="fa-solid fa-location-dot"></i> Track Application</a>
                        </div>
                    </div>
                </li>
            </ul>
        </li>
    </ul>
</nav>
