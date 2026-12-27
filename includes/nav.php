<?php
require_once __DIR__ . '/countries-data.php';
require_once __DIR__ . '/location-db.php';
$navLocationStates = location_db()->query(
    "SELECT * FROM states WHERE status = 'published' ORDER BY sort_order, name"
)->fetchAll(PDO::FETCH_ASSOC);
$navLocationStatesCount = count($navLocationStates);
$navLocationFeaturedSlugs = ['delhi', 'maharashtra', 'karnataka', 'tamil-nadu', 'uttar-pradesh', 'west-bengal'];
$navLocationFeaturedStates = array_filter($navLocationStates, fn($s) => in_array($s['slug'], $navLocationFeaturedSlugs, true));
$navLocationFeaturedCities = [];
foreach ($navLocationFeaturedStates as $s) {
    foreach (location_cities_for_state(location_db(), (int) $s['id']) as $c) {
        $navLocationFeaturedCities[] = ['state' => $s['slug'], 'city' => $c['slug'], 'name' => $c['name']];
    }
}
?>
<nav id="mobile-menu">
    <ul>
        <li class="has-dropdown">
            <a href="visa-services">Visa Services</a>
            <ul class="submenu has-homemenu mega-panel mega-panel-visa-services">
                <li>
                    <div class="mega-panel-inner-visa">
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
                            <a href="contact" class="mega-cta-btn mega-cta-btn-block"><span class="mega-cta-btn-label"><i class="fa-solid fa-comment-dots"></i> Talk to a Visa Expert</span> <i class="fa-solid fa-arrow-right"></i></a>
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
                    <div class="mega-panel-inner-visa mega-panel-inner-countries">
                        <div class="mega-col-find-country">
                            <h5><i class="fa-solid fa-earth-americas"></i> Find Visa by Country</h5>
                            <form action="country-list" method="get" class="mega-country-search-form">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <input type="text" name="q" placeholder="Search country (e.g. Canada, UAE, Australia)">
                            </form>
                            <div class="mega-quicklinks">
                                <a href="country-list" class="mega-quicklink"><i class="fa-solid fa-globe"></i> All Countries (<?php echo count($VISA_AGENCY_COUNTRIES); ?>+)</a>
                                <a href="country-schengen" class="mega-quicklink"><i class="fa-solid fa-circle-dot"></i> Schengen Countries (29)</a>
                                <a href="visa-consultant" class="mega-quicklink"><i class="fa-solid fa-location-dot"></i> Locations We Serve</a>
                                <a href="visa-requirements" class="mega-quicklink"><i class="fa-solid fa-clipboard-check"></i> Visa Requirements Checker</a>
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
                                <a href="country-schengen" class="mega-dest-chip"><span class="flag">&#127466;&#127482;</span>Schengen</a>
                                <a href="country-uae" class="mega-dest-chip"><span class="flag">&#127462;&#127466;</span>UAE</a>
                                <a href="country-singapore" class="mega-dest-chip"><span class="flag">&#127480;&#127468;</span>Singapore</a>
                                <a href="country-germany" class="mega-dest-chip"><span class="flag">&#127465;&#127466;</span>Germany</a>
                                <a href="country-france" class="mega-dest-chip"><span class="flag">&#127467;&#127479;</span>France</a>
                            </div>
                            <a href="country-list" class="mega-dest-viewall">View All Countries (A&ndash;Z) <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                        <div class="mega-col-cta-visa">
                            <h4>Visa For <?php echo count($VISA_AGENCY_COUNTRIES); ?>+ Countries</h4>
                            <ul class="mega-cta-checklist">
                                <li><i class="fa-solid fa-circle-check"></i> Country-Specific Requirements</li>
                                <li><i class="fa-solid fa-circle-check"></i> Updated Visa Guidelines</li>
                                <li><i class="fa-solid fa-circle-check"></i> Document Checklists</li>
                                <li><i class="fa-solid fa-circle-check"></i> Application Support</li>
                            </ul>
                            <a href="country-list" class="mega-cta-btn-block"><span class="mega-cta-btn-label"><i class="fa-solid fa-earth-americas"></i> Explore Visas</span> <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </div>
                </li>
            </ul>
        </li>

        <li class="has-dropdown">
            <a href="visa-consultant">Locations</a>
            <ul class="submenu has-homemenu mega-panel mega-panel-locations">
                <li>
                    <div class="mega-panel-inner-visa">
                        <div class="mega-col-icons mega-col-states">
                            <h5><i class="fa-solid fa-map-location-dot"></i> Visa Consultancy By State</h5>
                            <div class="mega-icon-links-vert">
                                <?php foreach (array_slice($navLocationFeaturedStates, 0, 6) as $s): ?>
                                <a href="<?php echo htmlspecialchars(location_state_url($s['slug'])); ?>" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-location-dot"></i></span>
                                    <span class="mega-icon-text-sm"><strong><?php echo htmlspecialchars($s['name']); ?></strong></span>
                                </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="mega-col-destinations">
                            <h5><i class="fa-solid fa-city"></i> Popular Cities</h5>
                            <div class="mega-destinations-grid">
                                <?php foreach (array_slice($navLocationFeaturedCities, 0, 9) as $c): ?>
                                <a href="<?php echo htmlspecialchars(location_city_url($c['state'], $c['city'])); ?>" class="mega-dest-chip"><?php echo htmlspecialchars($c['name']); ?></a>
                                <?php endforeach; ?>
                            </div>
                            <a href="visa-consultant" class="mega-dest-viewall">Full State Directory <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                        <div class="mega-col-icons mega-col-explore-more">
                            <h5><i class="fa-solid fa-compass"></i> Explore More</h5>
                            <div class="mega-icon-links-vert">
                                <a href="country-list" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-earth-americas"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Visa Countries</strong></span>
                                </a>
                                <a href="visa-services" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-layer-group"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Visa Services</strong></span>
                                </a>
                                <a href="locations" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-list"></i></span>
                                    <span class="mega-icon-text-sm"><strong>All Locations</strong></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-cta-visa">
                            <h4>Visa Consultancy Across India</h4>
                            <ul class="mega-cta-checklist">
                                <li><i class="fa-solid fa-circle-check"></i> <?php echo $navLocationStatesCount; ?> States &amp; UTs Covered</li>
                                <li><i class="fa-solid fa-circle-check"></i> City-Specific Assistance</li>
                                <li><i class="fa-solid fa-circle-check"></i> Country-Specific Requirements</li>
                                <li><i class="fa-solid fa-circle-check"></i> Document Checklists</li>
                            </ul>
                            <a href="locations" class="mega-cta-btn-block"><span class="mega-cta-btn-label"><i class="fa-solid fa-map-location-dot"></i> View All Locations</span> <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </div>
                </li>
            </ul>
        </li>

        <li class="has-dropdown">
            <a href="apostille">Apostille &amp; Attestation</a>
            <ul class="submenu has-homemenu mega-panel mega-panel-apostille">
                <li>
                    <div class="mega-panel-inner-visa">
                        <div class="mega-col-icons mega-col-apostille-services">
                            <h5><i class="fa-solid fa-stamp"></i> Apostille Services</h5>
                            <div class="mega-icon-links-vert">
                                <a href="apostille" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-info"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Apostille Overview</strong></span>
                                </a>
                                <a href="apostille-mea" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-landmark"></i></span>
                                    <span class="mega-icon-text-sm"><strong>MEA Apostille (India)</strong></span>
                                </a>
                                <a href="apostille-document-legalisation" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-scale-balanced"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Document Legalisation</strong></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-icons mega-col-attestation-services">
                            <h5><i class="fa-solid fa-building-columns"></i> Attestation Services</h5>
                            <div class="mega-icon-links-vert">
                                <a href="apostille-certificate-attestation" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-certificate"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Certificate Attestation</strong></span>
                                </a>
                                <a href="apostille-embassy-attestation" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-building-flag"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Embassy Attestation</strong></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-icons mega-col-other-services">
                            <h5><i class="fa-solid fa-layer-group"></i> Document Services</h5>
                            <div class="mega-icon-links-vert">
                                <a href="apostille-translation-services" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-language"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Translation &amp; Notary Assistance</strong></span>
                                </a>
                                <a href="contact" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-calendar-check"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Book a Consultation</strong></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-cta-visa">
                            <h4>Apostille &amp; Attestation Services</h4>
                            <ul class="mega-cta-checklist">
                                <li><i class="fa-solid fa-circle-check"></i> MEA Apostille &amp; Embassy Attestation</li>
                                <li><i class="fa-solid fa-circle-check"></i> 125+ Hague, 60+ Non-Hague Countries</li>
                                <li><i class="fa-solid fa-circle-check"></i> Typical Turnaround: 5&ndash;10 Days*</li>
                                <li><i class="fa-solid fa-circle-check"></i> Dedicated Case Support</li>
                            </ul>
                            <a href="contact" class="mega-cta-btn-block"><span class="mega-cta-btn-label"><i class="fa-solid fa-file-circle-check"></i> Get a Quote Now</span> <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </div>
                    <div class="mega-stats-strip">
                        <div class="mega-stat"><i class="fa-solid fa-shield-halved"></i> Trusted &amp; Secure Process</div>
                        <div class="mega-stat"><i class="fa-solid fa-clock"></i> Timely Processing</div>
                        <div class="mega-stat"><i class="fa-solid fa-user-group"></i> Dedicated Case Manager</div>
                        <div class="mega-stat"><i class="fa-solid fa-earth-americas"></i> Global Document Support</div>
                    </div>
                </li>
            </ul>
        </li>

        <li class="has-dropdown">
            <a href="forex">Forex</a>
            <ul class="submenu has-homemenu mega-panel mega-panel-forex">
                <li>
                    <div class="mega-panel-inner-icons">
                        <a href="forex-foreign-currency" class="mega-icon-link">
                            <span class="mega-icon-badge"><i class="fa-solid fa-money-bill-wave"></i></span>
                            <span class="mega-icon-text"><strong>Foreign Currency</strong><small>Buy currency notes for your trip</small></span>
                        </a>
                        <a href="forex-card" class="mega-icon-link">
                            <span class="mega-icon-badge"><i class="fa-solid fa-credit-card"></i></span>
                            <span class="mega-icon-text"><strong>Forex Card</strong><small>Prepaid travel card, loaded &amp; ready</small></span>
                        </a>
                        <a href="forex-currency-exchange" class="mega-icon-link">
                            <span class="mega-icon-badge"><i class="fa-solid fa-right-left"></i></span>
                            <span class="mega-icon-text"><strong>Currency Exchange</strong><small>Exchange for your specific need</small></span>
                        </a>
                        <a href="forex-travel" class="mega-icon-link">
                            <span class="mega-icon-badge"><i class="fa-solid fa-earth-americas"></i></span>
                            <span class="mega-icon-text"><strong>Travel Forex</strong><small>Not sure what fits? We'll guide you</small></span>
                        </a>
                    </div>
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
                    <div class="mega-panel-inner-icons">
                        <a href="flight-hotel" class="mega-icon-link">
                            <span class="mega-icon-badge"><i class="fa-solid fa-plane-departure"></i></span>
                            <span class="mega-icon-text"><strong>Flight &amp; Hotel Reservation</strong><small>Book flights and stays together</small></span>
                        </a>
                        <a href="travel-insurance" class="mega-icon-link">
                            <span class="mega-icon-badge"><i class="fa-solid fa-umbrella"></i></span>
                            <span class="mega-icon-text"><strong>Travel Insurance</strong><small>Cover your trip, medical &amp; baggage</small></span>
                        </a>
                        <a href="corporate-travel" class="mega-icon-link">
                            <span class="mega-icon-badge"><i class="fa-solid fa-briefcase"></i></span>
                            <span class="mega-icon-text"><strong>Corporate Travel</strong><small>Managed business travel programs</small></span>
                        </a>
                        <a href="invitation-letter" class="mega-icon-link">
                            <span class="mega-icon-badge"><i class="fa-solid fa-envelope-open-text"></i></span>
                            <span class="mega-icon-text"><strong>Invitation Letter Assistance</strong><small>For visa-supporting documentation</small></span>
                        </a>
                        <a href="airport-assist" class="mega-icon-link">
                            <span class="mega-icon-badge"><i class="fa-solid fa-plane-arrival"></i></span>
                            <span class="mega-icon-text"><strong>Airport Meet &amp; Assist</strong><small>On-ground support at arrival/departure</small></span>
                        </a>
                    </div>
                    <div class="mega-bottom">
                        <div class="mega-bottom-text"><strong>Planning a trip?</strong>See all travel services, or talk to a consultant directly.</div>
                        <a href="travel-services" class="mega-cta-btn">Explore Travel Services <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </li>
            </ul>
        </li>

        <li class="has-dropdown">
            <a href="resources">Resources</a>
            <ul class="submenu has-homemenu mega-panel mega-panel-resources mega-align-right">
                <li>
                    <div class="mega-panel-inner-resources">
                        <div class="mega-col-icons">
                            <h5><i class="fa-solid fa-book-open"></i> Guides</h5>
                            <div class="mega-icon-links-vert">
                                <a href="visa-guides" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-passport"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Visa Guides</strong><small>By country or visa type</small></span>
                                </a>
                                <a href="visa-requirements-guide" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-clipboard-check"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Visa Requirements</strong><small>Documents &amp; basics</small></span>
                                </a>
                                <a href="visa-application-process" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-file-signature"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Application Process</strong><small>Step-by-step guide</small></span>
                                </a>
                                <a href="visa-interview-guide" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-comments"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Interview Guide</strong><small>Prep &amp; common Qs</small></span>
                                </a>
                                <a href="visa-refusal" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-file-circle-xmark"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Rejection Guide</strong><small>Reasons &amp; reapplying</small></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-icons">
                            <h5><i class="fa-solid fa-arrows-rotate"></i> Updates</h5>
                            <div class="mega-icon-links-vert">
                                <a href="visa-updates" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-arrows-rotate"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Visa Updates</strong><small>Policy &amp; fee changes</small></span>
                                </a>
                                <a href="embassy-news" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-building-columns"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Embassy News</strong><small>News &amp; closures</small></span>
                                </a>
                                <a href="visa-alerts" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-bell"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Visa Alerts</strong><small>Urgent changes</small></span>
                                </a>
                                <a href="entry-requirements" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-plane-arrival"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Entry Requirements</strong><small>Arrival rules</small></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-icons mega-col-tools">
                            <h5><i class="fa-solid fa-toolbox"></i> Tools</h5>
                            <div class="mega-icon-links-vert">
                                <a href="visa-requirements" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-check"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Eligibility Checker</strong><small>By destination</small></span>
                                </a>
                                <a href="visa-fee-calculator" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-calculator"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Fee Calculator</strong><small>Govt &amp; service fees</small></span>
                                </a>
                                <a href="visa-processing-time-checker" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-clock"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Processing Time</strong><small>Typical timelines</small></span>
                                </a>
                                <a href="visa-checklist" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-clipboard-list"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Document Checklist</strong><small>Personalised list</small></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-icons">
                            <h5><i class="fa-solid fa-circle-question"></i> Help</h5>
                            <div class="mega-icon-links-vert">
                                <a href="visa-faqs" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-question"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Visa FAQs</strong><small>Common questions</small></span>
                                </a>
                                <a href="visa-tips" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-lightbulb"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Visa Tips</strong><small>Practical tips</small></span>
                                </a>
                                <a href="consultant-help" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-headset"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Consultant Help</strong><small>Talk to an expert</small></span>
                                </a>
                                <a href="downloads" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-download"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Download Center</strong><small>Templates &amp; lists</small></span>
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="mega-bottom">
                        <div class="mega-bottom-text"><strong>New to visa applications?</strong>Start with our guides, or talk to a consultant directly.</div>
                        <a href="resources" class="mega-cta-btn">Explore All Resources <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </li>
            </ul>
        </li>

        <li class="has-dropdown">
            <a href="about">Company</a>
            <ul class="submenu has-homemenu mega-panel mega-panel-company">
                <li>
                    <div class="mega-panel-inner-visa">
                        <div class="mega-col-icons mega-col-company-about">
                            <h5><i class="fa-solid fa-building"></i> Company</h5>
                            <div class="mega-icon-links-vert">
                                <a href="about" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-circle-info"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Company Overview</strong></span>
                                </a>
                                <a href="vision-mission" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-compass"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Vision &amp; Mission</strong></span>
                                </a>
                                <a href="why-choose-us" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-star"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Why Choose Us</strong></span>
                                </a>
                                <a href="leadership" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-user-tie"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Leadership</strong></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-icons mega-col-company-process">
                            <h5><i class="fa-solid fa-diagram-project"></i> Our Process</h5>
                            <div class="mega-icon-links-vert">
                                <a href="visa-application-process" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-file-signature"></i></span>
                                    <span class="mega-icon-text-sm"><strong>How It Works</strong></span>
                                </a>
                                <a href="visa-checklist" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-clipboard-list"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Document Handling</strong></span>
                                </a>
                                <a href="visa-processing-time-checker" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-clock"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Processing Time</strong></span>
                                </a>
                                <a href="consultant-help" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-headset"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Customer Support</strong></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-icons mega-col-company-trust">
                            <h5><i class="fa-solid fa-shield-halved"></i> Trust &amp; Information</h5>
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
                                    <span class="mega-icon-text-sm"><strong>Refund &amp; Cancellation</strong></span>
                                </a>
                                <a href="cookie-policy" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-cookie-bite"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Cookie Policy</strong></span>
                                </a>
                            </div>
                        </div>
                        <div class="mega-col-icons mega-col-company-contact">
                            <h5><i class="fa-solid fa-comments"></i> Get In Touch</h5>
                            <div class="mega-icon-links-vert">
                                <a href="contact" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-envelope"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Contact Us</strong></span>
                                </a>
                                <a href="contact" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-calendar-check"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Book a Consultation</strong></span>
                                </a>
                                <a href="contact" class="mega-icon-link-sm" data-open-quick-enquiry>
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-paper-plane"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Send an Enquiry</strong></span>
                                </a>
                                <a href="careers" class="mega-icon-link-sm">
                                    <span class="mega-icon-badge-sm"><i class="fa-solid fa-briefcase"></i></span>
                                    <span class="mega-icon-text-sm"><strong>Careers</strong></span>
                                </a>
                            </div>
                        </div>
                    </div>
                </li>
            </ul>
        </li>
    </ul>
</nav>
