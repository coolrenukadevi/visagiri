/**
 * Header currency ticker. The value is already server-rendered on
 * first paint (see includes/header-topbar.php) so there's no flash of
 * empty content; this script just re-polls the same cached endpoint
 * periodically to pick up anything that changed since page load, and
 * fills the widget in on the rare case the server had no cached rate
 * yet at all.
 */
document.addEventListener('DOMContentLoaded', function () {
    var REFRESH_INTERVAL_MS = 5 * 60 * 1000; // 5 minutes — the endpoint itself
    // only re-checks the live API when its own cache is older than 30
    // minutes, so polling more often than that here would be wasted effort.

    var widgets = document.querySelectorAll('.header-fx-widget[data-pair]');
    if (!widgets.length) { return; }

    function renderWidget(widget, data) {
        var rateEl = widget.querySelector('#fxRateValue, .fx-rate');
        var dotEl = widget.querySelector('#fxLiveDot, .fx-live-dot');
        var labelEl = widget.querySelector('#fxLiveLabel, .fx-live-label');
        var pairEl = widget.querySelector('#fxPairLabel, .fx-pair');
        var unavailableEl = widget.querySelector('#fxUnavailable, .fx-unavailable');

        if (!data || data.success === false) {
            return; // keep whatever was last shown rather than blanking it
        }

        if (unavailableEl) { unavailableEl.hidden = true; }
        if (pairEl) { pairEl.hidden = false; pairEl.innerHTML = data.label || pairEl.innerHTML; }
        if (rateEl) {
            rateEl.hidden = false;
            rateEl.textContent = '₹' + Number(data.rate).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        if (dotEl) {
            dotEl.hidden = false;
            dotEl.classList.toggle('is-stale', !!data.stale);
            dotEl.classList.toggle('is-live', !data.stale);
        }
        if (labelEl) {
            labelEl.hidden = false;
            labelEl.textContent = data.stale ? 'Updated' : 'Live';
        }
    }

    function refresh(widget) {
        var pair = widget.getAttribute('data-pair');
        fetch('exchange-rate?pair=' + encodeURIComponent(pair), { credentials: 'same-origin' })
            .then(function (res) { return res.json(); })
            .then(function (data) { renderWidget(widget, data); })
            .catch(function () { /* keep last known value on the screen */ });
    }

    widgets.forEach(function (widget) {
        refresh(widget);
        setInterval(function () { refresh(widget); }, REFRESH_INTERVAL_MS);
    });
});

/**
 * Forex mega-menu (every page, via nav.php): the "Live Exchange Rates"
 * table and the calculator are server-rendered from whatever was
 * already cached at page-render time, which can be empty on a cold
 * cache (no pair has ever been polled yet) since exchange_rate_get()
 * -- the one that actually calls the live API -- deliberately never
 * runs on a normal page load. This is the one place that DOES ask the
 * (already cached-aside) endpoint for every configured pair, exactly
 * like a visitor's browser naturally would for the header ticker, so
 * the mega menu's rates fill in -- and every pair's cache gets warmed
 * -- within moments of the first visit after a cache expiry, without
 * ever blocking a page render on an outbound API call.
 */
document.addEventListener('DOMContentLoaded', function () {
    var table = document.querySelector('.mega-rates-table');
    var calc = document.querySelector('[data-mega-forex-calc]');
    if (!table && !calc) { return; }

    var pairs = (window.MEGA_FOREX_PAIRS || ['USD_INR', 'EUR_INR', 'GBP_INR', 'AED_INR', 'SGD_INR']);
    var rates = Object.assign({}, window.MEGA_FOREX_RATES || {});

    function renderTable() {
        window.MEGA_FOREX_RATES = rates;
        document.dispatchEvent(new CustomEvent('mega-forex-rates-updated'));
        if (!table) { return; }
        var rows = table.querySelectorAll('tbody tr[data-pair]');
        rows.forEach(function (row) {
            var pair = row.getAttribute('data-pair');
            if (rates[pair]) {
                var cell = row.querySelector('[data-rate-cell]');
                if (cell) { cell.textContent = Number(rates[pair].rate).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
            }
        });
        var updatedEl = document.querySelector('[data-rates-updated]');
        if (updatedEl) {
            var latest = null;
            Object.keys(rates).forEach(function (k) {
                var t = new Date(rates[k].updated_at).getTime();
                if (!latest || t > latest) { latest = t; }
            });
            if (latest) {
                updatedEl.textContent = 'Updated: ' + new Date(latest).toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: 'numeric', minute: '2-digit' }) + ' IST';
            }
        }
    }

    function refreshPair(pair) {
        return fetch('exchange-rate?pair=' + encodeURIComponent(pair), { credentials: 'same-origin' })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data && data.success !== false) {
                    rates[pair] = { rate: data.rate, updated_at: data.updated_at, stale: data.stale };
                }
            })
            .catch(function () { /* keep whatever we already had, if anything */ });
    }

    Promise.all(pairs.map(refreshPair)).then(renderTable);
});
