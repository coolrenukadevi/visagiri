document.addEventListener('DOMContentLoaded', function () {

    /* ---- Scroll to a #section named in the URL on initial page load (e.g.
       a /country-{slug}#{category-slug} link from the homepage search
       widget or document checklist). This is deliberately independent of
       main.js's in-page anchor-click handler, which calls a global `lenis`
       that is never actually instantiated anywhere in this codebase (only
       assets/js/lenis.min.js, the library itself, is loaded) -- so that
       handler silently does nothing, on every page, for every #link, and
       fixing it properly would mean wiring up Lenis for the first time
       site-wide, which risks fighting the GSAP ScrollTrigger reveal
       animations elsewhere in main.js that currently assume native
       scrolling. Plain scrollIntoView sidesteps all of that. ---- */
    if (location.hash) {
        var hashTarget = document.getElementById(location.hash.slice(1));
        if (hashTarget) {
            /* 'instant', not 'smooth': an animated scroll started this early
               gets interrupted (and so cancelled, net scroll ~0) by the
               page's own layout shifts as images/fonts finish loading --
               confirmed by testing. This also matches how a native browser
               fragment-jump behaves anyway (always instant, never smooth). */
            hashTarget.scrollIntoView({ behavior: 'instant', block: 'start' });
        }
    }

    /* ---- Top-level nav: mark the current section's tab active ----
       Anchors (#foo) never change location.pathname, so a primary page's
       tab correctly stays active when the visitor jumps between its own
       in-page sections — no extra logic needed for that case. */
    (function () {
        var path = location.pathname.replace(/^\/+|\/+$/g, '').toLowerCase();
        if (!path) { return; } // homepage: no tab should be marked active
        var sectionPrefixes = {
            'visa-services': ['visa-services', 'visa-tourist', 'visa-business', 'visa-work', 'visa-family', 'visa-transit', 'visa-medical', 'visa-sports', 'visa-crew', 'visa-extension'],
            'country-list': ['country-list', 'country-', 'visa-consultant'],
            'apostille': ['apostille'],
            'forex': ['forex'],
            'travel-services': ['travel-services', 'travel-insurance', 'flight-hotel', 'invitation-letter', 'airport-assist', 'corporate-travel'],
            'resources': ['resources', 'visa-guides', 'visa-requirements-guide', 'visa-application-process', 'visa-interview-guide', 'visa-updates', 'embassy-news', 'visa-alerts', 'entry-requirements', 'visa-fee-calculator', 'visa-processing-time-checker', 'visa-faqs', 'visa-tips', 'consultant-help', 'downloads', 'news'],
            'about': ['about', 'careers', 'why-choose-us', 'vision-mission', 'leadership', 'our-journey', 'our-team', 'partners'],
        };
        document.querySelectorAll('#mobile-menu > ul > li.has-dropdown').forEach(function (li) {
            var topLink = li.querySelector(':scope > a');
            if (!topLink) { return; }
            var hrefBase = topLink.getAttribute('href').split('#')[0].replace(/^\/+|\/+$/g, '').toLowerCase();
            var prefixes = sectionPrefixes[hrefBase] || [hrefBase];
            var matches = prefixes.some(function (p) { return path === p || path.indexOf(p) === 0; });
            li.classList.toggle('active', matches);
        });
    })();

    /* ---- Sticky in-page TOC: highlight the section currently in view ---- */
    var pageToc = document.querySelector('.page-toc');
    if (pageToc) {
        var tocLinks = Array.prototype.slice.call(pageToc.querySelectorAll('a[href^="#"]'));
        var sections = tocLinks
            .map(function (a) { return document.getElementById(a.getAttribute('href').slice(1)); })
            .filter(Boolean);
        if (sections.length) {
            var setActive = function (id) {
                tocLinks.forEach(function (a) {
                    a.classList.toggle('is-active', a.getAttribute('href') === '#' + id);
                });
            };
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) { setActive(entry.target.id); }
                });
            }, { rootMargin: '-40% 0px -55% 0px', threshold: 0 });
            sections.forEach(function (s) { observer.observe(s); });
        }
    }

    /* ---- Nav mega-menu country search/filter ---- */
    function wireCountryFilter(root) {
        if (!root) return;
        var search = root.querySelector('.country-nav-search, .country-explorer-search-input');
        var filters = root.querySelectorAll('.country-nav-filters button, .country-explorer-filters button');
        var chips = root.querySelectorAll('.country-chip');

        function applyFilter() {
            var q = (search && search.value ? search.value : '').toLowerCase().trim();
            var activeBtn = root.querySelector('.country-nav-filters button.active, .country-explorer-filters button.active');
            var region = activeBtn ? activeBtn.getAttribute('data-region') : 'all';
            chips.forEach(function (chip) {
                var name = chip.getAttribute('data-name') || '';
                var slug = chip.getAttribute('data-slug') || '';
                var chipRegion = chip.getAttribute('data-region') || '';
                var matchesQuery = !q || name.indexOf(q) !== -1 || slug.indexOf(q) !== -1;
                var matchesRegion = region === 'all' || region === chipRegion;
                chip.classList.toggle('is-hidden', !(matchesQuery && matchesRegion));
            });
        }

        if (search) {
            search.addEventListener('input', applyFilter);
        }
        filters.forEach(function (btn) {
            btn.addEventListener('click', function () {
                filters.forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                applyFilter();
            });
        });
    }

    document.querySelectorAll('.mega-panel-countries, .country-explorer-section').forEach(wireCountryFilter);

    /* ---- Countries directory page: honour ?q= / ?region= from the nav's
       "Find Visa by Country" search box and "Browse by Region" links ---- */
    (function () {
        var params = new URLSearchParams(location.search);
        var q = params.get('q');
        var region = params.get('region');
        if (!q && !region) { return; }
        var directory = document.querySelector('.country-explorer-section');
        if (!directory) { return; }
        if (q) {
            var searchInput = directory.querySelector('.country-nav-search');
            if (searchInput) {
                searchInput.value = q;
                searchInput.dispatchEvent(new Event('input'));
            }
        }
        if (region) {
            var regionBtn = directory.querySelector('.country-nav-filters button[data-region="' + region + '"]');
            if (regionBtn) { regionBtn.click(); }
        }
        directory.scrollIntoView({ behavior: 'smooth', block: 'start' });
    })();

    /* ---- Homepage visa search widget: smart country autocomplete (passport
       nationality, applying-from, destination), visa category, a live
       application-authority preview, and an elegant results panel. ---- */
    var vswForm = document.getElementById('visa-search-form');
    if (vswForm && window.VSW_COUNTRIES) {
        /* "india" is deliberately NOT a stopword here, unlike earlier versions
           of this list: this same search function now also backs the
           Nationality and Applying From fields, where "India" is itself the
           single most common valid answer, not noise to strip out of a
           sentence. */
        var STOPWORDS = ['visa', 'visas', 'tourist', 'tourism', 'business', 'family', 'transit', 'sports', 'medical', 'crew', 'extension', 'requirements', 'requirement', 'apply', 'application', 'for', 'to', 'the', 'of', 'trip', 'from'];
        /* Short country abbreviations are real prefixes of unrelated country
           names too (e.g. "uk" is literally how "Ukraine" starts), so no
           amount of prefix matching alone can tell them apart -- they need
           an explicit canonical resolution, checked before any list-style
           matching runs. */
        var COUNTRY_ALIASES = {
            'usa': 'usa', 'u.s.a': 'usa', 'u.s': 'usa', 'us': 'usa', 'america': 'usa', 'states': 'usa',
            'uk': 'uk', 'u.k': 'uk', 'britain': 'uk', 'great britain': 'uk', 'england': 'uk',
            'uae': 'uae', 'emirates': 'uae',
            'ksa': 'saudi-arabia'
        };

        function searchTerms(query) {
            return query.toLowerCase().split(/\s+/).filter(function (w) {
                return w && STOPWORDS.indexOf(w) === -1;
            });
        }

        /* Prefix-of-word matching (not substring-anywhere): "u" matches
           Uganda/Ukraine/UAE/UK/USA/Uruguay/Uzbekistan because each has a
           name or slug word starting with "u", but not e.g. Australia or
           Vanuatu, which merely contain the letter "u" somewhere. */
        function matchCountry(c, terms) {
            if (!terms.length) { return false; }
            var words = c.name.toLowerCase().replace(/[(),]/g, '').split(/\s+/)
                .concat(c.slug.toLowerCase().split('-'));
            return terms.every(function (t) {
                if (c.iso2 && c.iso2.toLowerCase() === t) { return true; }
                if (c.iso3 && c.iso3.toLowerCase() === t) { return true; }
                return words.some(function (w) { return w.indexOf(t) === 0; });
            });
        }

        function findMatches(query) {
            var aliasSlug = COUNTRY_ALIASES[query.toLowerCase().trim()];
            if (aliasSlug) {
                return window.VSW_COUNTRIES.filter(function (c) { return c.slug === aliasSlug; });
            }
            var terms = searchTerms(query);
            return terms.length ? window.VSW_COUNTRIES.filter(function (c) { return matchCountry(c, terms); }) : [];
        }

        /* ---- Accordion stepper: one step open at a time, each collapsed row
           showing a one-line summary of its current value. ---- */
        var ssSteps = vswForm.querySelectorAll('.hr-ss-step');
        function openStep(name) {
            ssSteps.forEach(function (step) {
                step.classList.toggle('is-open', step.getAttribute('data-step') === name);
            });
        }
        function closeAllSteps() {
            ssSteps.forEach(function (step) { step.classList.remove('is-open'); });
        }
        ssSteps.forEach(function (step) {
            var trigger = step.querySelector('.hr-ss-trigger');
            trigger.addEventListener('click', function () {
                var isOpen = step.classList.contains('is-open');
                closeAllSteps();
                if (!isOpen) { step.classList.add('is-open'); }
            });
        });

        /* One reusable searchable-with-flags country autocomplete, instantiated
           once per field (nationality / applying-from / destination) instead of
           three separate hand-rolled copies. */
        function createCountryAutocomplete(opts) {
            var input = document.getElementById(opts.inputId);
            var slugField = document.getElementById(opts.slugFieldId);
            var resultsBox = document.getElementById(opts.resultsId);
            var errorEl = opts.errorId ? document.getElementById(opts.errorId) : null;
            var summaryEl = opts.summaryId ? document.getElementById(opts.summaryId) : null;
            if (!input || !slugField || !resultsBox) { return null; }

            function select(c) {
                input.value = c.name;
                slugField.value = c.slug;
                resultsBox.hidden = true;
                if (errorEl) { errorEl.textContent = ''; }
                input.closest('.hr-ss-step').classList.remove('has-error');
                if (summaryEl) { summaryEl.textContent = c.name; }
                if (opts.onChange) { opts.onChange(c); }
                if (opts.nextStep) { openStep(opts.nextStep); }
            }

            function render(query) {
                var matches = findMatches(query).slice(0, 8);
                resultsBox.innerHTML = '';
                if (!matches.length) {
                    resultsBox.innerHTML = '<div class="vsw-ac-empty">No country matches &ldquo;' + query + '&rdquo;.</div>';
                } else {
                    matches.forEach(function (c, i) {
                        var btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'vsw-ac-option' + (i === 0 ? ' is-active' : '');
                        btn.innerHTML = '<span>' + (c.flag || '') + '</span><span>' + c.name + '</span>';
                        btn.addEventListener('click', function () { select(c); });
                        resultsBox.appendChild(btn);
                    });
                }
                resultsBox.hidden = false;
            }

            input.addEventListener('input', function () {
                slugField.value = '';
                if (opts.onChange) { opts.onChange(null); }
                if (!input.value.trim()) { resultsBox.hidden = true; return; }
                render(input.value);
            });
            input.addEventListener('focus', function () {
                if (input.value) { render(input.value); }
            });
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && !resultsBox.hidden) {
                    var first = resultsBox.querySelector('.vsw-ac-option');
                    if (first) { e.preventDefault(); first.click(); }
                }
            });
            document.addEventListener('click', function (e) {
                if (!e.target.closest('#' + opts.inputId) && !e.target.closest('#' + opts.resultsId)) {
                    resultsBox.hidden = true;
                }
            });

            return {
                select: select,
                resolveTyped: function () {
                    /* User typed a value but submitted/blurred without clicking a
                       suggestion -- resolve against the same matching the dropdown
                       would have shown, instead of blocking on a technicality. */
                    if (slugField.value || !input.value.trim()) { return; }
                    var matches = findMatches(input.value);
                    if (matches.length) { select(matches[0]); }
                },
                showError: function (msg) {
                    if (errorEl) { errorEl.textContent = msg; }
                    input.closest('.hr-ss-step').classList.add('has-error');
                },
                clearError: function () {
                    if (errorEl) { errorEl.textContent = ''; }
                    input.closest('.hr-ss-step').classList.remove('has-error');
                }
            };
        }

        var authoritySummary = document.getElementById('vsw-authority-summary');
        var authorityText = document.getElementById('vsw-authority-text');
        var authorityCache = {};
        var AUTHORITY_PLACEHOLDER = 'Select Embassy / Consulate / VAC';

        function updateAuthorityPreview() {
            var countrySlug = document.getElementById('vsw-country-slug').value;
            var categorySlug = document.getElementById('vsw-purpose').value;
            if (!countrySlug || !categorySlug) {
                authoritySummary.textContent = AUTHORITY_PLACEHOLDER;
                authorityText.textContent = 'Select a destination and visa category first.';
                return;
            }
            var cacheKey = countrySlug + '|' + categorySlug;
            if (authorityCache[cacheKey]) {
                renderAuthority(authorityCache[cacheKey]);
                return;
            }
            fetch('visa-checklist-lookup?country=' + encodeURIComponent(countrySlug) + '&category=' + encodeURIComponent(categorySlug))
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    authorityCache[cacheKey] = data;
                    /* Only paint it in if the user hasn't already changed the
                       selection while this request was in flight. */
                    if (document.getElementById('vsw-country-slug').value === countrySlug &&
                        document.getElementById('vsw-purpose').value === categorySlug) {
                        renderAuthority(data);
                    }
                })
                .catch(function () {
                    authoritySummary.textContent = AUTHORITY_PLACEHOLDER;
                    authorityText.textContent = 'Could not check the application authority for this route.';
                });
        }

        function renderAuthority(data) {
            var note = data && data.ok ? (data.application_centre || data.application_method) : null;
            if (!note) {
                authoritySummary.textContent = 'Standard embassy/consulate process';
                authorityText.textContent = 'No separate VAC/authority choice for this route -- the standard embassy or consulate process applies.';
                return;
            }
            authoritySummary.textContent = note;
            authorityText.textContent = note;
        }

        var nationalityAc = createCountryAutocomplete({
            inputId: 'vsw-nationality-input', slugFieldId: 'vsw-nationality-slug', resultsId: 'vsw-nationality-results',
            summaryId: 'vsw-nationality-summary', nextStep: 'applying'
        });
        var applyingAc = createCountryAutocomplete({
            inputId: 'vsw-applying-input', slugFieldId: 'vsw-applying-slug', resultsId: 'vsw-applying-results', errorId: 'vsw-applying-error',
            summaryId: 'vsw-applying-summary', nextStep: 'destination'
        });
        var destinationAc = createCountryAutocomplete({
            inputId: 'vsw-country-input', slugFieldId: 'vsw-country-slug', resultsId: 'vsw-country-results', errorId: 'vsw-country-error',
            summaryId: 'vsw-country-summary', nextStep: 'category',
            onChange: updateAuthorityPreview
        });

        /* ---- Visa Category: a plain list of buttons inside the accordion
           step's own body (no floating popup needed any more -- it only
           exists while that step is open, in normal document flow). The
           real <select id="vsw-purpose"> stays in the DOM (hidden) purely so
           the rest of this file's submit handler keeps reading .value
           exactly as before. ---- */
        var purposeSelect = document.getElementById('vsw-purpose');
        var purposeSummary = document.getElementById('vsw-purpose-summary');
        var purposeList = document.getElementById('vsw-purpose-list');
        var purposeError = document.getElementById('vsw-purpose-error');
        if (purposeSelect && purposeList) {
            purposeList.querySelectorAll('button[data-value]').forEach(function (opt) {
                opt.addEventListener('click', function () {
                    purposeSelect.value = opt.getAttribute('data-value');
                    purposeSummary.textContent = opt.textContent;
                    purposeList.querySelectorAll('button[data-value]').forEach(function (o) {
                        o.classList.toggle('is-active', o === opt);
                    });
                    if (purposeError) { purposeError.textContent = ''; }
                    opt.closest('.hr-ss-step').classList.remove('has-error');
                    updateAuthorityPreview();
                    openStep('authority');
                });
            });
        }

        var vswSubmitting = false;

        vswForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (vswSubmitting) { return; }

            applyingAc.resolveTyped();
            destinationAc.resolveTyped();

            var applyingSlug = document.getElementById('vsw-applying-slug').value;
            var countrySlug = document.getElementById('vsw-country-slug').value;
            var purpose = document.getElementById('vsw-purpose').value;
            var valid = true;

            if (!applyingSlug) {
                applyingAc.showError('Please select your applying country.');
                valid = false;
            } else {
                applyingAc.clearError();
            }
            if (!countrySlug) {
                destinationAc.showError('Please select a destination country.');
                valid = false;
            } else {
                destinationAc.clearError();
            }
            if (!purpose) {
                if (purposeError) { purposeError.textContent = 'Please select a visa category.'; }
                purposeList.closest('.hr-ss-step').classList.add('has-error');
                valid = false;
            }
            if (!valid) {
                var firstErrorStep = vswForm.querySelector('.hr-ss-step.has-error');
                if (firstErrorStep) {
                    openStep(firstErrorStep.getAttribute('data-step'));
                    var firstErrorField = firstErrorStep.querySelector('input, .hr-ss-option-list');
                    if (firstErrorField) { firstErrorField.focus(); }
                }
                return;
            }

            var result = document.getElementById('vsw-result');
            var submitBtn = vswForm.querySelector('.hr-ss-submit');
            vswSubmitting = true;
            submitBtn.disabled = true;
            var originalLabel = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Checking&hellip;';

            var destinationName = document.getElementById('vsw-country-input').value;
            var categoryName = purposeSummary.textContent;
            var nationalityName = document.getElementById('vsw-nationality-input').value || 'Not specified';
            var applyingName = document.getElementById('vsw-applying-input').value;

            function finish() {
                vswSubmitting = false;
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalLabel;
            }

            Promise.all([
                fetch('visa-search-lookup?country=' + encodeURIComponent(countrySlug) + '&category=' + encodeURIComponent(purpose)).then(function (r) { return r.json(); }),
                fetch('visa-checklist-lookup?country=' + encodeURIComponent(countrySlug) + '&category=' + encodeURIComponent(purpose)).then(function (r) { return r.json(); }).catch(function () { return { ok: false }; })
            ]).then(function (res) {
                finish();
                var searchData = res[0], checklistData = res[1];
                if (!searchData.ok) {
                    result.innerHTML = '<div class="vsw-result-card is-error">' +
                        '<strong>We could not resolve that destination.</strong>' +
                        '<p>Please try again, or speak with a consultant directly.</p>' +
                        '<div class="vsw-result-actions"><a href="contact" class="theme-btn style-2">Talk to a Consultant</a></div>' +
                        '</div>';
                    result.classList.add('show');
                    return;
                }

                var authorityLine = (checklistData && checklistData.ok && (checklistData.application_centre || checklistData.application_method))
                    ? (checklistData.application_centre || '') + (checklistData.application_centre && checklistData.application_method ? ' — ' : '') + (checklistData.application_method || '')
                    : 'Standard embassy/consulate process (no separate VAC/authority choice for this route).';

                var detailsUrl = searchData.type === 'page' ? searchData.url : searchData.url;
                var checklistUrl = searchData.type === 'page' ? (searchData.url + '#documents') : searchData.url;
                var isRouteMissing = searchData.type !== 'page';

                result.innerHTML =
                    '<div class="vsw-result-card' + (isRouteMissing ? ' is-partial' : '') + '">' +
                    '<strong class="vsw-result-title"><i class="fa-solid fa-circle-check"></i> Visa Requirements Found</strong>' +
                    '<div class="vsw-result-grid">' +
                    '<div><label>Destination</label><span>' + destinationName + '</span></div>' +
                    '<div><label>Visa Category</label><span>' + categoryName + '</span></div>' +
                    '<div><label>Passport Nationality</label><span>' + nationalityName + '</span></div>' +
                    '<div><label>Applying From</label><span>' + applyingName + '</span></div>' +
                    '<div class="vsw-result-wide"><label>Application Authority</label><span>' + authorityLine + '</span></div>' +
                    '</div>' +
                    (isRouteMissing ? '<p class="vsw-result-note">' + searchData.note + '</p>' : '') +
                    '<div class="vsw-result-actions">' +
                    '<a href="' + detailsUrl + '" class="theme-btn style-2">View Visa Details</a>' +
                    (isRouteMissing ? '' : '<a href="' + checklistUrl + '" class="theme-btn style-2">View Document Checklist</a>') +
                    '<a href="contact" class="theme-btn" data-open-enquiry' +
                    ' data-country="' + destinationName + '" data-visa-type="' + categoryName + '"' +
                    ' data-purpose="' + categoryName + ' &ndash; ' + destinationName + '"' +
                    ' data-nationality="' + nationalityName + '" data-country-residence="' + applyingName + '">Start Visa Enquiry</a>' +
                    '<a href="tel:+917844819819" class="theme-btn style-2">Talk to a Consultant</a>' +
                    '</div>' +
                    '</div>';
                result.classList.add('show');
                result.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }).catch(function () {
                finish();
                result.innerHTML = '<div class="vsw-result-card is-error">' +
                    '<strong>Something went wrong checking that destination.</strong>' +
                    '<p>Please check your connection and try again.</p>' +
                    '<div class="vsw-result-actions"><button type="button" class="theme-btn style-2" onclick="document.getElementById(\'visa-search-form\').requestSubmit()">Retry</button>' +
                    '<a href="contact" class="theme-btn">Talk to a Consultant</a></div>' +
                    '</div>';
                result.classList.add('show');
            });
        });
    }

    /* ---- Document checklist widget: real per-country documents + application
       channel (VFS/BLS/Consulate/Embassy direct) from visa-checklist-lookup,
       with a generic fallback list if that specific country/category hasn't
       been researched yet (keeps the tool useful instead of showing nothing) ---- */
    var checklistFallback = {
        'tourist-visa': ['Valid passport (6+ months validity)', 'Passport-size photographs', 'Visa application form', 'Confirmed travel itinerary', 'Hotel/accommodation booking', 'Bank statements (last 3-6 months)', 'Proof of employment / business', 'Travel insurance'],
        'business-visa': ['Valid passport (6+ months validity)', 'Invitation letter from host company', 'Company registration documents', 'Bank statements (last 3-6 months)', 'Cover letter explaining purpose of visit', 'Travel itinerary', 'Travel insurance'],
        'family-visa': ['Valid passport (6+ months validity)', 'Invitation letter from family member', 'Proof of relationship', 'Sponsor’s financial documents', 'Accommodation proof', 'Travel itinerary'],
        'transit-visa': ['Valid passport (6+ months validity)', 'Onward journey ticket', 'Visa for final destination (if required)', 'Passport-size photographs'],
        'medical-visa': ['Valid passport (6+ months validity)', 'Medical report / doctor’s letter', 'Hospital appointment confirmation', 'Proof of funds for treatment', 'Attendant’s documents (if applicable)'],
        'sports-visa': ['Valid passport (6+ months validity)', 'Invitation/accreditation from the organising federation', 'Proof of sporting affiliation', 'Travel itinerary', 'Travel insurance'],
        'crew-visa': ['Valid passport (6+ months validity)', 'Seafarer/crew identity document', 'Letter from the employer/shipping or airline company', 'Joining ticket or sign-on document'],
        'visa-extension': ['Valid passport with current visa', 'Extension application form', 'Reason for extension (medical/travel disruption/etc.)', 'Proof of sufficient funds for the extended stay']
    };

    var checklistForm = document.getElementById('checklist-form');
    if (checklistForm) {
        checklistForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var countryField = document.getElementById('cl-country');
            var clError = document.getElementById('cl-error');
            if (!countryField.value) {
                /* cl-country is hidden by the nice-select plugin, so native
                   "required" validation can't focus it or show its bubble —
                   the browser just blocks the submit silently. Validate and
                   report it here instead. */
                if (clError) { clError.hidden = false; }
                return;
            }
            if (clError) { clError.hidden = true; }
            var countrySlug = countryField.value;
            var countryLabel = countryField.selectedOptions[0].text;
            var visaType = document.getElementById('cl-visa-type').value || 'tourist-visa';
            var visaTypeLabel = document.getElementById('cl-visa-type').selectedOptions[0].text;

            var out = document.getElementById('checklist-output');
            var heading = document.getElementById('checklist-heading');
            var list = document.getElementById('checklist-items');
            var whereBox = document.getElementById('checklist-where');
            var whereText = document.getElementById('checklist-where-text');
            var submitBtn = checklistForm.querySelector('button[type="submit"]');
            var originalLabel = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Checking…';

            var viewLink = document.getElementById('checklist-view-link');

            function render(items, applicationNote, pageUrl) {
                heading.textContent = 'Your ' + countryLabel + ' ' + visaTypeLabel + ' Checklist';
                list.innerHTML = '';
                items.forEach(function (item) {
                    var label = typeof item === 'string' ? item : item.label;
                    var level = typeof item === 'string' ? 'mandatory' : (item.requirement_level || 'mandatory');
                    var li = document.createElement('li');
                    if (level !== 'mandatory') { li.className = 'is-' + level; }
                    li.innerHTML = '<i class="fa-solid fa-circle-check"></i> ' + label +
                        (level !== 'mandatory' ? ' <span class="cl-tag">' + level + '</span>' : '');
                    list.appendChild(li);
                });
                if (applicationNote) {
                    whereText.textContent = applicationNote;
                    whereBox.hidden = false;
                } else {
                    whereBox.hidden = true;
                }
                if (viewLink) {
                    if (pageUrl) {
                        viewLink.href = pageUrl;
                        viewLink.hidden = false;
                    } else {
                        viewLink.hidden = true;
                    }
                }
                out.classList.add('show');
                out.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                submitBtn.disabled = false;
                submitBtn.textContent = originalLabel;
            }

            fetch('visa-checklist-lookup?country=' + encodeURIComponent(countrySlug) + '&category=' + encodeURIComponent(visaType))
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.ok && data.documents && data.documents.length) {
                        var note = '';
                        if (data.application_centre) { note += data.application_centre; }
                        if (data.application_method) { note += (note ? ' — ' : '') + data.application_method; }
                        render(data.documents, note, data.page_url);
                    } else {
                        render(checklistFallback[visaType] || checklistFallback['tourist-visa'], '', null);
                    }
                })
                .catch(function () {
                    render(checklistFallback[visaType] || checklistFallback['tourist-visa'], '', null);
                });
        });
    }

    /* ---- FAQ accordion ---- */
    document.querySelectorAll('.faq-question').forEach(function (q) {
        q.addEventListener('click', function () {
            var item = q.closest('.faq-item');
            var wasActive = item.classList.contains('active');
            item.parentElement.querySelectorAll('.faq-item').forEach(function (i) {
                i.classList.remove('active');
            });
            if (!wasActive) {
                item.classList.add('active');
            }
        });
    });

    /* ---- Footer accordions: always expanded on desktop, native
       collapsible <details> accordions on mobile ---- */
    var footerAccordions = document.querySelectorAll('.footer-accordion');
    if (footerAccordions.length) {
        var lastFooterAccordionIsDesktop = null;
        var applyFooterAccordionState = function () {
            var isDesktop = window.innerWidth >= 768;
            if (isDesktop === lastFooterAccordionIsDesktop) return;
            lastFooterAccordionIsDesktop = isDesktop;
            footerAccordions.forEach(function (d) {
                if (isDesktop) {
                    d.setAttribute('open', '');
                } else {
                    d.removeAttribute('open');
                }
            });
        };
        applyFooterAccordionState();
        window.addEventListener('resize', applyFooterAccordionState);
    }

    /* ---- Back to top ---- */
    var backToTop = document.getElementById('backToTop');
    if (backToTop) {
        window.addEventListener('scroll', function () {
            backToTop.classList.toggle('is-visible', window.scrollY > 500);
        }, { passive: true });
        backToTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    /* ---- Footer cookie preference — Yes/No, purely informational, never
       blocks or restricts access to the page either way ---- */
    var footerCookieYes = document.getElementById('footerCookieYes');
    var footerCookieNo = document.getElementById('footerCookieNo');
    if (footerCookieYes && footerCookieNo) {
        var setActiveCookieBtn = function (value) {
            footerCookieYes.classList.toggle('is-active', value === 'accepted');
            footerCookieNo.classList.toggle('is-active', value === 'declined');
        };
        try { setActiveCookieBtn(localStorage.getItem('va_cookie_consent')); } catch (e) {}
        footerCookieYes.addEventListener('click', function () {
            try { localStorage.setItem('va_cookie_consent', 'accepted'); } catch (e) {}
            setActiveCookieBtn('accepted');
        });
        footerCookieNo.addEventListener('click', function () {
            try { localStorage.setItem('va_cookie_consent', 'declined'); } catch (e) {}
            setActiveCookieBtn('declined');
        });
    }

    /* ---- Floating "Need Help?" contact widget ---- */
    var qhelpFab = document.getElementById('qhelpFab');
    var qhelpToggle = document.getElementById('qhelpToggle');
    if (qhelpFab && qhelpToggle) {
        var qhelpPanel = qhelpFab.querySelector('.qhelp-panel');
        var closeQhelp = function () {
            qhelpFab.classList.remove('is-open');
            qhelpToggle.setAttribute('aria-expanded', 'false');
            if (qhelpPanel) { qhelpPanel.setAttribute('aria-hidden', 'true'); }
        };
        qhelpToggle.addEventListener('click', function () {
            var isOpen = qhelpFab.classList.toggle('is-open');
            qhelpToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            if (qhelpPanel) { qhelpPanel.setAttribute('aria-hidden', isOpen ? 'false' : 'true'); }
        });
        document.addEventListener('click', function (e) {
            if (qhelpFab.classList.contains('is-open') && !qhelpFab.contains(e.target)) {
                closeQhelp();
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { closeQhelp(); }
        });
    }

    /* ---- Header Login dropdown (Customer / Employee / B2B Partners) ---- */
    document.querySelectorAll('.header-login-dropdown').forEach(function (dropdown) {
        var toggle = dropdown.querySelector('.header-login-toggle');
        var panel = dropdown.querySelector('.header-login-panel');
        if (!toggle || !panel) { return; }
        var closeLoginDropdown = function () {
            dropdown.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
        };
        toggle.addEventListener('click', function (e) {
            e.stopPropagation();
            var isOpen = dropdown.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
        document.addEventListener('click', function (e) {
            if (dropdown.classList.contains('is-open') && !dropdown.contains(e.target)) {
                closeLoginDropdown();
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && dropdown.classList.contains('is-open')) {
                closeLoginDropdown();
                toggle.focus();
            }
        });
    });

    /* ---- Lightweight click analytics: WhatsApp / Call / Email ---- */
    document.addEventListener('click', function (e) {
        var el = e.target.closest('[data-track-click]');
        if (!el) { return; }
        var eventType = el.getAttribute('data-track-click');
        var payload = new URLSearchParams({ event_type: eventType, page_url: window.location.pathname });
        if (navigator.sendBeacon) {
            navigator.sendBeacon('analytics-event.php', payload);
        } else {
            fetch('analytics-event.php', { method: 'POST', body: payload, keepalive: true }).catch(function () {});
        }
    });

    /* ---- Footer newsletter subscribe form ---- */
    var newsletterForm = document.getElementById('footerNewsletterForm');
    if (newsletterForm) {
        var nlEmail = document.getElementById('footerNewsletterEmail');
        var nlSubmit = document.getElementById('footerNewsletterSubmit');
        var nlStatus = document.getElementById('footerNewsletterStatus');
        var nlLabel = nlSubmit.querySelector('.fnl-btn-label');
        var nlSpinner = nlSubmit.querySelector('.fnl-btn-spinner');

        newsletterForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (nlSubmit.disabled) { return; }
            if (!nlEmail.value || !nlEmail.checkValidity()) {
                nlStatus.hidden = false;
                nlStatus.className = 'fnl-status is-error';
                nlStatus.textContent = 'Please enter a valid email address.';
                nlEmail.focus();
                return;
            }

            nlSubmit.disabled = true;
            nlLabel.textContent = 'Subscribing…';
            nlSpinner.hidden = false;
            nlStatus.hidden = true;

            var fd = new FormData(newsletterForm);
            fd.set('source_url', window.location.pathname);

            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'newsletter-subscribe.php', true);
            xhr.onload = function () {
                nlSubmit.disabled = false;
                nlLabel.textContent = 'Subscribe';
                nlSpinner.hidden = true;
                var data = {};
                try { data = JSON.parse(xhr.responseText); } catch (err) { /* ignore */ }
                nlStatus.hidden = false;
                if (xhr.status >= 200 && xhr.status < 300 && data.success) {
                    nlStatus.className = 'fnl-status is-success';
                    nlStatus.textContent = data.message || "You're subscribed. Thanks for joining!";
                    newsletterForm.reset();
                } else {
                    nlStatus.className = 'fnl-status is-error';
                    nlStatus.textContent = data.message || 'Something went wrong. Please try again.';
                }
            };
            xhr.onerror = function () {
                nlSubmit.disabled = false;
                nlLabel.textContent = 'Subscribe';
                nlSpinner.hidden = true;
                nlStatus.hidden = false;
                nlStatus.className = 'fnl-status is-error';
                nlStatus.textContent = 'Something went wrong. Please try again.';
            };
            xhr.send(fd);
        });
    }

});

