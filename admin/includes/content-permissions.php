<?php
/**
 * Role-based permission helpers for the visa-content CMS module (country
 * records, country x visa-category pages, SEO metadata) -- architecture
 * audit Phase 7, matching the existing boolean-helper-function convention
 * (admin_can_view_all(), b2b_can_*(), forex_can_*()) rather than
 * introducing a separate generic permissions table.
 *
 * Before this phase, admin/visa-page-edit.php and admin/countries.php had
 * no role check at all beyond admin_require_login() -- any authenticated
 * admin account, regardless of role, could edit or publish any page. The
 * B2B and Forex modules already had mature, specific permission systems
 * (see b2b-permissions.php, forex-permissions.php); this brings the
 * content side up to the same standard, using the four roles the
 * original brief named that didn't already exist (Content Manager, SEO
 * Manager, Visa Researcher, Reviewer -- Visa Consultant already existed).
 */
require_once __DIR__ . '/admin-auth.php';

/** Editing a visa-page's own content fields (overview, eligibility, documents, steps, FAQs, fees, sources). */
function content_can_edit_page(): bool
{
    return in_array(admin_role(), ['Super Admin', 'Admin', 'Content Manager', 'Visa Researcher', 'Visa Consultant'], true);
}

/** SEO metadata fields specifically (title, meta description, OG fields, canonical override) -- narrower than general page editing. */
function content_can_edit_seo(): bool
{
    return in_array(admin_role(), ['Super Admin', 'Admin', 'SEO Manager', 'Content Manager'], true);
}

/**
 * Moving a page's status to Published. Deliberately the narrowest gate
 * here -- this is the control that actually implements the brief's
 * "never automatically mark researched content as verified... keep
 * regulatory and embassy information subject to human verification"
 * instruction, rather than leaving it as a UI label anyone could set.
 * Note this does not gate the other direction (un-publishing, archiving)
 * since taking a page down is lower-risk than putting one up.
 */
function content_can_publish(): bool
{
    return in_array(admin_role(), ['Super Admin', 'Admin', 'Reviewer'], true);
}

/** Country master records (admin/countries.php) -- name, slug, region, activation. */
function content_can_manage_countries(): bool
{
    return in_array(admin_role(), ['Super Admin', 'Admin', 'Content Manager'], true);
}
