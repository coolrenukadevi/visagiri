<?php
$page_noindex = true;
$page_title = "Create Your Account &ndash; Visa Agency";
$page_description = "Create your VISA AGENCY customer account to track enquiries, manage visa applications and access your document checklist.";
require_once __DIR__ . '/includes/customer-auth.php';
require_once __DIR__ . '/includes/customer-csrf.php';

if (customer_logged_in()) {
    header('Location: customer-dashboard.php');
    exit;
}

// Set by customer-register-invite.php right before redirecting a guest
// enquiry's invitee here -- purely a convenience prefill (name/email/
// mobile already typed once on the public enquiry form), read once and
// discarded so it never lingers or reappears on a later, unrelated
// visit to this same form.
$csPrefill = $_SESSION['guest_invite_prefill'] ?? null;
unset($_SESSION['guest_invite_prefill']);
$csPrefillName = (string) ($csPrefill['full_name'] ?? '');
$csPrefillEmail = (string) ($csPrefill['email'] ?? '');
$csPrefillMobile = (string) ($csPrefill['mobile'] ?? '');
$csPrefillCountryCode = (string) ($csPrefill['country_code'] ?? '+91');

include __DIR__ . '/includes/head-meta.php';
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

<div class="cauth-page">
    <div class="cauth-shell">
        <div class="cauth-brand">
            <div class="cauth-brand-top">
                <h1>Create Your<br>VISA AGENCY Account</h1>
                <p>Register to access personalised visa assistance and manage your international travel requirements.</p>
                <ul class="cauth-benefit-list">
                    <li><i class="fa-solid fa-check"></i> Personalised Visa Guidance</li>
                    <li><i class="fa-solid fa-check"></i> Create &amp; Download Checklists</li>
                    <li><i class="fa-solid fa-check"></i> Track Visa Applications</li>
                    <li><i class="fa-solid fa-check"></i> Secure Document Management</li>
                    <li><i class="fa-solid fa-check"></i> Receive Important Updates</li>
                </ul>
            </div>
            <div class="cauth-brand-foot">
                <span class="cauth-brand-chip"><i class="fa-solid fa-earth-americas"></i> 203+ Countries</span>
                <span class="cauth-brand-chip"><i class="fa-solid fa-shield-halved"></i> Secure &amp; Encrypted</span>
                <span class="cauth-brand-chip"><i class="fa-solid fa-user-tie"></i> Dedicated Case Manager</span>
            </div>
        </div>

        <div class="cauth-form-panel">
            <div class="cauth-form-card">
                <div class="cauth-logo">
                    <a href="/"><img src="<?php echo htmlspecialchars($site_logo_black); ?>" alt="VISA AGENCY"></a>
                </div>
                <h2>Create Your Account</h2>
                <p class="cauth-sub">Register to get started with your visa journey.</p>

                <div class="cauth-alert cauth-alert-error" id="signupAlert" role="alert" hidden></div>

                <form id="customerSignupForm" novalidate>
                    <input type="hidden" name="customer_csrf" value="<?php echo htmlspecialchars(customer_csrf_token()); ?>">
                    <!-- Honeypot: hidden from real users via CSS, any bot that fills every
                         visible-looking field will fill this too -- handler silently
                         rejects without revealing why, same pattern as b2b-partner-register.php. -->
                    <div style="position:absolute;left:-9999px;" aria-hidden="true">
                        <label for="csWebsite">Leave this field empty</label>
                        <input type="text" id="csWebsite" name="website_hp" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="cauth-field">
                        <label for="csFullName">Full Name</label>
                        <div class="cauth-input-wrap">
                            <i class="fa-solid fa-user cauth-input-icon"></i>
                            <input type="text" id="csFullName" name="full_name" autocomplete="name" maxlength="120" required value="<?php echo htmlspecialchars($csPrefillName); ?>">
                        </div>
                        <span class="cauth-field-error" data-error-for="full_name"></span>
                    </div>

                    <div class="cauth-field">
                        <label for="csEmail">Email Address</label>
                        <div class="cauth-input-wrap">
                            <i class="fa-solid fa-envelope cauth-input-icon"></i>
                            <input type="email" id="csEmail" name="email" autocomplete="email" maxlength="190" required value="<?php echo htmlspecialchars($csPrefillEmail); ?>">
                        </div>
                        <span class="cauth-field-error" data-error-for="email"></span>
                    </div>

                    <div class="cauth-field">
                        <label for="csMobile">Mobile Number</label>
                        <div class="cauth-mobile-row">
                            <div class="cauth-input-wrap cauth-country-code">
                                <select id="csCountryCode" name="country_code">
                                    <option value="+91" <?php echo $csPrefillCountryCode === '+91' ? 'selected' : ''; ?>>&#127470;&#127475; +91</option>
                                    <option value="+977" <?php echo $csPrefillCountryCode === '+977' ? 'selected' : ''; ?>>&#127475;&#127480; +977</option>
                                    <option value="+94" <?php echo $csPrefillCountryCode === '+94' ? 'selected' : ''; ?>>&#127473;&#127472; +94</option>
                                    <option value="+1" <?php echo $csPrefillCountryCode === '+1' ? 'selected' : ''; ?>>&#127482;&#127480; +1</option>
                                    <option value="+44" <?php echo $csPrefillCountryCode === '+44' ? 'selected' : ''; ?>>&#127468;&#127463; +44</option>
                                    <option value="+971" <?php echo $csPrefillCountryCode === '+971' ? 'selected' : ''; ?>>&#127462;&#127466; +971</option>
                                    <option value="+966" <?php echo $csPrefillCountryCode === '+966' ? 'selected' : ''; ?>>&#127480;&#127462; +966</option>
                                    <option value="+65" <?php echo $csPrefillCountryCode === '+65' ? 'selected' : ''; ?>>&#127480;&#127468; +65</option>
                                    <option value="+61" <?php echo $csPrefillCountryCode === '+61' ? 'selected' : ''; ?>>&#127462;&#127482; +61</option>
                                </select>
                            </div>
                            <div class="cauth-input-wrap cauth-mobile-number">
                                <i class="fa-solid fa-phone cauth-input-icon"></i>
                                <input type="tel" id="csMobile" name="mobile" autocomplete="tel-national" maxlength="15" required value="<?php echo htmlspecialchars($csPrefillMobile); ?>">
                            </div>
                        </div>
                        <span class="cauth-field-error" data-error-for="mobile"></span>
                    </div>

                    <div class="cauth-field">
                        <label for="csPassword">Create Password</label>
                        <div class="cauth-input-wrap">
                            <i class="fa-solid fa-lock cauth-input-icon"></i>
                            <input type="password" id="csPassword" name="password" autocomplete="new-password" minlength="8" required>
                            <button type="button" class="cauth-toggle-pw" data-toggle-for="csPassword" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
                        </div>
                        <div class="cauth-strength-meter" id="csStrengthMeter"><span></span><span></span><span></span><span></span></div>
                        <span class="cauth-strength-label" id="csStrengthLabel">Use 8+ characters with a mix of letters, numbers &amp; symbols.</span>
                        <span class="cauth-field-error" data-error-for="password"></span>
                    </div>

                    <div class="cauth-field">
                        <label for="csConfirmPassword">Confirm Password</label>
                        <div class="cauth-input-wrap">
                            <i class="fa-solid fa-lock cauth-input-icon"></i>
                            <input type="password" id="csConfirmPassword" name="confirm_password" autocomplete="new-password" required>
                            <button type="button" class="cauth-toggle-pw" data-toggle-for="csConfirmPassword" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
                        </div>
                        <span class="cauth-field-error" data-error-for="confirm_password"></span>
                    </div>

                    <label class="cauth-checkbox-row">
                        <input type="checkbox" id="csTerms" name="terms" required>
                        <span>I agree to the <a href="terms-and-conditions" target="_blank">Terms &amp; Conditions</a> and <a href="privacy-policy" target="_blank">Privacy Policy</a>.</span>
                    </label>

                    <button type="submit" class="cauth-btn cauth-btn-primary" id="csSubmitBtn">
                        <span class="cs-btn-label"><i class="fa-solid fa-user-plus"></i> Create My Account</span>
                    </button>
                </form>

                <div class="cauth-divider">or</div>
                <p class="cauth-center" style="font-size:13.5px;color:var(--text);margin:0;">
                    Already have an account? <a href="customer-login" class="cauth-link-muted">Login</a>
                </p>
            </div>
        </div>
    </div>
</div>

<script src="assets/js/jquery-3.7.1.min.js"></script>
<script src="assets/js/customer-auth.js<?php echo function_exists('va_asset_v') ? va_asset_v('assets/js/customer-auth.js') : ''; ?>"></script>
    </body>
</html>
