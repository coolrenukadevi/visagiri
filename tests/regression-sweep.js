#!/usr/bin/env node
/**
 * Lightweight regression sweep -- codifies the manual checks this project's
 * sessions have run by hand before every commit: does every key page type
 * (plus a live-sampled spread of country/category combinations) return the
 * right HTTP status with zero browser console errors, and does the one
 * deliberately-invalid combo correctly 404 instead of silently rendering
 * another page's content?
 *
 * This is NOT a visual regression tool and does not replace a manual look
 * at a real change -- it catches the class of break a server restart or a
 * bad include can cause across every page at once (a fatal error, a
 * missing include, a route that stopped resolving), in seconds, without
 * needing a person to click through two dozen URLs by hand.
 *
 * Usage:
 *   php -S 127.0.0.1:8099 router.php > /tmp/php-server.log 2>&1 &
 *   PHP_SERVER_LOG=/tmp/php-server.log node tests/regression-sweep.js
 *
 * baseUrl defaults to http://127.0.0.1:8099 (first CLI arg overrides it).
 * Requires Playwright (`npm install` picks up the devDependency in
 * package.json) and a Chromium build Playwright can launch -- set
 * PLAYWRIGHT_CHROMIUM_PATH to point at one if `npx playwright install
 * chromium` isn't available in your environment.
 *
 * PHP_SERVER_LOG is optional but closes a real gap in the HTTP-status/
 * console-based checks below: a PHP fatal error partway through a
 * response (e.g. a broken include) doesn't change the HTTP status code
 * and isn't a JS runtime error, so with display_errors off it can drop
 * content from a page *silently* -- same HTTP 200, same empty browser
 * console, just a chunk of the page missing. The only reliable way to
 * catch that class of regression is the PHP server's own error log,
 * exactly as this project's sessions have done by hand with
 * `grep -i "warning|notice|fatal|error"` after every change. When
 * PHP_SERVER_LOG is set, this script snapshots the log's size before the
 * sweep and reports any new fatal/warning/notice lines (other than the
 * known frankfurter.app/agent-proxy network noise) found appended to it
 * during the run.
 *
 * Exits non-zero if anything failed, so it can gate a CI step.
 */

const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const baseUrl = process.argv[2] || 'http://127.0.0.1:8099';
const repoRoot = path.resolve(__dirname, '..');
const phpServerLog = process.env.PHP_SERVER_LOG || null;

function getSampleUrls() {
    const out = execFileSync('php', [path.join(__dirname, 'sample-urls.php')], { cwd: repoRoot });
    return JSON.parse(out.toString());
}

async function main() {
    const { chromium } = require('playwright');
    const urls = getSampleUrls();
    const siteHost = new URL(baseUrl).host;
    const launchOptions = {};
    if (process.env.PLAYWRIGHT_CHROMIUM_PATH) {
        launchOptions.executablePath = process.env.PLAYWRIGHT_CHROMIUM_PATH;
    }
    const browser = await chromium.launch(launchOptions);
    const results = [];

    let logSizeBefore = null;
    if (phpServerLog) {
        try {
            logSizeBefore = fs.statSync(phpServerLog).size;
        } catch (e) {
            console.log(`Warning: PHP_SERVER_LOG "${phpServerLog}" doesn't exist yet -- skipping the PHP error-log check.`);
        }
    }

    for (const url of urls) {
        const page = await browser.newPage();
        const pageErrors = [];
        // Only same-origin resource failures count as a real regression --
        // a third-party request failing (an analytics pixel, a blocked
        // external API the app calls for an optional feature) is a
        // separate concern from "did this page's own code/assets break",
        // and a sandboxed or offline test environment commonly can't
        // reach third-party hosts at all.
        page.on('response', (response) => {
            try {
                const u = new URL(response.url());
                const isMainDocument = response.request().resourceType() === 'document';
                // /exchange-rate is the header currency widget's background
                // refresh poll (see exchange-rate.php): by design it returns
                // a real, honest 503 instead of a fabricated rate when the
                // upstream FX API is unreachable, and the widget keeps
                // showing its server-rendered value either way -- so this
                // one path failing is expected graceful degradation, not a
                // page regression, in any environment without outbound
                // internet access to that upstream API.
                if (u.host === siteHost && u.pathname === '/exchange-rate') { return; }
                if (u.host === siteHost && response.status() >= 400 && !isMainDocument) {
                    pageErrors.push(`same-origin resource ${response.status()}: ${response.url()}`);
                }
            } catch (e) { /* ignore malformed URLs */ }
        });
        page.on('pageerror', (err) => pageErrors.push('uncaught JS error: ' + err.message));

        const isExpectedNotFound = url.includes('not-a-real-country');
        let status = null;
        let fetchError = null;
        try {
            const response = await page.goto(baseUrl + url, { waitUntil: 'load', timeout: 20000 });
            status = response ? response.status() : null;
        } catch (err) {
            fetchError = err.message;
        }
        await page.waitForTimeout(300); // let any deferred requests/errors surface
        await page.close();

        const expectedStatus = isExpectedNotFound ? 404 : 200;
        const statusOk = status === expectedStatus;
        const pass = statusOk && !fetchError && pageErrors.length === 0;

        results.push({ url, status, expectedStatus, fetchError, errors: pageErrors, pass });
    }

    await browser.close();

    console.log('');
    console.log('URL'.padEnd(46) + 'STATUS'.padEnd(18) + 'RESULT');
    console.log('-'.repeat(80));
    let failCount = 0;
    for (const r of results) {
        const statusText = r.fetchError ? 'ERROR' : `${r.status} (expected ${r.expectedStatus})`;
        const resultText = r.pass ? 'PASS' : 'FAIL';
        if (!r.pass) { failCount++; }
        console.log(r.url.padEnd(46) + statusText.padEnd(18) + resultText);
        if (!r.pass) {
            if (r.fetchError) { console.log('    fetch error: ' + r.fetchError); }
            for (const e of r.errors) { console.log('    console error: ' + e); }
        }
    }
    console.log('-'.repeat(80));
    console.log(`${results.length - failCount}/${results.length} passed`);

    if (logSizeBefore !== null) {
        const newLines = fs.readFileSync(phpServerLog, 'utf8').slice(logSizeBefore).split('\n');
        const badLines = newLines.filter((line) =>
            /warning|notice|fatal|deprecated/i.test(line) && !/frankfurter\.app|agent-proxy/i.test(line)
        );
        console.log('');
        if (badLines.length) {
            console.log(`PHP_SERVER_LOG: ${badLines.length} new warning/notice/fatal line(s) during the sweep:`);
            for (const line of badLines) { console.log('    ' + line); }
            failCount += badLines.length;
        } else {
            console.log('PHP_SERVER_LOG: no new warnings, notices or fatals during the sweep.');
        }
    }

    if (failCount > 0) {
        process.exitCode = 1;
    }
}

main().catch((err) => {
    console.error('Regression sweep crashed:', err);
    process.exitCode = 1;
});
