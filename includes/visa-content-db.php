<?php
/**
 * SQLite-backed storage for the Country x Visa-Purpose SEO content system.
 * Shares the same physical database as includes/enquiry-db.php (single
 * connection point, matching that file's documented rationale for
 * shared-hosting portability) but keeps its own schema in this file so the
 * CRM schema and the public content schema stay easy to reason about
 * separately.
 */
require_once __DIR__ . '/enquiry-db.php';
require_once __DIR__ . '/countries-data.php'; // must load at top-level scope so nav.php's own require_once (same real path) still gets $VISA_AGENCY_COUNTRIES in the global scope

const VISA_PAGE_STATUSES = ['draft', 'under_review', 'published', 'needs_update', 'archived'];
const VISA_PAGE_STATUS_LABELS = [
    'draft' => 'Draft', 'under_review' => 'Under Review', 'published' => 'Published',
    'needs_update' => 'Needs Update', 'archived' => 'Archived',
];
const VISA_COUNTRY_REGIONS = [
    'Asia', 'Europe', 'North America', 'South America', 'Africa', 'Middle East',
    'Oceania', 'Caribbean', 'Central America',
];
const VISA_DOC_GROUPS = ['Basic Documents', 'Financial Documents', 'Travel Documents', 'Supporting Documents'];

// Phase 1B content-governance statuses — tracks research confidence on a
// country_visa_pages record, separate from the publish-workflow `status`
// column above. 'verified' may only be used when a real visa_sources row
// with an official URL backs the record; everything else must not imply
// official verification in its rendered copy.
const VISA_CONTENT_STATUSES = ['draft', 'generic', 'researched', 'verified', 'needs-review', 'source-unavailable'];

// Structured biometrics/interview signal, kept separate from the existing
// free-text interview_required/biometric_required columns (which carry the
// human-readable explanatory note). Blank/unknown must never be rendered or
// treated as "not required" — blank only means it hasn't been researched yet.
const VISA_REQUIREMENT_STATUSES = ['required', 'not_required', 'conditional', 'unknown'];

const VISA_DOCUMENT_REQUIREMENT_LEVELS = ['mandatory', 'conditional', 'recommended'];

const VISA_CATEGORY_DEFS = [
    ['slug' => 'tourist-visa',    'name' => 'Tourist Visa',    'icon' => 'fa-umbrella-beach',  'short_description' => 'Holiday, sightseeing and short leisure visits.'],
    ['slug' => 'business-visa',   'name' => 'Business Visa',   'icon' => 'fa-briefcase',       'short_description' => 'Meetings, conferences, negotiations and corporate visits.'],
    ['slug' => 'family-visa',     'name' => 'Family Visa',     'icon' => 'fa-house-user',      'short_description' => 'Visiting relatives or family-sponsored travel.'],
    ['slug' => 'transit-visa',    'name' => 'Transit Visa',    'icon' => 'fa-plane-departure', 'short_description' => 'Airport transit and short connecting-flight stopovers.'],
    ['slug' => 'sports-visa',     'name' => 'Sports Visa',     'icon' => 'fa-trophy',          'short_description' => 'Athletes, coaches, officials and sporting delegations.'],
    ['slug' => 'medical-visa',    'name' => 'Medical Visa',    'icon' => 'fa-house-medical',   'short_description' => 'Medical treatment, consultation and accompanying attendants.'],
    ['slug' => 'crew-visa',       'name' => 'Crew Visa',       'icon' => 'fa-ship',            'short_description' => 'Airline and maritime crew requirements.'],
    ['slug' => 'visa-extension',  'name' => 'Visa Extension',  'icon' => 'fa-clock-rotate-left', 'short_description' => 'Extending an existing visa where the destination permits it.'],
];

const VISA_DEFAULT_PROCESS_STEPS = [
    ['title' => 'Check Eligibility', 'description' => 'Determine the appropriate visa category for your purpose of travel.'],
    ['title' => 'Prepare Documents', 'description' => 'Collect the country- and visa-specific documents required.'],
    ['title' => 'Complete Application', 'description' => 'Submit the appropriate online or offline application.'],
    ['title' => 'Pay Visa Fee', 'description' => 'Pay the applicable government and/or application fees.'],
    ['title' => 'Biometrics / Interview', 'description' => 'Complete biometrics or an interview where applicable.'],
    ['title' => 'Application Processing', 'description' => 'Monitor your application status while the authority processes it.'],
    ['title' => 'Visa Decision', 'description' => 'Receive the final decision from the relevant immigration authority.'],
    ['title' => 'Travel', 'description' => "Review your visa conditions carefully before travelling."],
];

