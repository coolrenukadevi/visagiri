<?php
/**
 * My Profile -- rebuilt as the 7-tab layout from the "Premium Customer
 * Profile Management System" brief. Tabs 1-4 and 6 (Personal
 * Information, Contact Details, Passport & Travel Identity, Professional
 * Details, Travel Preferences) are fully real. Travel Preferences links
 * "Preferred Destinations" directly to the real Saved Countries list
 * rather than a separate freeform field. Tabs 5 and 7 (Family &
 * Additional Travellers, Security & Privacy) are each a separate
 * subsystem with no backend yet -- shown as "Coming Soon" panels, same
 * discipline as the sidebar's own Soon items, rather than fake forms
 * that don't save anywhere.
 *
 * Profile completion and verification badges are computed from real
 * columns only (full_name/nationality/country_of_residence/current_city,
 * email_verified_at, passport_number/passport_expiry_date) -- never a
 * fabricated percentage.
 */
require_once __DIR__ . '/includes/enquiry-db.php';
require_once __DIR__ . '/includes/visa-content-db.php';
require_once __DIR__ . '/includes/customer-saved-countries-db.php';
require_once __DIR__ . '/includes/customer-travellers-db.php';

$CP_PAGE_TITLE = 'My Profile';
$CP_ACTIVE_NAV = 'profile';
$CP_BREADCRUMB = [['label' => 'My Profile']];
require_once __DIR__ . '/includes/customer-portal-top.php';

$c = $cpCustomer;
$customerId = (int) $c['id'];

function cp_val(array $c, string $key): string
{
    return htmlspecialchars((string) ($c[$key] ?? ''));
}
function cp_selected($current, $option): string
{
    return ((string) $current === (string) $option) ? 'selected' : '';
}