/* ---- Mega-panel edge clamp: wide (980px) panels stay anchored to
   their own trigger <li>, like every other dropdown on the site,
   instead of being centered on the full viewport. On hover, nudge
   the panel left/right by the minimum amount needed to keep it fully
   within the viewport (a trigger near the right edge would otherwise
   push the panel off-screen or behind the header's own buttons). ---- */
(function () {
    var WIDE_PANEL_SELECTOR = '.mega-panel-visa-services, .mega-panel-countries, .mega-panel-apostille, .mega-panel-company, .mega-panel-locations, .mega-panel-forex, .mega-panel-resources';
    var EDGE_MARGIN = 20;

    function clamp(li, panel) {
        // Measure the panel's own rendered position (left- or
        // right-anchored, whichever custom.css gives it) rather than
        // assuming left:0, so this works regardless of which side a
        // given panel is anchored to.
        li.style.setProperty('--mega-shift', '0px');
        var rect = panel.getBoundingClientRect();
        var panelWidth = rect.width || panel.offsetWidth || 980;
        var viewportWidth = document.documentElement.clientWidth;
        var shift = 0;
        var overflowRight = (rect.left + panelWidth) - (viewportWidth - EDGE_MARGIN);
        if (overflowRight > 0) {
            shift = -overflowRight;
        }
        var newLeft = rect.left + shift;
        if (newLeft < EDGE_MARGIN) {
            shift += (EDGE_MARGIN - newLeft);
        }
        li.style.setProperty('--mega-shift', shift + 'px');
    }

    function initMegaPanelClamp() {
        var triggers = [];
        document.querySelectorAll('.header-main .main-menu ul > li.has-dropdown').forEach(function (li) {
            var panel = li.querySelector(':scope > ' + WIDE_PANEL_SELECTOR);
            if (!panel) {
                return;
            }
            triggers.push({ li: li, panel: panel });
            li.addEventListener('mouseenter', function () { clamp(li, panel); });
        });
        if (!triggers.length) {
            return;
        }
        var resizeTimer = null;
        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () {
                triggers.forEach(function (t) {
                    if (t.li.matches(':hover')) {
                        clamp(t.li, t.panel);
                    }
                });
            }, 150);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMegaPanelClamp);
    } else {
        initMegaPanelClamp();
    }
})();