function visa_content_db(): PDO
{
    static $migrated = false;
    $pdo = enquiry_db();
    if ($migrated) {
        return $pdo;
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS countries (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        official_name TEXT,
        iso2 TEXT,
        iso3 TEXT,
        slug TEXT UNIQUE NOT NULL,
        capital TEXT,
        region TEXT,
        sub_region TEXT,
        currency TEXT,
        currency_code TEXT,
        flag TEXT,
        image_path TEXT,
        popularity INTEGER NOT NULL DEFAULT 0,
        is_active INTEGER NOT NULL DEFAULT 1,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS visa_categories (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        slug TEXT UNIQUE NOT NULL,
        icon TEXT,
        short_description TEXT,
        default_process_steps_json TEXT,
        sort_order INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS country_visa_pages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        country_id INTEGER NOT NULL REFERENCES countries(id) ON DELETE CASCADE,
        visa_category_id INTEGER NOT NULL REFERENCES visa_categories(id) ON DELETE CASCADE,
        page_slug TEXT UNIQUE NOT NULL,
        status TEXT NOT NULL DEFAULT 'draft',

        official_visa_name TEXT,
        visa_subclass_code TEXT,
        intro_html TEXT,

        -- Quick Info card: leave NULL to render the honest fallback copy,
        -- never invent a value.
        typical_stay TEXT,
        entry_type TEXT,
        processing_time_text TEXT,
        validity_text TEXT,
        application_method TEXT,
        interview_required TEXT,
        biometric_required TEXT,
        government_fee_text TEXT,
        application_centre TEXT,
        authority_name TEXT,
        authority_url TEXT,

        eligibility_html TEXT,
        indian_applicant_html TEXT,

        seo_title TEXT,
        meta_description TEXT,
        og_title TEXT,
        og_description TEXT,
        canonical_override TEXT,

        last_reviewed_date TEXT,
        reviewed_by TEXT,

        -- Architecture audit Phase 4: who originally researched/authored
        -- this record, distinct from reviewed_by (who most recently
        -- reviewed/approved it). Nullable -- existing rows have no author
        -- of record and this never backfills a guessed name onto them.
        author_name TEXT,

        -- Phase 1B governance: research-confidence status (see
        -- VISA_CONTENT_STATUSES) and structured requirement signals, distinct
        -- from the free-text interview_required/biometric_required columns.
        content_status TEXT NOT NULL DEFAULT 'generic',
        biometric_status TEXT,
        interview_status TEXT,

        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL,
        UNIQUE(country_id, visa_category_id)
    )");
    visa_content_db_add_column_if_missing($pdo, 'country_visa_pages', 'content_status', "TEXT NOT NULL DEFAULT 'generic'");
    visa_content_db_add_column_if_missing($pdo, 'country_visa_pages', 'biometric_status', 'TEXT');
    visa_content_db_add_column_if_missing($pdo, 'country_visa_pages', 'interview_status', 'TEXT');
    visa_content_db_add_column_if_missing($pdo, 'country_visa_pages', 'author_name', 'TEXT');

    // Architecture audit Phase 4: lightweight append-only audit trail for
    // the two governance fields that actually matter for compliance --
    // publication status and research-confidence status -- covering both
    // write paths into country_visa_pages (the bulk research-seed upgrade
    // path in visa_seed_page_upgrade(), and the human CMS edit path in
    // admin/visa-page-edit.php). Deliberately NOT a full field-by-field
    // diff of every column: that's a much larger undertaking for real
    // value-added later, not a reason to skip recording the one thing an
    // auditor or a future admin actually asks first -- "when did this
    // page's status last change, and who changed it?"
    $pdo->exec("CREATE TABLE IF NOT EXISTS country_visa_page_revisions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        country_visa_page_id INTEGER NOT NULL REFERENCES country_visa_pages(id) ON DELETE CASCADE,
        changed_at TEXT NOT NULL,
        changed_by TEXT,
        source TEXT NOT NULL,
        old_status TEXT,
        new_status TEXT,
        old_content_status TEXT,
        new_content_status TEXT
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS visa_documents (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        country_visa_page_id INTEGER NOT NULL REFERENCES country_visa_pages(id) ON DELETE CASCADE,
        category TEXT NOT NULL,
        label TEXT NOT NULL,
        sort_order INTEGER NOT NULL DEFAULT 0,
        requirement_level TEXT NOT NULL DEFAULT 'mandatory',
        -- Original/Copy + copy-count indicators (approved premium PDF
        -- checklist generator spec, section 5). Nullable and unset for
        -- the large majority of documents that haven't had this specific
        -- detail researched yet -- the UI only ever shows a badge when a
        -- real value is present here, never a fabricated default.
        copy_requirement TEXT,
        number_of_copies INTEGER
    )");
    visa_content_db_add_column_if_missing($pdo, 'visa_documents', 'requirement_level', "TEXT NOT NULL DEFAULT 'mandatory'");
    visa_content_db_add_column_if_missing($pdo, 'visa_documents', 'copy_requirement', 'TEXT');
    visa_content_db_add_column_if_missing($pdo, 'visa_documents', 'number_of_copies', 'INTEGER');

    $pdo->exec("CREATE TABLE IF NOT EXISTS visa_process_steps (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        country_visa_page_id INTEGER NOT NULL REFERENCES country_visa_pages(id) ON DELETE CASCADE,
        step_number INTEGER NOT NULL,
        title TEXT NOT NULL,
        description TEXT
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS visa_faqs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        country_visa_page_id INTEGER NOT NULL REFERENCES country_visa_pages(id) ON DELETE CASCADE,
        question TEXT NOT NULL,
        answer TEXT NOT NULL,
        sort_order INTEGER NOT NULL DEFAULT 0
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS visa_fees (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        country_visa_page_id INTEGER NOT NULL REFERENCES country_visa_pages(id) ON DELETE CASCADE,
        label TEXT NOT NULL,
        amount_display TEXT NOT NULL,
        is_government INTEGER NOT NULL DEFAULT 1,
        sort_order INTEGER NOT NULL DEFAULT 0,
        currency TEXT,
        fee_notes TEXT
    )");
    visa_content_db_add_column_if_missing($pdo, 'visa_fees', 'currency', 'TEXT');
    visa_content_db_add_column_if_missing($pdo, 'visa_fees', 'fee_notes', 'TEXT');

    $pdo->exec("CREATE TABLE IF NOT EXISTS visa_sources (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        country_visa_page_id INTEGER NOT NULL REFERENCES country_visa_pages(id) ON DELETE CASCADE,
        source_authority TEXT NOT NULL,
        source_url TEXT,
        date_checked TEXT,
        date_reviewed TEXT,
        notes TEXT
    )");

    // Seed visa_categories (8 fixed purposes) if empty.
    if ((int) $pdo->query('SELECT COUNT(*) FROM visa_categories')->fetchColumn() === 0) {
        $now = gmdate('c');
        $stmt = $pdo->prepare('INSERT INTO visa_categories (name, slug, icon, short_description, default_process_steps_json, sort_order, created_at, updated_at)
            VALUES (:name, :slug, :icon, :short_description, :steps, :sort_order, :created_at, :updated_at)');
        foreach (VISA_CATEGORY_DEFS as $i => $cat) {
            $stmt->execute([
                'name' => $cat['name'],
                'slug' => $cat['slug'],
                'icon' => $cat['icon'],
                'short_description' => $cat['short_description'],
                'steps' => json_encode(VISA_DEFAULT_PROCESS_STEPS),
                'sort_order' => $i,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    // Seed countries from the existing static master list if empty — a
    // mechanical import of data already vetted in the repo, not new facts.
    if ((int) $pdo->query('SELECT COUNT(*) FROM countries')->fetchColumn() === 0) {
        global $VISA_AGENCY_COUNTRIES;
        $now = gmdate('c');
        $stmt = $pdo->prepare('INSERT INTO countries (name, official_name, iso2, iso3, slug, capital, region, sub_region, currency, currency_code, flag, image_path, popularity, is_active, created_at, updated_at)
            VALUES (:name, NULL, NULL, NULL, :slug, NULL, :region, NULL, NULL, NULL, :flag, NULL, 0, 1, :created_at, :updated_at)');
        foreach ($VISA_AGENCY_COUNTRIES as $c) {
            $stmt->execute([
                'name' => $c['name'],
                'slug' => $c['slug'],
                'region' => $c['region'],
                'flag' => $c['flag'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    require_once __DIR__ . '/visa-seed-data.php';
    foreach (visa_seed_pages_def() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch1b.php';
    foreach (visa_seed_pages_def_batch1b() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch2-business.php';
    foreach (visa_seed_pages_def_batch2_business() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch3-tierb-tourist.php';
    foreach (visa_seed_pages_def_batch3_tierb() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch7-transit.php';
    foreach (visa_seed_pages_def_batch7_transit() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch7-family.php';
    foreach (visa_seed_pages_def_batch7_family() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-sports.php';
    foreach (visa_seed_pages_def_batch_sports() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-medical.php';
    foreach (visa_seed_pages_def_batch_medical() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-crew.php';
    foreach (visa_seed_pages_def_batch_crew() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-extension.php';
    foreach (visa_seed_pages_def_batch_extension() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-tierb-business.php';
    foreach (visa_seed_pages_def_batch_tierb_business() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-tierb-family.php';
    foreach (visa_seed_pages_def_batch_tierb_family() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-tierb-sports.php';
    foreach (visa_seed_pages_def_batch_tierb_sports() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-tierb-transit.php';
    foreach (visa_seed_pages_def_batch_tierb_transit() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-tierb-crew.php';
    foreach (visa_seed_pages_def_batch_tierb_crew() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-tierb-medical.php';
    foreach (visa_seed_pages_def_batch_tierb_medical() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-tierb-extension.php';
    foreach (visa_seed_pages_def_batch_tierb_extension() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase3a-medical.php';
    foreach (visa_seed_pages_def_batch_phase3a_medical() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase3a-extension.php';
    foreach (visa_seed_pages_def_batch_phase3a_extension() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase3a-crew.php';
    foreach (visa_seed_pages_def_batch_phase3a_crew() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase3a-transit.php';
    foreach (visa_seed_pages_def_batch_phase3a_transit() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase3b-medical.php';
    foreach (visa_seed_pages_def_batch_phase3b_medical() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase3b-extension.php';
    foreach (visa_seed_pages_def_batch_phase3b_extension() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase3b-transit.php';
    foreach (visa_seed_pages_def_batch_phase3b_transit() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase4a-business.php';
    foreach (visa_seed_pages_def_batch_phase4a_business() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase4a-family.php';
    foreach (visa_seed_pages_def_batch_phase4a_family() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase4a-transit.php';
    foreach (visa_seed_pages_def_batch_phase4a_transit() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase4a-sports.php';
    foreach (visa_seed_pages_def_batch_phase4a_sports() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase4a-medical.php';
    foreach (visa_seed_pages_def_batch_phase4a_medical() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase4a-crew.php';
    foreach (visa_seed_pages_def_batch_phase4a_crew() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase4a-extension.php';
    foreach (visa_seed_pages_def_batch_phase4a_extension() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase4b-tourist.php';
    foreach (visa_seed_pages_def_batch_phase4b_tourist() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase4c-tourist.php';
    foreach (visa_seed_pages_def_batch_phase4c_tourist() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase4d-tourist.php';
    foreach (visa_seed_pages_def_batch_phase4d_tourist() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase5a-tourist.php';
    foreach (visa_seed_pages_def_batch_phase5a_tourist() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase5c-tourist.php';
    foreach (visa_seed_pages_def_batch_phase5c_tourist() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase5e-tourist.php';
    foreach (visa_seed_pages_def_batch_phase5e_tourist() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase5g-tourist.php';
    foreach (visa_seed_pages_def_batch_phase5g_tourist() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase5i-tourist.php';
    foreach (visa_seed_pages_def_batch_phase5i_tourist() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase6b-business.php';
    foreach (visa_seed_pages_def_batch_phase6b_business() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase6c-business.php';
    foreach (visa_seed_pages_def_batch_phase6c_business() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase6d-sports.php';
    foreach (visa_seed_pages_def_batch_phase6d_sports() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase6e-sports.php';
    foreach (visa_seed_pages_def_batch_phase6e_sports() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase6g-medical.php';
    foreach (visa_seed_pages_def_batch_phase6g_medical() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase6h-medical.php';
    foreach (visa_seed_pages_def_batch_phase6h_medical() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase6i-family.php';
    foreach (visa_seed_pages_def_batch_phase6i_family() as $def) {
        visa_seed_page($pdo, $def);
    }

    require_once __DIR__ . '/visa-seed-data-batch-phase6j-family.php';
    foreach (visa_seed_pages_def_batch_phase6j_family() as $def) {
        visa_seed_page($pdo, $def);
    }

    visa_seed_bulk_generic($pdo);

    $migrated = true;
    return $pdo;
}

/**
 * Bulk-generates every remaining country x visa-category combination using
 * category-level generic templates (includes/visa-bulk-generic-content.php),
 * so the full 200+ country x 8-category URL/SEO grid exists and is live.
 * Skips any combination already seeded by visa_seed_pages_def() (the small
 * hand-researched batch, which always takes precedence) or already present
 * from a prior run/admin edit. Fast-exits once every combination exists so
 * this doesn't re-scan on every request once fully seeded.
 */
function visa_seed_bulk_generic(PDO $pdo): void
{
    $countries = $pdo->query('SELECT id, name, slug, region FROM countries WHERE is_active = 1')->fetchAll(PDO::FETCH_ASSOC);
    $categories = $pdo->query('SELECT id, name, slug FROM visa_categories')->fetchAll(PDO::FETCH_ASSOC);
    $totalPossible = count($countries) * count($categories);

    $existingCount = (int) $pdo->query('SELECT COUNT(*) FROM country_visa_pages')->fetchColumn();
    if ($existingCount >= $totalPossible) {
        return; // fast exit — every combination already has a page
    }

    $existingSlugs = array_flip($pdo->query('SELECT page_slug FROM country_visa_pages')->fetchAll(PDO::FETCH_COLUMN));
    require_once __DIR__ . '/visa-bulk-generic-content.php';
    $templatesBySlug = visa_bulk_category_templates();

    $now = gmdate('c');
    $today = gmdate('Y-m-d');

    $insertPage = $pdo->prepare("INSERT INTO country_visa_pages (
        country_id, visa_category_id, page_slug, status,
        official_visa_name, intro_html,
        seo_title, meta_description, og_title, og_description,
        eligibility_html, indian_applicant_html,
        last_reviewed_date, reviewed_by, created_at, updated_at
    ) VALUES (
        :country_id, :category_id, :page_slug, 'published',
        NULL, :intro_html,
        :seo_title, :meta_description, :og_title, :og_description,
        :eligibility_html, :indian_applicant_html,
        :last_reviewed_date, :reviewed_by, :created_at, :updated_at
    )");
    $docStmt = $pdo->prepare('INSERT INTO visa_documents (country_visa_page_id, category, label, sort_order) VALUES (?, ?, ?, ?)');
    $stepStmt = $pdo->prepare('INSERT INTO visa_process_steps (country_visa_page_id, step_number, title, description) VALUES (?, ?, ?, ?)');
    $faqStmt = $pdo->prepare('INSERT INTO visa_faqs (country_visa_page_id, question, answer, sort_order) VALUES (?, ?, ?, ?)');
    $feeStmt = $pdo->prepare('INSERT INTO visa_fees (country_visa_page_id, label, amount_display, is_government, sort_order) VALUES (?, ?, ?, ?, ?)');

    // Shared hosting often enforces a much stricter max_execution_time than
    // this was tested under, and generating ~1,600 pages (~48k child rows)
    // in a single transaction on a live request risks a mid-run timeout —
    // which, worse, can leave SQLite mid-transaction. @-suppressed because
    // some hosts disable set_time_limit() entirely; that's fine, the batched
    // commits below are the real safety net either way.
    @set_time_limit(240);

    // Commit in small batches rather than one giant transaction: if a
    // timeout or error does hit partway through, only the current batch is
    // lost — already-committed pages stay, and the existing page_slug skip
    // check above means the next request simply resumes from where it left
    // off instead of redoing (or losing) all prior work.
    $batchSize = 50;
    $sinceCommit = 0;
    $pdo->beginTransaction();
    foreach ($countries as $country) {
        foreach ($categories as $category) {
            $pageSlug = visa_page_slug($country['slug'], $category['slug']);
            if (isset($existingSlugs[$pageSlug])) {
                continue;
            }
            $tpl = $templatesBySlug[$category['slug']] ?? null;
            if (!$tpl) {
                continue;
            }

            $countryName = $country['name'];
            $titleBase = "{$countryName} {$category['name']}";
            $sub = function ($s) use ($countryName, $category) {
                return str_replace(['%COUNTRY%', '%CATEGORY%'], [$countryName, $category['name']], $s);
            };

            $insertPage->execute([
                'country_id' => $country['id'],
                'category_id' => $category['id'],
                'page_slug' => $pageSlug,
                'intro_html' => $sub($tpl['intro']),
                'seo_title' => "{$titleBase} from India | Requirements, Documents &amp; Application",
                'meta_description' => "Apply for {$titleBase} from India. Check eligibility, documents, application process and visa assistance for {$countryName}.",
                'og_title' => "{$titleBase} from India — Visa Agency",
                'og_description' => "Everything Indian travellers need for the {$titleBase}: eligibility, documents and application guidance.",
                'eligibility_html' => $sub($tpl['eligibility']),
                'indian_applicant_html' => $sub($tpl['indian_applicant']),
                'last_reviewed_date' => $today,
                'reviewed_by' => 'Visa Agency Content Team',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $pageId = (int) $pdo->lastInsertId();

            foreach ($tpl['documents'] as $i => $d) {
                $docStmt->execute([$pageId, $d[0], $sub($d[1]), $i]);
            }
            foreach (VISA_DEFAULT_PROCESS_STEPS as $i => $s) {
                $stepStmt->execute([$pageId, $i + 1, $s['title'], $s['description']]);
            }
            foreach ($tpl['faqs'] as $i => $f) {
                $faqStmt->execute([$pageId, $sub($f[0]), $sub($f[1]), $i]);
            }
            $feeStmt->execute([$pageId, 'Government / Application Fee', 'Check the official immigration authority for current fees', 1, 0]);
            $feeStmt->execute([$pageId, 'Visa Agency Service Fee', 'Contact us for current pricing for this visa category', 0, 1]);

            $sinceCommit++;
            if ($sinceCommit >= $batchSize) {
                $pdo->commit();
                @set_time_limit(240);
                $pdo->beginTransaction();
                $sinceCommit = 0;
            }
        }
    }
    if ($pdo->inTransaction()) {
        $pdo->commit();
    }
}

/**
 * Generic, data-driven seeder for one country x visa-category content page.
 * Runs on every request (bootstrap-time) so pre-researched content self-installs
 * on any environment this code runs on, matching the zip-based deployment model
 * where the SQLite file itself is never committed. Idempotent — skips if the
 * page already exists (e.g. an admin has since edited it via the CMS).
 *
 * $def shape: see includes/visa-seed-data.php for the full field list per entry.
 */
function visa_seed_page(PDO $pdo, array $def): void
{
    $existing = $pdo->prepare('SELECT id, content_status FROM country_visa_pages WHERE page_slug = ?');
    $existing->execute([$def['page_slug']]);
    $existingRow = $existing->fetch(PDO::FETCH_ASSOC);

    if ($existingRow) {
        // A page already exists — almost always because visa_seed_bulk_generic()
        // created the category-generic placeholder on an earlier boot. Only
        // upgrade it in place if it is still at the bulk-generic default
        // ('generic'); anything else (researched/verified/needs-review/draft,
        // or a manual CMS edit) is left untouched so this never blindly
        // overwrites good existing data.
        if (($existingRow['content_status'] ?? 'generic') === 'generic') {
            visa_seed_page_upgrade($pdo, (int) $existingRow['id'], $def);
        }
        return;
    }

    $countryId = $pdo->prepare('SELECT id FROM countries WHERE slug = ?');
    $countryId->execute([$def['country_slug']]);
    $countryId = $countryId->fetchColumn();
    $categoryId = $pdo->prepare('SELECT id FROM visa_categories WHERE slug = ?');
    $categoryId->execute([$def['category_slug']]);
    $categoryId = $categoryId->fetchColumn();
    if (!$countryId || !$categoryId) {
        return; // countries/visa_categories not seeded yet — nothing to attach to
    }

    $now = gmdate('c');
    $today = gmdate('Y-m-d');

    if (!empty($def['country_enrich'])) {
        $ce = $def['country_enrich'];
        $pdo->prepare('UPDATE countries SET official_name = :official_name, iso2 = :iso2, iso3 = :iso3,
            capital = :capital, sub_region = :sub_region, currency = :currency,
            currency_code = :currency_code, popularity = :popularity, updated_at = :now WHERE id = :id')
            ->execute([
                'official_name' => $ce['official_name'] ?? null,
                'iso2' => $ce['iso2'] ?? null,
                'iso3' => $ce['iso3'] ?? null,
                'capital' => $ce['capital'] ?? null,
                'sub_region' => $ce['sub_region'] ?? null,
                'currency' => $ce['currency'] ?? null,
                'currency_code' => $ce['currency_code'] ?? null,
                'popularity' => $ce['popularity'] ?? 0,
                'now' => $now,
                'id' => $countryId,
            ]);
    }

    $insertPage = $pdo->prepare("INSERT INTO country_visa_pages (
        country_id, visa_category_id, page_slug, status,
        official_visa_name, visa_subclass_code, intro_html,
        typical_stay, entry_type, processing_time_text, validity_text, application_method,
        interview_required, biometric_required, government_fee_text, application_centre,
        authority_name, authority_url,
        eligibility_html, indian_applicant_html,
        seo_title, meta_description, og_title, og_description,
        content_status, biometric_status, interview_status,
        last_reviewed_date, reviewed_by, created_at, updated_at
    ) VALUES (
        :country_id, :category_id, :page_slug, 'published',
        :official_visa_name, :visa_subclass_code, :intro_html,
        :typical_stay, :entry_type, :processing_time_text, :validity_text, :application_method,
        :interview_required, :biometric_required, :government_fee_text, :application_centre,
        :authority_name, :authority_url,
        :eligibility_html, :indian_applicant_html,
        :seo_title, :meta_description, :og_title, :og_description,
        :content_status, :biometric_status, :interview_status,
        :last_reviewed_date, :reviewed_by, :created_at, :updated_at
    )");
    $def['_country_id'] = $countryId;
    $def['_category_id'] = $categoryId;
    $insertPage->execute(visa_seed_page_params($def, $today, $now));
    $pageId = (int) $pdo->lastInsertId();

    visa_seed_page_children($pdo, $pageId, $def, $today);
}

/** Shared param-builder for both the first-insert and in-place-upgrade paths. */
function visa_seed_page_params(array $def, string $today, string $now): array
{
    return [
        'country_id' => $def['_country_id'] ?? null,
        'category_id' => $def['_category_id'] ?? null,
        'page_slug' => $def['page_slug'],
        'official_visa_name' => $def['official_visa_name'],
        'visa_subclass_code' => $def['visa_subclass_code'] ?? null,
        'intro_html' => $def['intro_html'],
        'typical_stay' => $def['typical_stay'] ?? null,
        'entry_type' => $def['entry_type'] ?? null,
        'processing_time_text' => $def['processing_time_text'] ?? null,
        'validity_text' => $def['validity_text'] ?? null,
        'application_method' => $def['application_method'] ?? null,
        'interview_required' => $def['interview_required'] ?? null,
        'biometric_required' => $def['biometric_required'] ?? null,
        'government_fee_text' => $def['government_fee_text'] ?? null,
        'application_centre' => $def['application_centre'] ?? null,
        'authority_name' => $def['authority_name'] ?? null,
        'authority_url' => $def['authority_url'] ?? null,
        'eligibility_html' => $def['eligibility_html'] ?? null,
        'indian_applicant_html' => $def['indian_applicant_html'] ?? null,
        'seo_title' => $def['seo_title'] ?? null,
        'meta_description' => $def['meta_description'] ?? null,
        'og_title' => $def['og_title'] ?? null,
        'og_description' => $def['og_description'] ?? null,
        'content_status' => $def['content_status'] ?? 'researched',
        'biometric_status' => $def['biometric_status'] ?? null,
        'interview_status' => $def['interview_status'] ?? null,
        'last_reviewed_date' => $today,
        'reviewed_by' => 'Visa Agency Content Team',
        'created_at' => $now,
        'updated_at' => $now,
    ];
}

/** Inserts/replaces the document/step/faq/fee/source child rows for a page. */
function visa_seed_page_children(PDO $pdo, int $pageId, array $def, string $today): void
{
    $docStmt = $pdo->prepare('INSERT INTO visa_documents (country_visa_page_id, category, label, sort_order, requirement_level) VALUES (?, ?, ?, ?, ?)');
    foreach ($def['documents'] as $i => $d) {
        $docStmt->execute([$pageId, $d[0], $d[1], $i, $d[2] ?? 'mandatory']);
    }

    $stepStmt = $pdo->prepare('INSERT INTO visa_process_steps (country_visa_page_id, step_number, title, description) VALUES (?, ?, ?, ?)');
    foreach ($def['steps'] as $i => $s) {
        $stepStmt->execute([$pageId, $i + 1, $s[0], $s[1]]);
    }

    $faqStmt = $pdo->prepare('INSERT INTO visa_faqs (country_visa_page_id, question, answer, sort_order) VALUES (?, ?, ?, ?)');
    foreach ($def['faqs'] as $i => $f) {
        $faqStmt->execute([$pageId, $f[0], $f[1], $i]);
    }

    $feeStmt = $pdo->prepare('INSERT INTO visa_fees (country_visa_page_id, label, amount_display, is_government, sort_order, currency, fee_notes) VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ($def['fees'] as $i => $fee) {
        $feeStmt->execute([$pageId, $fee[0], $fee[1], $fee[2], $i, $fee[3] ?? null, $fee[4] ?? null]);
    }

    if (!empty($def['source'])) {
        $pdo->prepare('INSERT INTO visa_sources (country_visa_page_id, source_authority, source_url, date_checked, date_reviewed, notes) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([
                $pageId,
                $def['source']['authority'],
                $def['source']['url'],
                $today,
                $today,
                $def['source']['notes'] ?? '',
            ]);
    }
}

/**
 * Upgrades an existing bulk-generic page row in place with researched
 * content from $def, replacing its generic child rows. Only ever called
 * when the existing row's content_status is still 'generic' (checked by the
 * caller), so a page that has already been researched/verified/flagged
 * needs-review, or hand-edited in the CMS, is never touched here.
 */
function visa_seed_page_upgrade(PDO $pdo, int $pageId, array $def): void
{
    $now = gmdate('c');
    $today = gmdate('Y-m-d');

    $beforeStmt = $pdo->prepare('SELECT status, content_status FROM country_visa_pages WHERE id = ?');
    $beforeStmt->execute([$pageId]);
    $before = $beforeStmt->fetch(PDO::FETCH_ASSOC);

    $params = visa_seed_page_params($def, $today, $now);
    unset($params['country_id'], $params['category_id'], $params['page_slug'], $params['created_at']);
    $params['id'] = $pageId;

    $pdo->prepare("UPDATE country_visa_pages SET
        official_visa_name = :official_visa_name, visa_subclass_code = :visa_subclass_code, intro_html = :intro_html,
        typical_stay = :typical_stay, entry_type = :entry_type, processing_time_text = :processing_time_text,
        validity_text = :validity_text, application_method = :application_method,
        interview_required = :interview_required, biometric_required = :biometric_required,
        government_fee_text = :government_fee_text, application_centre = :application_centre,
        authority_name = :authority_name, authority_url = :authority_url,
        eligibility_html = :eligibility_html, indian_applicant_html = :indian_applicant_html,
        seo_title = :seo_title, meta_description = :meta_description, og_title = :og_title, og_description = :og_description,
        content_status = :content_status, biometric_status = :biometric_status, interview_status = :interview_status,
        last_reviewed_date = :last_reviewed_date, reviewed_by = :reviewed_by, updated_at = :updated_at
        WHERE id = :id")
        ->execute($params);

    if ($before) {
        visa_content_db_log_revision(
            $pdo,
            $pageId,
            'bulk_seed',
            $params['reviewed_by'] ?? null,
            $before['status'],
            $before['status'], // this path never changes the publication-gate status
            $before['content_status'],
            $params['content_status']
        );
    }

    foreach (['visa_documents', 'visa_process_steps', 'visa_faqs', 'visa_fees', 'visa_sources'] as $childTable) {
        $pdo->prepare("DELETE FROM {$childTable} WHERE country_visa_page_id = ?")->execute([$pageId]);
    }

    visa_seed_page_children($pdo, $pageId, $def, $today);
}

function visa_content_db_add_column_if_missing(PDO $pdo, string $table, string $column, string $definition): void
{
    $cols = $pdo->query("PRAGMA table_info({$table})")->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array($column, $cols, true)) {
        $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
    }
}

/**
 * Records one row in the Phase 4 audit trail, but only when something
 * governance-relevant actually changed (both old values null, e.g. the
 * very first insert of a brand-new page, is not logged as a "change").
 * $source is 'admin_edit' (admin/visa-page-edit.php) or 'bulk_seed'
 * (visa_seed_page_upgrade()) so a reviewer can tell a human edit from an
 * automated research-batch upgrade at a glance.
 */
function visa_content_db_log_revision(
    PDO $pdo,
    int $pageId,
    string $source,
    ?string $changedBy,
    ?string $oldStatus,
    ?string $newStatus,
    ?string $oldContentStatus,
    ?string $newContentStatus,
    bool $force = false
): void {
    // $force is used for admin_edit: every explicit Save by a human is a
    // real governance event worth recording even when status/content_status
    // didn't move (e.g. a fee or document text edit) -- unlike bulk_seed,
    // which reruns on every boot and would otherwise log a no-op row for
    // every one of the hundreds of already-researched pages on every request.
    if (!$force && $oldStatus === $newStatus && $oldContentStatus === $newContentStatus) {
        return;
    }
    $pdo->prepare('INSERT INTO country_visa_page_revisions
        (country_visa_page_id, changed_at, changed_by, source, old_status, new_status, old_content_status, new_content_status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$pageId, gmdate('c'), $changedBy, $source, $oldStatus, $newStatus, $oldContentStatus, $newContentStatus]);
}

function visa_country_url(string $countrySlug): string
{
    return 'countries/' . $countrySlug;
}

function visa_country_page_url(string $pageSlug): string
{
    return 'countries/' . $pageSlug;
}

function visa_page_slug(string $countrySlug, string $categorySlug): string
{
    return $countrySlug . '-' . $categorySlug;
}

/**
 * Canonical URL for a country x visa-category page, e.g. /japan/tourist-visa
 * -- served by visa-category-page.php, not the retired /countries/{slug}
 * system that visa_country_page_url() still builds for (that one always
 * 301-redirects to the /country-{slug} hub, see countries.php).
 */
function visa_category_page_url(string $countrySlug, string $categorySlug): string
{
    return '/' . $countrySlug . '/' . $categorySlug;
}

/**
 * Confirms a country x visa-category route actually exists (published) before
 * returning anything -- callers must treat a null return as "no route", not
 * silently fall back to a country-hub anchor link.
 */
function visa_resolve_category_route(PDO $pdo, string $countrySlug, string $categorySlug): ?array
{
    $stmt = $pdo->prepare("SELECT c.name AS country_name, vc.name AS category_name
        FROM country_visa_pages cvp
        JOIN countries c ON c.id = cvp.country_id
        JOIN visa_categories vc ON vc.id = cvp.visa_category_id
        WHERE c.slug = ? AND vc.slug = ? AND c.is_active = 1 AND cvp.status = 'published'");
    $stmt->execute([$countrySlug, $categorySlug]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }
    return [
        'url' => visa_category_page_url($countrySlug, $categorySlug),
        'country_name' => $row['country_name'],
        'category_name' => $row['category_name'],
    ];
}

function visa_page_status_class(string $status): string
{
    return 'status-' . str_replace('_', '-', $status);
}

function visa_page_status_label(string $status): string
{
    return VISA_PAGE_STATUS_LABELS[$status] ?? ucfirst($status);
}

/** Renders the honest "not invented" fallback used across quick-info fields. */
function visa_field_or_fallback(?string $value, string $fallback = 'Varies by visa subclass/profile.'): string
{
    $value = trim((string) $value);
    return $value !== '' ? $value : $fallback;
}

/**
 * Derives the Quick Info card's displayed Interview/Biometric value from the
 * structured status column (VISA_REQUIREMENT_STATUSES), never from the
 * free-text column alone — fixing the governance gap the Phase 1C audit
 * found on malaysia-transit-visa, where biometric_status/interview_status
 * were correctly 'unknown' but the free-text biometric_required/
 * interview_required columns still read "Not required" (left over from a
 * generator default) and that free text, not the structured status, was
 * what the template actually rendered.
 *
 * Deliberately narrow: only overrides the free text when status is
 * 'unknown' AND that free text is itself an unhedged "Required"/"Not
 * required" claim (the actual defect pattern). The other 20 'unknown'
 * records in the DB already carry an honestly-hedged free-text explanation
 * ("Requirement not confirmed via research available here — check current
 * guidance with ..."), which is more specific and useful than a generic
 * fallback and must not be clobbered by this fix.
 *
 * Returns null (render nothing) only when there is truly nothing to show
 * and no status to fall back on — preserving today's behaviour for the
 * 1,474 generic-status pages, which never populate these columns and are
 * out of scope for this remediation phase.
 */
function visa_requirement_display(?string $status, ?string $freeText): ?string
{
    $freeText = trim((string) $freeText);
    $unhedgedClaim = $freeText !== '' && preg_match('/^(not required|required)\.?$/i', $freeText) === 1;

    if ($status === 'unknown') {
        if ($freeText === '' || $unhedgedClaim) {
            return 'Confirm with the relevant authority';
        }
        return $freeText; // already an honest, appropriately-hedged explanation
    }

    if (in_array($status, ['required', 'not_required', 'conditional'], true)) {
        if ($freeText !== '') {
            return $freeText;
        }
        return match ($status) {
            'required' => 'Required',
            'not_required' => 'Not required',
            default => 'Conditional — check current guidance',
        };
    }

    // No structured status recorded (NULL) -- generic-page behaviour, unchanged.
    return $freeText !== '' ? $freeText : null;
}

/**
 * Phase 5F: resolves a safe, database-sourced title override for a
 * country's primary (tourist-visa) page, for <title>/og:title/twitter:title
 * rendering in includes/head-meta.php. This is a fail-closed lookup: any
 * failure at all -- no active country row, no published tourist-visa row,
 * content_status still 'generic', a missing/empty field, a field over the
 * safe length, or even an unexpected database error -- returns null, and
 * the caller must keep using its existing hardcoded title. This function
 * never writes to the database.
 *
 * seo_title and og_title are validated independently via
 * visa_safe_db_title_text(): an overlength or missing og_title does not
 * disqualify a valid seo_title, and vice versa. Returns null only when
 * BOTH are unusable, so the caller can tell "nothing to override" apart
 * from "override one field, keep the other's existing fallback."
 *
 * Deliberately scoped to content_status = 'researched' only, NOT
 * 'verified' -- 'verified' is reserved, across this whole project, for
 * exactly five pre-existing anchor records (Australia, UK, USA, Canada,
 * New Zealand), which must keep their current rendered title untouched.
 * Their og_title happens to already be a short, independently-authored
 * value from an earlier phase (40-49 visible characters) even though
 * their seo_title is long (70-77) -- so with 'verified' accepted here,
 * independent per-field validation would correctly pass their og_title
 * while their seo_title correctly keeps failing on length, changing
 * og:title/twitter:title alone and leaving <title> as the old fallback.
 * That is a partial change to "their current rendered title," which
 * conflicts with the explicit requirement to leave these five records'
 * rendered output fully alone. Excluding 'verified' here costs nothing
 * today (those five rows are the only 'verified' rows in the database)
 * and fully protects them on every field; it does not generalize to any
 * future verified record without a separate, explicit decision.
 *
 * The returned strings are canonical PLAIN TEXT (HTML entities already
 * decoded) -- see visa_safe_db_title_text() for why. The caller is
 * responsible for escaping exactly once at the point it echoes them.
 */
function visa_resolve_primary_seo_title(string $countrySlug): ?array
{
    try {
        $pdo = visa_content_db();
        $stmt = $pdo->prepare(
            "SELECT cvp.seo_title, cvp.og_title
             FROM country_visa_pages cvp
             JOIN countries co ON co.id = cvp.country_id
             JOIN visa_categories vc ON vc.id = cvp.visa_category_id
             WHERE co.slug = :slug
               AND co.is_active = 1
               AND vc.slug = 'tourist-visa'
               AND cvp.status = 'published'
               AND cvp.content_status = 'researched'
             LIMIT 1"
        );
        $stmt->execute([':slug' => $countrySlug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return null; // fail closed: any DB error means "use the hardcoded title"
    }

    if (!$row) {
        return null;
    }

    $seoTitle = visa_safe_db_title_text($row['seo_title'] ?? null);
    $ogTitle = visa_safe_db_title_text($row['og_title'] ?? null);

    if ($seoTitle === null && $ogTitle === null) {
        return null;
    }

    return ['seo_title' => $seoTitle, 'og_title' => $ogTitle];
}

/**
 * Validates one database-sourced title field for safe head-of-page
 * rendering: non-empty and at most $maxVisibleChars VISIBLE characters.
 *
 * Length is measured after decoding any HTML entities already present in
 * the stored value, not by counting the raw string -- existing
 * seo_title/og_title values are an inconsistent mix of already-encoded
 * fragments (e.g. "Requirements &amp; Application", left over from how
 * some research batches authored their seed data) and raw, unescaped
 * characters (bare &, raw "). Counting the raw spelling would both
 * overcount an encoded ampersand as 5 characters instead of 1, and let
 * length past the real visible limit. Decoding first normalizes both
 * cases to the same plain text before measuring.
 *
 * Returns that decoded plain text (never pre-escaped -- the caller must
 * run it through htmlspecialchars() exactly once before echoing it), or
 * null if the field is missing, empty, or too long.
 */
function visa_safe_db_title_text(?string $raw, int $maxVisibleChars = 65): ?string
{
    if ($raw === null) {
        return null;
    }

    $plain = trim(html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($plain === '') {
        return null;
    }

    if (function_exists('mb_strlen')) {
        $length = mb_strlen($plain, 'UTF-8');
    } else {
        // Explicit UTF-8 code-point count, tested against mb_strlen across
        // ASCII, accented Latin, CJK and 4-byte emoji before being relied
        // on here -- never silently falls back to byte-length, which would
        // undercount a multi-byte character (e.g. Curaçao's "ç") as more
        // than one byte and wrongly let an overlong title through.
        $length = 0;
        $byteLen = strlen($plain);
        for ($i = 0; $i < $byteLen; $length++) {
            $byte = ord($plain[$i]);
            if ($byte < 0x80) {
                $i += 1;
            } elseif (($byte & 0xE0) === 0xC0) {
                $i += 2;
            } elseif (($byte & 0xF0) === 0xE0) {
                $i += 3;
            } elseif (($byte & 0xF8) === 0xF0) {
                $i += 4;
            } else {
                $i += 1; // malformed byte -- advance defensively, don't loop forever
            }
        }
    }

    if ($length > $maxVisibleChars) {
        return null;
    }

    return $plain;
}