$countries = $pdo->query('SELECT name FROM countries ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
$visaCategoryOptions = $pdo->query('SELECT name FROM visa_categories ORDER BY sort_order, name')->fetchAll(PDO::FETCH_COLUMN);
customer_saved_countries_db();
$savedCountriesForPrefs = customer_saved_countries_list($pdo, $customerId);

customer_travellers_db();
$travellers = customer_travellers_list($pdo, $customerId);

$knownDevices = customer_known_devices_list($pdo, $customerId);

$appPlaceholders = implode(',', array_fill(0, count(CRM_APPLICATION_STAGE_STATUSES), '?'));
$applicationCountStmt = $pdo->prepare("SELECT COUNT(*) FROM enquiries WHERE customer_id = ? AND status IN ($appPlaceholders)");
$applicationCountStmt->execute(array_merge([$customerId], CRM_APPLICATION_STAGE_STATUSES));
$applicationCount = (int) $applicationCountStmt->fetchColumn();

// Profile completion: only the 3 sections with a real, checkable
// definition count toward it -- Professional Details and Travel
// Preferences are real but everything in them is optional, so there's
// no "incomplete" state to score; they're excluded entirely rather
// than silently scored as "incomplete" (that would just be a
// different kind of fabrication).
$personalComplete = $c['full_name'] && $c['nationality'] && $c['country_of_residence'] && $c['current_city'];
$contactVerified = (bool) $c['email_verified_at'];
$passportComplete = $c['passport_number'] && $c['passport_expiry_date'];
$completeCount = (int) $personalComplete + (int) $contactVerified + (int) $passportComplete;

$suggestions = [];
if (!$contactVerified) $suggestions[] = 'Verify your email address.';
if (!$personalComplete) $suggestions[] = 'Complete your personal information (nationality, country of residence, city).';
if (!$passportComplete) $suggestions[] = 'Add your passport details.';
if ($passportComplete) {
    $daysLeft = (int) (new DateTimeImmutable('today'))->diff(new DateTimeImmutable($c['passport_expiry_date']))->format('%r%a');
    if ($daysLeft < 365) $suggestions[] = 'Check your passport expiry date is still current.';
}

$hasPendingEmail = (bool) $c['pending_email'];
?>
<div class="cp-page-head">
    <div>
        <h1>My Profile</h1>
        <p>Your identity, passport and contact details for faster visa processing.</p>
    </div>
</div>

<div class="cp-card">
    <div class="cp-profile-summary">
        <?php if ($c['profile_photo']): ?>
        <img class="cp-profile-summary-avatar" src="customer-avatar.php?v=<?php echo time(); ?>" alt="">
        <?php else: ?>
        <div class="cp-profile-summary-avatar cp-avatar-placeholder" style="display:flex;align-items:center;justify-content:center;"><?php echo htmlspecialchars(strtoupper(substr($c['full_name'], 0, 1))); ?></div>
        <?php endif; ?>
        <div class="cp-profile-summary-meta">
            <div class="cp-profile-summary-name"><?php echo cp_val($c, 'full_name'); ?></div>
            <div class="cp-profile-summary-ref">Customer ID: <?php echo cp_val($c, 'customer_ref'); ?> &middot; Registered <?php echo htmlspecialchars(gmdate('d M Y', strtotime($c['created_at']))); ?></div>
            <div class="cp-profile-summary-row">
                <span><i class="fa-solid fa-envelope"></i> <strong><?php echo cp_val($c, 'email'); ?></strong>
                    <?php if ($contactVerified): ?><span class="cp-verify-badge is-verified"><i class="fa-solid fa-check"></i> Verified</span><?php else: ?><span class="cp-verify-badge is-pending"><i class="fa-solid fa-clock"></i> Pending</span><?php endif; ?>
                </span>
                <span><i class="fa-solid fa-phone"></i> <strong><?php echo cp_val($c, 'country_code'); ?> <?php echo cp_val($c, 'mobile'); ?></strong></span>
                <span><i class="fa-solid fa-circle-check"></i> Account: <strong style="text-transform:capitalize;"><?php echo str_replace('_', ' ', cp_val($c, 'status')); ?></strong></span>
            </div>
        </div>
        <div class="cp-profile-summary-indicators">
            <div class="cp-indicator-pill"><div class="cp-indicator-value"><?php echo $contactVerified ? 'Yes' : 'No'; ?></div><div class="cp-indicator-label">Contact Verified</div></div>
            <div class="cp-indicator-pill"><div class="cp-indicator-value"><?php echo $passportComplete ? 'Added' : '&mdash;'; ?></div><div class="cp-indicator-label">Passport Info</div></div>
            <div class="cp-indicator-pill"><div class="cp-indicator-value"><?php echo count($travellers); ?></div><div class="cp-indicator-label">Travellers</div></div>
            <div class="cp-indicator-pill"><div class="cp-indicator-value"><?php echo $applicationCount; ?></div><div class="cp-indicator-label">Applications</div></div>
            <div class="cp-indicator-pill"><div class="cp-indicator-value"><?php echo $completeCount; ?>/3</div><div class="cp-indicator-label">Profile Complete</div></div>
        </div>
    </div>
    <?php if ($suggestions): ?>
    <div style="margin-top:18px;padding-top:16px;border-top:1px solid var(--border);">
        <div style="font-size:11.5px;font-weight:700;color:var(--header);margin-bottom:6px;">To complete your profile:</div>
        <ul style="margin:0;padding-left:18px;font-size:12px;color:var(--text);line-height:1.8;">
            <?php foreach ($suggestions as $s): ?><li><?php echo htmlspecialchars($s); ?></li><?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
</div>

<div class="cp-split-layout cp-split-layout-profile">
<div>
<div class="cp-card">
    <div class="cp-tabs" role="tablist">
        <button type="button" class="cp-tab-btn is-active" data-tab="personal">Personal Information</button>
        <button type="button" class="cp-tab-btn" data-tab="contact">Contact Details</button>
        <button type="button" class="cp-tab-btn" data-tab="passport">Passport & Travel Identity</button>
        <button type="button" class="cp-tab-btn" data-tab="professional">Professional Details</button>
        <button type="button" class="cp-tab-btn" data-tab="travellers">Family & Travellers</button>
        <button type="button" class="cp-tab-btn" data-tab="preferences">Travel Preferences</button>
        <button type="button" class="cp-tab-btn" data-tab="security">Security & Privacy</button>
    </div>

    <div class="cp-form-banner" id="profileBanner"></div>

    <!-- TAB 1: Personal Information -->
    <div class="cp-tab-panel is-active" data-panel="personal">
        <div class="cp-profile-section-sub">Your full legal name should match your passport or other identity documents exactly, as it will be used on visa applications.</div>
        <form id="personalForm" method="post">
            <div class="cp-form-grid">
                <div class="cp-form-group is-wide">
                    <label class="cp-form-label">Full Legal Name</label>
                    <input type="text" name="full_name" class="cp-form-input" value="<?php echo cp_val($c, 'full_name'); ?>" required>
                    <div class="cp-form-error-text" data-error-for="full_name"></div>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Nationality</label>
                    <select name="nationality" class="cp-form-input">
                        <option value="">Select nationality</option>
                        <?php foreach ($countries as $country): ?><option value="<?php echo htmlspecialchars($country); ?>" <?php echo cp_selected($c['nationality'], $country); ?>><?php echo htmlspecialchars($country); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Country of Residence</label>
                    <select name="country_of_residence" class="cp-form-input">
                        <option value="">Select country</option>
                        <?php foreach ($countries as $country): ?><option value="<?php echo htmlspecialchars($country); ?>" <?php echo cp_selected($c['country_of_residence'], $country); ?>><?php echo htmlspecialchars($country); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Current City</label>
                    <input type="text" name="current_city" class="cp-form-input" value="<?php echo cp_val($c, 'current_city'); ?>">
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">State / Province <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="state_province" class="cp-form-input" value="<?php echo cp_val($c, 'state_province'); ?>">
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Date of Birth <span class="cp-form-optional">(optional)</span></label>
                    <input type="date" name="date_of_birth" class="cp-form-input" value="<?php echo cp_val($c, 'date_of_birth'); ?>">
                    <div class="cp-form-error-text" data-error-for="date_of_birth"></div>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Gender <span class="cp-form-optional">(optional)</span></label>
                    <select name="gender" class="cp-form-input">
                        <option value="">Prefer not to say</option>
                        <option value="Male" <?php echo cp_selected($c['gender'], 'Male'); ?>>Male</option>
                        <option value="Female" <?php echo cp_selected($c['gender'], 'Female'); ?>>Female</option>
                        <option value="Other" <?php echo cp_selected($c['gender'], 'Other'); ?>>Other</option>
                    </select>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Postal / PIN Code <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="postal_code" class="cp-form-input" value="<?php echo cp_val($c, 'postal_code'); ?>">
                </div>
                <div class="cp-form-group is-wide">
                    <label class="cp-form-label">Residential Address <span class="cp-form-optional">(optional)</span></label>
                    <textarea name="residential_address" class="cp-form-input" rows="2"><?php echo cp_val($c, 'residential_address'); ?></textarea>
                </div>
            </div>
            <div class="cp-form-actions">
                <button type="submit" class="cp-btn cp-btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
                <button type="reset" class="cp-btn cp-btn-secondary">Cancel</button>
                <span class="cp-form-hint">Last updated <?php echo htmlspecialchars(gmdate('d M Y, g:i A', strtotime($c['updated_at']))); ?></span>
            </div>
        </form>

        <div style="margin:22px 0 16px;border-top:1px solid var(--border);"></div>
        <div class="cp-profile-section-title" style="font-size:14px;">Profile Photo</div>
        <div class="cp-avatar-upload" style="margin-top:10px;">
            <?php if ($c['profile_photo']): ?>
            <img id="avatarPreview" src="customer-avatar.php?v=<?php echo time(); ?>" alt="Profile photo">
            <?php else: ?>
            <div class="cp-avatar-placeholder" id="avatarPreviewPlaceholder"><?php echo htmlspecialchars(strtoupper(substr($c['full_name'], 0, 1))); ?></div>
            <img id="avatarPreview" src="" alt="Profile photo" style="display:none;">
            <?php endif; ?>
            <div class="cp-avatar-upload-actions">
                <form id="avatarForm" method="post" enctype="multipart/form-data">
                    <input type="file" name="photo" id="avatarInput" accept=".jpg,.jpeg,.png" style="font-size:12.5px;">
                </form>
                <button type="button" id="avatarSaveBtn" class="cp-btn cp-btn-primary" style="align-self:flex-start;" disabled><i class="fa-solid fa-cloud-arrow-up"></i> Upload Photo</button>
            </div>
        </div>
    </div>

    <!-- TAB 2: Contact Details -->
    <div class="cp-tab-panel" data-panel="contact">
        <div class="cp-profile-section-title" style="font-size:14px;">Primary Email</div>
        <div class="cp-profile-section-sub">Your login email stays fixed until a new one is confirmed by clicking the link we send it.</div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:10px;">
            <div class="cp-form-input" style="background:var(--bg);color:var(--text);min-width:240px;"><?php echo cp_val($c, 'email'); ?> <?php if ($contactVerified): ?><span class="cp-verify-badge is-verified" style="margin-left:6px;">Verified</span><?php else: ?><span class="cp-verify-badge is-pending" style="margin-left:6px;">Pending</span><?php endif; ?></div>
        </div>
        <?php if ($hasPendingEmail): ?>
        <div class="cp-form-banner is-error" style="display:block;">Confirmation pending for <strong><?php echo cp_val($c, 'pending_email'); ?></strong> &mdash; check that inbox for the confirmation link. Your login email won't change until it's clicked.</div>
        <?php endif; ?>
        <form id="emailChangeForm" method="post" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin-bottom:22px;">
            <div class="cp-form-group" style="flex:1;min-width:220px;">
                <label class="cp-form-label">Change Email To</label>
                <input type="text" name="new_email" class="cp-form-input" placeholder="new.email@example.com">
                <div class="cp-form-error-text" data-error-for="new_email"></div>
            </div>
            <button type="submit" class="cp-btn cp-btn-secondary" id="emailChangeBtn"><i class="fa-solid fa-paper-plane"></i> Send Confirmation Link</button>
        </form>

        <div style="border-top:1px solid var(--border);padding-top:18px;">
        <form id="contactForm" method="post">
            <div class="cp-form-grid">
                <div class="cp-form-group">
                    <label class="cp-form-label">Primary Mobile</label>
                    <input type="text" class="cp-form-input" value="<?php echo cp_val($c, 'country_code') . ' ' . cp_val($c, 'mobile'); ?>" disabled style="background:var(--bg);color:var(--text);">
                    <div class="cp-form-hint">Mobile OTP verification isn't available yet on this site.</div>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Alternate Mobile <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="secondary_mobile" class="cp-form-input" value="<?php echo cp_val($c, 'secondary_mobile'); ?>" placeholder="+91 98765 43210">
                    <div class="cp-form-error-text" data-error-for="secondary_mobile"></div>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">WhatsApp Number <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="whatsapp_number" class="cp-form-input" value="<?php echo cp_val($c, 'whatsapp_number'); ?>" placeholder="+91 98765 43210">
                    <div class="cp-form-error-text" data-error-for="whatsapp_number"></div>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Official Email <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="official_email" class="cp-form-input" value="<?php echo cp_val($c, 'official_email'); ?>" placeholder="you@company.com">
                    <div class="cp-form-error-text" data-error-for="official_email"></div>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Personal Email <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="personal_email" class="cp-form-input" value="<?php echo cp_val($c, 'personal_email'); ?>" placeholder="you@gmail.com">
                    <div class="cp-form-error-text" data-error-for="personal_email"></div>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Preferred Contact Method</label>
                    <select name="preferred_contact_method" class="cp-form-input">
                        <option value="">No preference</option>
                        <option value="Email" <?php echo cp_selected($c['preferred_contact_method'], 'Email'); ?>>Email</option>
                        <option value="Phone" <?php echo cp_selected($c['preferred_contact_method'], 'Phone'); ?>>Phone</option>
                        <option value="WhatsApp" <?php echo cp_selected($c['preferred_contact_method'], 'WhatsApp'); ?>>WhatsApp</option>
                    </select>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Preferred Contact Time</label>
                    <select name="preferred_contact_time" class="cp-form-input">
                        <option value="">No preference</option>
                        <option value="Morning" <?php echo cp_selected($c['preferred_contact_time'], 'Morning'); ?>>Morning</option>
                        <option value="Afternoon" <?php echo cp_selected($c['preferred_contact_time'], 'Afternoon'); ?>>Afternoon</option>
                        <option value="Evening" <?php echo cp_selected($c['preferred_contact_time'], 'Evening'); ?>>Evening</option>
                    </select>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Preferred Language</label>
                    <select name="preferred_language" class="cp-form-input">
                        <option value="">No preference</option>
                        <option value="English" <?php echo cp_selected($c['preferred_language'], 'English'); ?>>English</option>
                        <option value="Hindi" <?php echo cp_selected($c['preferred_language'], 'Hindi'); ?>>Hindi</option>
                    </select>
                </div>
            </div>
            <div class="cp-form-actions">
                <button type="submit" class="cp-btn cp-btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
                <button type="reset" class="cp-btn cp-btn-secondary">Cancel</button>
            </div>
        </form>
        </div>
    </div>

    <!-- TAB 3: Passport & Travel Identity -->
    <div class="cp-tab-panel" data-panel="passport">
        <div class="cp-profile-section-sub">We'll email you a reminder when your passport is within 6 months of expiry.</div>
        <form id="passportForm" method="post">
            <div class="cp-form-grid">
                <div class="cp-form-group">
                    <label class="cp-form-label">PAN Number <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="pan_number" class="cp-form-input" value="<?php echo cp_val($c, 'pan_number'); ?>" placeholder="ABCDE1234F" maxlength="10" style="text-transform:uppercase;">
                    <div class="cp-form-error-text" data-error-for="pan_number"></div>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Passport Number <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="passport_number" class="cp-form-input" value="<?php echo cp_val($c, 'passport_number'); ?>" style="text-transform:uppercase;">
                    <div class="cp-form-error-text" data-error-for="passport_number"></div>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Passport Expiry Date <span class="cp-form-optional">(optional)</span></label>
                    <input type="date" name="passport_expiry_date" class="cp-form-input" value="<?php echo cp_val($c, 'passport_expiry_date'); ?>">
                    <div class="cp-form-error-text" data-error-for="passport_expiry_date"></div>
                </div>
            </div>
            <div class="cp-form-actions">
                <button type="submit" class="cp-btn cp-btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
                <button type="reset" class="cp-btn cp-btn-secondary">Cancel</button>
            </div>
        </form>
        <div class="cp-form-hint" style="margin-top:14px;">Passport type, issuing country, issue date, place of issue, passport document upload and masked-number display are planned for a future update to this tab.</div>
    </div>

    <!-- TAB 4: Professional Details -->
    <div class="cp-tab-panel" data-panel="professional">
        <div class="cp-profile-section-sub">Everything here is optional -- only share what's relevant for a specific visa application. Income is never required unless a visa category you're applying for asks for it.</div>
        <form id="professionalForm" method="post">
            <div class="cp-form-grid">
                <div class="cp-form-group">
                    <label class="cp-form-label">Employment Status</label>
                    <select name="employment_status" class="cp-form-input">
                        <option value="">Select status</option>
                        <?php foreach (['Salaried', 'Self-employed', 'Business Owner', 'Student', 'Retired', 'Unemployed', 'Other'] as $opt): ?>
                        <option value="<?php echo htmlspecialchars($opt); ?>" <?php echo cp_selected($c['employment_status'], $opt); ?>><?php echo htmlspecialchars($opt); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Occupation <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="occupation" class="cp-form-input" value="<?php echo cp_val($c, 'occupation'); ?>">
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Designation <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="designation" class="cp-form-input" value="<?php echo cp_val($c, 'designation'); ?>">
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Employer / Company Name <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="employer_name" class="cp-form-input" value="<?php echo cp_val($c, 'employer_name'); ?>">
                </div>
                <div class="cp-form-group is-wide">
                    <label class="cp-form-label">Company Address <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="company_address" class="cp-form-input" value="<?php echo cp_val($c, 'company_address'); ?>">
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Business Type <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="business_type" class="cp-form-input" value="<?php echo cp_val($c, 'business_type'); ?>" placeholder="e.g. Private Limited">
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Industry <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="industry" class="cp-form-input" value="<?php echo cp_val($c, 'industry'); ?>">
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Company Website <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="company_website" class="cp-form-input" value="<?php echo cp_val($c, 'company_website'); ?>" placeholder="https://">
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Years of Experience <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="years_of_experience" class="cp-form-input" value="<?php echo cp_val($c, 'years_of_experience'); ?>">
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Annual Income <span class="cp-form-optional">(optional -- only if a visa category requires it)</span></label>
                    <input type="text" name="annual_income" class="cp-form-input" value="<?php echo cp_val($c, 'annual_income'); ?>">
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Business Ownership Status <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="business_ownership_status" class="cp-form-input" value="<?php echo cp_val($c, 'business_ownership_status'); ?>" placeholder="e.g. Owner, Partner, Employee">
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Professional Contact <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="professional_contact" class="cp-form-input" value="<?php echo cp_val($c, 'professional_contact'); ?>" placeholder="Work email or phone">
                </div>
            </div>
            <div class="cp-form-actions">
                <button type="submit" class="cp-btn cp-btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
                <button type="reset" class="cp-btn cp-btn-secondary">Cancel</button>
            </div>
        </form>
    </div>

    <!-- TAB 5: Family & Additional Travellers -->
    <div class="cp-tab-panel" data-panel="travellers">
        <div class="cp-profile-section-sub">People you travel with, kept under your own account -- they don't get a separate login. <strong>Not yet wired:</strong> starting a new enquiry still means re-typing a traveller's details on the public form; selecting a saved traveller there is a future update.</div>
        <div id="travellerList" style="display:flex;flex-direction:column;gap:10px;margin:14px 0;">
            <?php if (!$travellers): ?>
            <div class="cp-empty" style="padding:20px 12px;"><i class="fa-solid fa-people-group"></i>No additional travellers added yet.</div>
            <?php endif; ?>
            <?php foreach ($travellers as $t):
                $age = $t['date_of_birth'] ? (new DateTimeImmutable('today'))->diff(new DateTimeImmutable($t['date_of_birth']))->y : null;
                $isMinor = customer_traveller_is_minor($t['date_of_birth']);
            ?>
            <div class="cp-card" data-traveller='<?php echo htmlspecialchars(json_encode($t), ENT_QUOTES); ?>'>
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
                    <div>
                        <div style="font-weight:700;">
                            <?php echo htmlspecialchars($t['full_name']); ?>
                            <span class="cp-status-pill cp-status-open" style="margin-left:6px;"><?php echo htmlspecialchars($t['relationship']); ?></span>
                            <?php if ($isMinor): ?><span class="cp-status-pill cp-status-progress" style="margin-left:4px;">Minor</span><?php endif; ?>
                        </div>
                        <div class="cp-form-hint" style="margin-top:4px;">
                            <?php echo $age !== null ? htmlspecialchars((string) $age) . ' yrs old' : 'DOB not provided'; ?>
                            <?php if ($t['nationality']): ?> &middot; <?php echo htmlspecialchars($t['nationality']); ?><?php endif; ?>
                            <?php if ($t['passport_number']): ?> &middot; Passport ending <?php echo htmlspecialchars(substr($t['passport_number'], -4)); ?><?php endif; ?>
                        </div>
                    </div>
                    <div style="display:flex;gap:8px;">
                        <button type="button" class="cp-btn cp-btn-secondary traveller-edit-btn" style="padding:6px 12px;"><i class="fa-solid fa-pen"></i> Edit</button>
                        <button type="button" class="cp-btn cp-btn-secondary traveller-delete-btn" style="padding:6px 12px;color:#b42318;"><i class="fa-solid fa-trash"></i> Remove</button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="cp-btn cp-btn-primary" id="addTravellerBtn"><i class="fa-solid fa-plus"></i> Add Traveller</button>

        <form id="travellerForm" method="post" style="display:none;margin-top:16px;border-top:1px solid var(--border);padding-top:16px;">
            <input type="hidden" name="traveller_id" id="travellerIdField" value="">
            <div class="cp-form-grid">
                <div class="cp-form-group">
                    <label class="cp-form-label">Full Legal Name</label>
                    <input type="text" name="full_name" id="tFullName" class="cp-form-input" maxlength="120">
                    <div class="cp-form-error-text" data-error-for="full_name"></div>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Relationship</label>
                    <select name="relationship" id="tRelationship" class="cp-form-input">
                        <option value="">Select relationship</option>
                        <?php foreach (TRAVELLER_RELATIONSHIPS as $rel): ?>
                        <option value="<?php echo htmlspecialchars($rel); ?>"><?php echo htmlspecialchars($rel); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="cp-form-error-text" data-error-for="relationship"></div>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Date of Birth <span class="cp-form-optional">(optional)</span></label>
                    <input type="date" name="date_of_birth" id="tDob" class="cp-form-input">
                    <div class="cp-form-error-text" data-error-for="date_of_birth"></div>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Gender <span class="cp-form-optional">(optional)</span></label>
                    <select name="gender" id="tGender" class="cp-form-input">
                        <option value="">Select gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Nationality <span class="cp-form-optional">(optional)</span></label>
                    <select name="nationality" id="tNationality" class="cp-form-input">
                        <option value="">Select nationality</option>
                        <?php foreach ($countries as $ctry): ?>
                        <option value="<?php echo htmlspecialchars($ctry); ?>"><?php echo htmlspecialchars($ctry); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Passport Number <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="passport_number" id="tPassportNumber" class="cp-form-input" style="text-transform:uppercase;">
                    <div class="cp-form-error-text" data-error-for="passport_number"></div>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Passport Expiry Date <span class="cp-form-optional">(optional)</span></label>
                    <input type="date" name="passport_expiry_date" id="tPassportExpiry" class="cp-form-input">
                    <div class="cp-form-error-text" data-error-for="passport_expiry_date"></div>
                </div>
                <div class="cp-form-group" id="tGuardianNameGroup" style="display:none;">
                    <label class="cp-form-label">Guardian Name <span class="cp-form-optional">(required for a traveller under 18)</span></label>
                    <input type="text" name="guardian_name" id="tGuardianName" class="cp-form-input">
                    <div class="cp-form-error-text" data-error-for="guardian_name"></div>
                </div>
                <div class="cp-form-group" id="tGuardianRelGroup" style="display:none;">
                    <label class="cp-form-label">Guardian's Relationship to Traveller <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="guardian_relationship" id="tGuardianRelationship" class="cp-form-input" placeholder="e.g. Mother, Father, Legal Guardian">
                </div>
            </div>
            <div class="cp-form-actions">
                <button type="submit" class="cp-btn cp-btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Traveller</button>
                <button type="button" class="cp-btn cp-btn-secondary" id="cancelTravellerBtn">Cancel</button>
            </div>
        </form>
    </div>

    <!-- TAB 6: Travel Preferences -->
    <div class="cp-tab-panel" data-panel="preferences">
        <div class="cp-profile-section-title" style="font-size:14px;">Preferred Destinations</div>
        <?php if (!$savedCountriesForPrefs): ?>
        <div class="cp-empty" style="padding:20px 12px;"><i class="fa-solid fa-bookmark"></i>No saved countries yet. <a href="customer-saved-countries.php">Save a country</a> to see it here.</div>
        <?php else: ?>
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
            <?php foreach ($savedCountriesForPrefs as $sc): ?>
            <span class="cp-status-pill cp-status-open"><?php echo htmlspecialchars($sc['name']); ?></span>
            <?php endforeach; ?>
        </div>
        <div class="cp-form-hint"><a href="customer-saved-countries.php">Manage saved countries &rarr;</a></div>
        <?php endif; ?>

        <div style="margin:20px 0 16px;border-top:1px solid var(--border);"></div>
        <form id="preferencesForm" method="post">
            <div class="cp-form-grid">
                <div class="cp-form-group">
                    <label class="cp-form-label">Preferred Departure Airport <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="preferred_departure_airport" class="cp-form-input" value="<?php echo cp_val($c, 'preferred_departure_airport'); ?>" placeholder="e.g. Delhi (DEL)">
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Preferred Application City <span class="cp-form-optional">(optional)</span></label>
                    <input type="text" name="preferred_application_city" class="cp-form-input" value="<?php echo cp_val($c, 'preferred_application_city'); ?>">
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Preferred Visa Category</label>
                    <select name="preferred_visa_category" class="cp-form-input">
                        <option value="">No preference</option>
                        <?php foreach ($visaCategoryOptions as $vc): ?>
                        <option value="<?php echo htmlspecialchars($vc); ?>" <?php echo cp_selected($c['preferred_visa_category'], $vc); ?>><?php echo htmlspecialchars($vc); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Preferred Travel Class</label>
                    <select name="preferred_travel_class" class="cp-form-input">
                        <option value="">No preference</option>
                        <?php foreach (['Economy', 'Premium Economy', 'Business', 'First'] as $opt): ?>
                        <option value="<?php echo htmlspecialchars($opt); ?>" <?php echo cp_selected($c['preferred_travel_class'], $opt); ?>><?php echo htmlspecialchars($opt); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Preferred Accommodation Type</label>
                    <select name="preferred_accommodation_type" class="cp-form-input">
                        <option value="">No preference</option>
                        <?php foreach (['Hotel', 'Hostel', 'Airbnb / Rental', 'With Family or Friends', 'Other'] as $opt): ?>
                        <option value="<?php echo htmlspecialchars($opt); ?>" <?php echo cp_selected($c['preferred_accommodation_type'], $opt); ?>><?php echo htmlspecialchars($opt); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Preferred Travel Purpose</label>
                    <select name="preferred_travel_purpose" class="cp-form-input">
                        <option value="">No preference</option>
                        <?php foreach (['Tourism', 'Business', 'Study', 'Medical', 'Family Visit', 'Other'] as $opt): ?>
                        <option value="<?php echo htmlspecialchars($opt); ?>" <?php echo cp_selected($c['preferred_travel_purpose'], $opt); ?>><?php echo htmlspecialchars($opt); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Preferred Travel Language</label>
                    <select name="preferred_travel_language" class="cp-form-input">
                        <option value="">No preference</option>
                        <option value="English" <?php echo cp_selected($c['preferred_travel_language'], 'English'); ?>>English</option>
                        <option value="Hindi" <?php echo cp_selected($c['preferred_travel_language'], 'Hindi'); ?>>Hindi</option>
                    </select>
                </div>
                <div class="cp-form-group is-wide">
                    <label class="cp-form-label">Travel History Notes <span class="cp-form-optional">(optional, self-reported -- for visas/travel not processed through us)</span></label>
                    <textarea name="travel_history_notes" class="cp-form-input" rows="3" placeholder="e.g. previously visited countries, prior visa applications with other agencies"><?php echo cp_val($c, 'travel_history_notes'); ?></textarea>
                </div>
            </div>
            <div class="cp-form-actions">
                <button type="submit" class="cp-btn cp-btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
                <button type="reset" class="cp-btn cp-btn-secondary">Cancel</button>
            </div>
        </form>

        <div style="margin:20px 0 16px;border-top:1px solid var(--border);"></div>
        <div class="cp-profile-section-title" style="font-size:14px;">Your Real Application History</div>
        <div class="cp-profile-section-sub">Applications actually processed through VISA AGENCY -- see <a href="customer-applications.php">My Applications</a> for full details.</div>
    </div>

    <!-- TAB 7: Security & Privacy -->
    <div class="cp-tab-panel" data-panel="security">
        <div class="cp-profile-section-title" style="font-size:14px;">Change Password</div>
        <form id="passwordForm" method="post">
            <div class="cp-form-grid">
                <div class="cp-form-group is-wide">
                    <label class="cp-form-label">Current Password</label>
                    <input type="password" name="current_password" class="cp-form-input" autocomplete="current-password" required>
                    <div class="cp-form-error-text" data-error-for="current_password"></div>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">New Password</label>
                    <input type="password" name="new_password" class="cp-form-input" autocomplete="new-password" minlength="8" required>
                    <div class="cp-form-error-text" data-error-for="new_password"></div>
                </div>
                <div class="cp-form-group">
                    <label class="cp-form-label">Confirm New Password</label>
                    <input type="password" name="confirm_new_password" class="cp-form-input" autocomplete="new-password" minlength="8" required>
                    <div class="cp-form-error-text" data-error-for="confirm_new_password"></div>
                </div>
            </div>
            <div class="cp-form-actions">
                <button type="submit" class="cp-btn cp-btn-primary"><i class="fa-solid fa-key"></i> Update Password</button>
            </div>
        </form>

        <div style="margin:20px 0 16px;border-top:1px solid var(--border);"></div>
        <div class="cp-profile-section-title" style="font-size:14px;">Login Activity</div>
        <div class="cp-profile-section-sub">Devices/browsers that have logged into your account -- the same list our new-device email alert is based on.</div>
        <?php if (!$knownDevices): ?>
        <div class="cp-empty" style="padding:20px 12px;"><i class="fa-solid fa-laptop"></i>No login activity recorded yet.</div>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:10px;">
            <?php foreach ($knownDevices as $d): ?>
            <div class="cp-card" style="padding:12px 16px;">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
                    <div>
                        <div style="font-size:13px;font-weight:600;color:var(--header);"><?php echo htmlspecialchars(customer_describe_user_agent((string) $d['user_agent'])); ?></div>
                        <div class="cp-form-hint"><?php echo htmlspecialchars($d['last_ip_address'] ?: 'IP unknown'); ?> &middot; First seen <?php echo htmlspecialchars(gmdate('d M Y', strtotime($d['first_seen_at']))); ?></div>
                    </div>
                    <div class="cp-form-hint">Last active <?php echo htmlspecialchars(gmdate('d M Y, g:i A', strtotime($d['last_seen_at']))); ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="cp-form-hint" style="margin-top:10px;">Remote sign-out of a specific device isn't available yet -- change your password above if you don't recognize one of these.</div>

        <div style="margin:20px 0 16px;border-top:1px solid var(--border);"></div>
        <div class="cp-profile-section-title" style="font-size:14px;">Your Data</div>
        <div class="cp-profile-section-sub">Download everything your account holds -- profile, travellers, saved countries, checklists, support tickets and enquiries -- as a single file.</div>
        <a href="customer-data-export.php" class="cp-btn cp-btn-secondary" style="margin-top:10px;"><i class="fa-solid fa-download"></i> Export My Data</a>

        <div style="margin:20px 0 16px;border-top:1px solid var(--border);"></div>
        <div class="cp-profile-section-title" style="font-size:14px;">Deactivate Account</div>
        <?php if ($c['deactivation_requested_at']): ?>
        <div class="cp-form-hint">A deactivation request is pending since <?php echo htmlspecialchars(gmdate('d M Y', strtotime($c['deactivation_requested_at']))); ?>. Our team will contact you to confirm.</div>
        <?php else: ?>
        <div class="cp-profile-section-sub">This sends a request to our team -- it doesn't deactivate your account immediately. We'll contact you to confirm before anything changes.</div>
        <button type="button" class="cp-btn cp-btn-secondary" id="deactivateBtn" style="margin-top:10px;color:#b42318;"><i class="fa-solid fa-triangle-exclamation"></i> Request Account Deactivation</button>
        <?php endif; ?>

        <div style="margin:20px 0 16px;border-top:1px solid var(--border);"></div>
        <div class="cp-form-hint">Two-factor authentication isn't available yet -- it needs an SMS/authenticator gateway this environment doesn't have configured.</div>
    </div>
</div>
</div>

<div>
    <div class="cp-card">
        <div class="cp-profile-section-title" style="font-size:14px;"><i class="fa-solid fa-shield-halved" style="color:var(--brand-gold);margin-right:6px;"></i>Account Security</div>
        <div style="display:flex;flex-direction:column;gap:2px;margin-top:8px;">
            <a href="#security" class="cp-quick-link-row" data-jump-to-tab="security"><span><i class="fa-solid fa-key"></i> Change Password</span><i class="fa-solid fa-chevron-right"></i></a>
            <a href="#security" class="cp-quick-link-row" data-jump-to-tab="security"><span><i class="fa-solid fa-laptop"></i> Login Activity</span><span class="cp-form-hint"><?php echo count($knownDevices); ?> device<?php echo count($knownDevices) === 1 ? '' : 's'; ?></span></a>
            <div class="cp-quick-link-row" style="cursor:default;"><span><i class="fa-solid fa-mobile-screen"></i> Two-Factor Verification</span><span class="cp-form-hint">Not available</span></div>
        </div>
    </div>

    <div class="cp-card">
        <div class="cp-profile-section-title" style="font-size:14px;"><i class="fa-solid fa-envelope-circle-check" style="color:var(--brand-gold);margin-right:6px;"></i>Contact Verification</div>
        <div style="display:flex;flex-direction:column;gap:10px;margin-top:10px;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <div><div class="cp-form-hint">Email Address</div><div style="font-size:13px;font-weight:600;color:var(--header);"><?php echo cp_val($c, 'email'); ?></div></div>
                <?php if ($contactVerified): ?><span class="cp-verify-badge is-verified"><i class="fa-solid fa-check"></i> Verified</span><?php else: ?><span class="cp-verify-badge is-pending"><i class="fa-solid fa-clock"></i> Pending</span><?php endif; ?>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <div><div class="cp-form-hint">Mobile Number</div><div style="font-size:13px;font-weight:600;color:var(--header);"><?php echo cp_val($c, 'country_code'); ?> <?php echo cp_val($c, 'mobile'); ?></div></div>
            </div>
        </div>
    </div>

    <div class="cp-card">
        <div class="cp-profile-section-title" style="font-size:14px;"><i class="fa-solid fa-gear" style="color:var(--brand-gold);margin-right:6px;"></i>Account Actions</div>
        <div style="display:flex;flex-direction:column;gap:2px;margin-top:8px;">
            <a href="#preferences" class="cp-quick-link-row" data-jump-to-tab="preferences"><span><i class="fa-solid fa-sliders"></i> Manage Preferences</span><i class="fa-solid fa-chevron-right"></i></a>
            <a href="customer-data-export.php" class="cp-quick-link-row"><span><i class="fa-solid fa-download"></i> Download My Data</span><i class="fa-solid fa-chevron-right"></i></a>
            <a href="#security" class="cp-quick-link-row" data-jump-to-tab="security"><span><i class="fa-solid fa-triangle-exclamation"></i> Request Account Deactivation</span><i class="fa-solid fa-chevron-right"></i></a>
        </div>
    </div>
</div>
</div>

<script>
(function () {
    var tabButtons = document.querySelectorAll('.cp-tab-btn');
    var panels = document.querySelectorAll('.cp-tab-panel');
    function activateTab(tabName) {
        var targetBtn = document.querySelector('.cp-tab-btn[data-tab="' + tabName + '"]');
        var targetPanel = document.querySelector('.cp-tab-panel[data-panel="' + tabName + '"]');
        if (!targetBtn || !targetPanel) { return; }
        tabButtons.forEach(function (b) { b.classList.remove('is-active'); });
        panels.forEach(function (p) { p.classList.remove('is-active'); });
        targetBtn.classList.add('is-active');
        targetPanel.classList.add('is-active');
    }
    tabButtons.forEach(function (btn) {
        btn.addEventListener('click', function () { activateTab(btn.dataset.tab); });
    });
    if (window.location.hash) {
        activateTab(window.location.hash.slice(1));
    }
    window.addEventListener('hashchange', function () {
        if (window.location.hash) { activateTab(window.location.hash.slice(1)); }
    });

    var banner = document.getElementById('profileBanner');
    function showBanner(type, msg) {
        banner.className = 'cp-form-banner is-' + type;
        banner.textContent = msg;
        banner.style.display = 'block';
        banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    function clearFieldErrors(form) {
        form.querySelectorAll('[data-error-for]').forEach(function (el) { el.textContent = ''; });
        form.querySelectorAll('.cp-form-input').forEach(function (el) { el.classList.remove('has-error'); });
    }
    function applyFieldErrors(form, errors) {
        Object.keys(errors).forEach(function (field) {
            var errEl = form.querySelector('[data-error-for="' + field + '"]');
            var inputEl = form.querySelector('[name="' + field + '"]');
            if (errEl) { errEl.textContent = errors[field]; }
            if (inputEl) { inputEl.classList.add('has-error'); }
        });
    }

    function wireFormSubmit(formId, url, onSuccess) {
        var form = document.getElementById(formId);
        if (!form) { return; }
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            clearFieldErrors(form);
            var btn = form.querySelector('button[type="submit"]');
            if (btn) { btn.disabled = true; }
            fetch(url, { method: 'POST', body: new FormData(form) })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (btn) { btn.disabled = false; }
                    if (data.success) {
                        showBanner('success', data.message);
                        if (onSuccess) { onSuccess(data); }
                    } else {
                        showBanner('error', data.message);
                        if (data.errors) { applyFieldErrors(form, data.errors); }
                    }
                })
                .catch(function () {
                    if (btn) { btn.disabled = false; }
                    showBanner('error', 'Something went wrong. Please try again.');
                });
        });
    }

    wireFormSubmit('personalForm', 'customer-profile-update-handler.php');
    wireFormSubmit('contactForm', 'customer-profile-update-handler.php');
    wireFormSubmit('passportForm', 'customer-profile-update-handler.php');
    wireFormSubmit('professionalForm', 'customer-profile-update-handler.php');
    wireFormSubmit('preferencesForm', 'customer-profile-update-handler.php');
    wireFormSubmit('emailChangeForm', 'customer-email-change-handler.php', function () {
        setTimeout(function () { window.location.reload(); }, 1200);
    });
    wireFormSubmit('travellerForm', 'customer-traveller-save-handler.php', function () {
        setTimeout(function () { window.location.hash = 'travellers'; window.location.reload(); }, 800);
    });
    wireFormSubmit('passwordForm', 'customer-security-password-handler.php', function () {
        document.getElementById('passwordForm').reset();
    });

    var deactivateBtn = document.getElementById('deactivateBtn');
    if (deactivateBtn) {
        deactivateBtn.addEventListener('click', function () {
            if (!confirm('Request deactivation of your account? Our team will contact you to confirm before anything changes.')) { return; }
            deactivateBtn.disabled = true;
            var fd = new FormData();
            var csrfMeta = document.querySelector('meta[name="customer-csrf-token"]');
            if (csrfMeta) { fd.append('customer_csrf', csrfMeta.content); }
            fetch('customer-security-deactivate-handler.php', { method: 'POST', body: fd })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    showBanner(data.success ? 'success' : 'error', data.message);
                    if (data.success) { setTimeout(function () { window.location.hash = 'security'; window.location.reload(); }, 1200); }
                    else { deactivateBtn.disabled = false; }
                })
                .catch(function () {
                    deactivateBtn.disabled = false;
                    showBanner('error', 'Something went wrong. Please try again.');
                });
        });
    }

    (function () {
        var csrfMeta = document.querySelector('meta[name="customer-csrf-token"]');
        var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

        var addBtn = document.getElementById('addTravellerBtn');
        var form = document.getElementById('travellerForm');
        var cancelBtn = document.getElementById('cancelTravellerBtn');
        var idField = document.getElementById('travellerIdField');
        var dobField = document.getElementById('tDob');
        var guardianNameGroup = document.getElementById('tGuardianNameGroup');
        var guardianRelGroup = document.getElementById('tGuardianRelGroup');

        function isMinorDob(value) {
            if (!value) { return false; }
            var dob = new Date(value + 'T00:00:00');
            var today = new Date();
            var age = today.getFullYear() - dob.getFullYear();
            var m = today.getMonth() - dob.getMonth();
            if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) { age--; }
            return age < 18;
        }
        function refreshGuardianFields() {
            var show = isMinorDob(dobField.value);
            guardianNameGroup.style.display = show ? '' : 'none';
            guardianRelGroup.style.display = show ? '' : 'none';
        }
        dobField.addEventListener('change', refreshGuardianFields);

        function resetForm() {
            form.reset();
            idField.value = '';
            refreshGuardianFields();
            clearFieldErrors(form);
        }

        if (addBtn) {
            addBtn.addEventListener('click', function () {
                resetForm();
                form.style.display = '';
                form.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        }
        if (cancelBtn) {
            cancelBtn.addEventListener('click', function () {
                form.style.display = 'none';
                resetForm();
            });
        }

        document.querySelectorAll('.traveller-edit-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var card = btn.closest('[data-traveller]');
                var t = JSON.parse(card.getAttribute('data-traveller'));
                idField.value = t.id;
                document.getElementById('tFullName').value = t.full_name || '';
                document.getElementById('tRelationship').value = t.relationship || '';
                dobField.value = t.date_of_birth || '';
                document.getElementById('tGender').value = t.gender || '';
                document.getElementById('tNationality').value = t.nationality || '';
                document.getElementById('tPassportNumber').value = t.passport_number || '';
                document.getElementById('tPassportExpiry').value = t.passport_expiry_date || '';
                document.getElementById('tGuardianName').value = t.guardian_name || '';
                document.getElementById('tGuardianRelationship').value = t.guardian_relationship || '';
                refreshGuardianFields();
                clearFieldErrors(form);
                form.style.display = '';
                form.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        });

        document.querySelectorAll('.traveller-delete-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var card = btn.closest('[data-traveller]');
                var t = JSON.parse(card.getAttribute('data-traveller'));
                if (!confirm('Remove ' + t.full_name + ' from your travellers?')) { return; }
                var fd = new FormData();
                fd.append('traveller_id', t.id);
                fd.append('customer_csrf', csrfToken);
                fetch('customer-traveller-delete-handler.php', { method: 'POST', body: fd })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (data.success) {
                            card.remove();
                        } else {
                            showBanner('error', data.message);
                        }
                    });
            });
        });
    })();

    var avatarInput = document.getElementById('avatarInput');
    var avatarSaveBtn = document.getElementById('avatarSaveBtn');
    var avatarForm = document.getElementById('avatarForm');
    var avatarPreview = document.getElementById('avatarPreview');
    var avatarPlaceholder = document.getElementById('avatarPreviewPlaceholder');

    avatarInput.addEventListener('change', function () {
        avatarSaveBtn.disabled = !avatarInput.files.length;
        if (avatarInput.files.length) {
            var reader = new FileReader();
            reader.onload = function (e) {
                avatarPreview.src = e.target.result;
                avatarPreview.style.display = 'block';
                if (avatarPlaceholder) { avatarPlaceholder.style.display = 'none'; }
            };
            reader.readAsDataURL(avatarInput.files[0]);
        }
    });

    avatarSaveBtn.addEventListener('click', function () {
        avatarSaveBtn.disabled = true;
        fetch('customer-avatar-upload-handler.php', { method: 'POST', body: new FormData(avatarForm) })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                avatarSaveBtn.disabled = false;
                showBanner(data.success ? 'success' : 'error', data.message);
            })
            .catch(function () {
                avatarSaveBtn.disabled = false;
                showBanner('error', 'Something went wrong. Please try again.');
            });
    });
})();
</script>

<?php require_once __DIR__ . '/includes/customer-portal-bottom.php'; ?>