/* ---- Mega menu: click-to-open (in addition to the existing CSS-only
   hover reveal), Escape to close, click-outside to close, and opening
   one menu closes any other that was already open. Hover itself needs
   no JS (plain :hover in custom.css already does it); this only adds
   the behaviours :hover structurally cannot: a tap/click staying open
   until dismissed, and a single global Escape handler. ---- */
(function () {
    function initMegaMenuControls() {
        var triggers = document.querySelectorAll('.header-main .main-menu ul > li.has-dropdown');
        if (!triggers.length) {
            return;
        }

        function closeAll(except) {
            triggers.forEach(function (li) {
                if (li !== except) {
                    li.classList.remove('is-open');
                    var link = li.querySelector(':scope > a');
                    if (link) { link.setAttribute('aria-expanded', 'false'); }
                }
            });
        }

        triggers.forEach(function (li) {
            var link = li.querySelector(':scope > a');
            var panel = li.querySelector(':scope > .submenu');
            if (!link || !panel) { return; }
            link.setAttribute('aria-haspopup', 'true');
            link.setAttribute('aria-expanded', 'false');
            link.addEventListener('click', function (e) {
                // A plain top-level link (Visa Services, Countries, ...) still
                // navigates on a second click/tap once its panel is already
                // open, exactly like hovering away and clicking would; the
                // first click only opens the panel instead of following the
                // link straight away, since on touch there is no hover at all.
                if (!li.classList.contains('is-open')) {
                    e.preventDefault();
                    closeAll(li);
                    li.classList.add('is-open');
                    link.setAttribute('aria-expanded', 'true');
                }
            });
        });

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.header-main .main-menu ul > li.has-dropdown')) {
                closeAll(null);
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { closeAll(null); }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMegaMenuControls);
    } else {
        initMegaMenuControls();
    }
})();

