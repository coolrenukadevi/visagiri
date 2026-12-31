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

    /* ---- Homepage visa search widget: smart country autocomplete + redirect to the right /countries/ page ---- */
    var vswForm = document.getElementById('visa-search-form');
    if (vswForm && window.VSW_COUNTRIES) {
        var countryInput = document.getElementById('vsw-country-input');
        var countrySlugField = document.getElementById('vsw-country-slug');
        var resultsBox = document.getElementById('vsw-country-results');
        var countryError = document.getElementById('vsw-country-error');
        var STOPWORDS = ['visa', 'visas', 'tourist', 'tourism', 'business', 'family', 'transit', 'sports', 'medical', 'crew', 'extension', 'requirements', 'requirement', 'apply', 'application', 'for', 'to', 'the', 'of', 'trip', 'from', 'india'];

        function searchTerms(query) {
            return query.toLowerCase().split(/\s+/).filter(function (w) {
                return w && STOPWORDS.indexOf(w) === -1;
            });
        }

        function matchCountry(c, terms) {
            var hay = (c.name + ' ' + c.slug.replace(/-/g, ' ') + ' ' + (c.iso2 || '') + ' ' + (c.iso3 || '')).toLowerCase();
            return terms.every(function (t) { return hay.indexOf(t) !== -1; });
        }

        function renderResults(query) {
            var terms = searchTerms(query);
            if (!terms.length) { resultsBox.hidden = true; return; }
            var matches = window.VSW_COUNTRIES.filter(function (c) { return matchCountry(c, terms); }).slice(0, 8);
            resultsBox.innerHTML = '';
            if (!matches.length) {
                resultsBox.innerHTML = '<div class="vsw-ac-empty">No country matches &ldquo;' + query + '&rdquo;.</div>';
            } else {
                matches.forEach(function (c, i) {
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'vsw-ac-option' + (i === 0 ? ' is-active' : '');
                    btn.innerHTML = '<span>' + (c.flag || '') + '</span><span>' + c.name + '</span>';
                    btn.addEventListener('click', function () { selectCountry(c); });
                    resultsBox.appendChild(btn);
                });
            }
            resultsBox.hidden = false;
        }

        function selectCountry(c) {
            countryInput.value = c.name;
            countrySlugField.value = c.slug;
            resultsBox.hidden = true;
            countryError.textContent = '';
        }

        countryInput.addEventListener('input', function () {
            countrySlugField.value = '';
            renderResults(countryInput.value);
        });
        countryInput.addEventListener('focus', function () {
            if (countryInput.value) { renderResults(countryInput.value); }
        });
        countryInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !resultsBox.hidden) {
                var first = resultsBox.querySelector('.vsw-ac-option');
                if (first) { e.preventDefault(); first.click(); }
            }
        });
        document.addEventListener('click', function (e) {
            if (!e.target.closest('.vsw-field-autocomplete')) { resultsBox.hidden = true; }
        });

        /* ---- Visa Category: custom dropdown instead of a native <select>,
           so the open list stays inside the search bar's own stacking
           context (a native select's popup always paints above everything
           else in the page, which looked like it was overlapping the stat
           strip below). The real <select id="vsw-purpose"> stays in the DOM
           (hidden) purely so the rest of this file's submit handler keeps
           reading .value exactly as before. ---- */
        var purposeSelect = document.getElementById('vsw-purpose');
        var purposeTrigger = document.getElementById('vsw-purpose-trigger');
        var purposeLabel = document.getElementById('vsw-purpose-label');
        var purposeList = document.getElementById('vsw-purpose-list');
        if (purposeSelect && purposeTrigger && purposeList) {
            purposeTrigger.addEventListener('click', function (e) {
                e.stopPropagation();
                purposeList.hidden = !purposeList.hidden;
            });
            purposeList.querySelectorAll('button[data-value]').forEach(function (opt) {
                opt.addEventListener('click', function () {
                    purposeSelect.value = opt.getAttribute('data-value');
                    purposeLabel.textContent = opt.textContent;
                    purposeList.querySelectorAll('button[data-value]').forEach(function (o) {
                        o.classList.toggle('is-active', o === opt);
                    });
                    purposeList.hidden = true;
                });
            });
            document.addEventListener('click', function (e) {
                if (!e.target.closest('.hr-hvs-field-dropdown')) { purposeList.hidden = true; }
            });
        }

        vswForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!countrySlugField.value && countryInput.value.trim()) {
                /* User typed a destination but submitted without clicking an
                   autocomplete suggestion (e.g. typed then clicked the button
                   directly) — fall back to the same match the dropdown would
                   have shown, instead of blocking on a technicality. */
                var terms = searchTerms(countryInput.value);
                var autoMatches = terms.length ? window.VSW_COUNTRIES.filter(function (c) { return matchCountry(c, terms); }) : [];
                if (autoMatches.length) {
                    selectCountry(autoMatches[0]);
                }
            }
            if (!countrySlugField.value) {
                countryError.textContent = 'Please select a country from the list.';
                countryInput.focus();
                return;
            }
            var purpose = document.getElementById('vsw-purpose').value;
            var result = document.getElementById('vsw-result');
            var submitBtn = vswForm.querySelector('.hr-hvs-submit');
            submitBtn.disabled = true;
            var originalLabel = submitBtn.textContent;
            submitBtn.textContent = 'Checking…';

            fetch('visa-search-lookup?country=' + encodeURIComponent(countrySlugField.value) + '&category=' + encodeURIComponent(purpose))
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalLabel;
                    if (data.ok && data.type === 'page') {
                        window.location.href = data.url;
                    } else if (data.ok) {
                        result.innerHTML = '<strong>' + countryInput.value + '</strong><br>' + data.note +
                            '<div class="vsw-result-actions">' +
                            '<a href="' + data.url + '">View ' + countryInput.value + ' visa overview &rarr;</a>' +
                            '<a href="contact">Speak with a consultant &rarr;</a>' +
                            '</div>';
                        result.classList.add('show');
                    } else {
                        result.innerHTML = 'We could not find that destination. <a href="contact">Speak with a consultant &rarr;</a>';
                        result.classList.add('show');
                    }
                })
                .catch(function () {
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalLabel;
                    result.innerHTML = 'Something went wrong checking that destination. <a href="contact">Speak with a consultant &rarr;</a>';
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
    var WIDE_PANEL_SELECTOR = '.mega-panel-visa-services, .mega-panel-countries, .mega-panel-apostille, .mega-panel-company';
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