/* ---- Forex mega-menu calculator: amount x selected currency's cached
   INR rate (assets/js/currency-rate.js keeps window.MEGA_FOREX_RATES
   current -- see that file for where the data comes from and why it's
   never fabricated). Recomputes on input, on currency change, and
   whenever fresher rates arrive asynchronously. ---- */
(function () {
    function initForexCalc() {
        var calc = document.querySelector('[data-mega-forex-calc]');
        if (!calc) { return; }
        var select = calc.querySelector('[data-fc-currency]');
        var amountInput = calc.querySelector('[data-fc-amount]');
        var resultEl = calc.querySelector('[data-fc-result]');
        if (!select || !amountInput || !resultEl) { return; }

        function recompute() {
            var rates = window.MEGA_FOREX_RATES || {};
            var pair = rates[select.value];
            var amount = parseFloat(amountInput.value);
            if (!pair || !isFinite(amount) || amount < 0) {
                resultEl.textContent = '\u2026';
                return;
            }
            var result = amount * Number(pair.rate);
            resultEl.textContent = result.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        select.addEventListener('change', recompute);
        amountInput.addEventListener('input', recompute);
        document.addEventListener('mega-forex-rates-updated', recompute);
        recompute();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initForexCalc);
    } else {
        initForexCalc();
    }
})();

/* ---- Country x visa-category checklist page: highlight the matching
   tab while the user scrolls, and on click (sections can also be
   scrolled into view directly by any other #anchor link site-wide). ---- */
(function () {
    function initChecklistTabs() {
        var tabs = document.querySelectorAll('.vcp-tab-nav .vcp-tab');
        if (!tabs.length) { return; }
        var sections = [];
        tabs.forEach(function (tab) {
            var id = tab.getAttribute('href').replace('#', '');
            var section = document.getElementById(id);
            if (section) { sections.push({ tab: tab, section: section }); }
        });
        if (!sections.length) { return; }

        function setActive(tab) {
            tabs.forEach(function (t) { t.classList.toggle('is-active', t === tab); });
        }

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () { setActive(tab); });
        });

        if (!('IntersectionObserver' in window)) { return; }
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    var match = sections.find(function (s) { return s.section === entry.target; });
                    if (match) { setActive(match.tab); }
                }
            });
        }, { rootMargin: '-120px 0px -70% 0px', threshold: 0 });
        sections.forEach(function (s) { observer.observe(s.section); });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initChecklistTabs);
    } else {
        initChecklistTabs();
    }
})();
