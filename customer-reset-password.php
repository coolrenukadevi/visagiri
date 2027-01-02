<?php
$page_noindex = true;
$page_title = "Reset Password &ndash; Visa Agency";
$page_description = "Reset your VISA AGENCY customer account password.";
require_once __DIR__ . '/includes/customer-db.php';
require_once __DIR__ . '/includes/customer-csrf.php';

$pdo = customer_db();
$token = trim((string) ($_GET['token'] ?? ''));
$tokenState = 'invalid';

if ($token !== '') {
    $lookup = customer_lookup_token($pdo, $token, 'reset_password');
    $tokenState = $lookup['ok'] ? 'valid' : $lookup['reason'];
}

include __DIR__ . '/includes/head-meta.php';
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

<div class="cauth-page">
    <div class="cauth-shell cauth-shell-narrow">
        <div class="cauth-brand">
            <div class="cauth-brand-top">
                <h1>Access Your<br>Visa Account</h1>
                <p>Track enquiries, manage applications, view visa checklists and securely manage your travel documents &mdash; all in one place.</p>
                <ul class="cauth-benefit-list">
                    <li><i class="fa-solid fa-check"></i> Track Applications</li>
                    <li><i class="fa-solid fa-check"></i> View Visa Checklists</li>
                    <li><i class="fa-solid fa-check"></i> Manage Documents</li>
                </ul>
            </div>
        </div>

        <div class="cauth-form-panel">
            <div class="cauth-form-card">
                <div class="cauth-logo">
                    <a href="/"><img src="<?php echo htmlspecialchars($site_logo_black); ?>" alt="VISA AGENCY"></a>
                </div>

                <?php if ($tokenState === 'valid'): ?>
                    <div id="rpFormView">
                        <h2>Reset Your Password</h2>
                        <p class="cauth-sub">Choose a new password for your account.</p>

                        <div class="cauth-alert cauth-alert-error" id="rpAlert" role="alert" hidden></div>

                        <form id="customerResetForm" novalidate>
                            <input type="hidden" name="customer_csrf" value="<?php echo htmlspecialchars(customer_csrf_token()); ?>">
                            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                            <div class="cauth-field">
                                <label for="rpPassword">New Password</label>
                                <div class="cauth-input-wrap">
                                    <i class="fa-solid fa-lock cauth-input-icon"></i>
                                    <input type="password" id="rpPassword" name="password" autocomplete="new-password" minlength="8" required>
                                    <button type="button" class="cauth-toggle-pw" data-toggle-for="rpPassword" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
                                </div>
                                <div class="cauth-strength-meter" id="rpStrengthMeter"><span></span><span></span><span></span><span></span></div>
                                <span class="cauth-strength-label" id="rpStrengthLabel">Use 8+ characters with a mix of letters, numbers &amp; symbols.</span>
                                <span class="cauth-field-error" data-error-for="password"></span>
                            </div>

                            <div class="cauth-field">
                                <label for="rpConfirmPassword">Confirm New Password</label>
                                <div class="cauth-input-wrap">
                                    <i class="fa-solid fa-lock cauth-input-icon"></i>
                                    <input type="password" id="rpConfirmPassword" name="confirm_password" autocomplete="new-password" required>
                                    <button type="button" class="cauth-toggle-pw" data-toggle-for="rpConfirmPassword" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
                                </div>
                                <span class="cauth-field-error" data-error-for="confirm_password"></span>
                            </div>

                            <button type="submit" class="cauth-btn cauth-btn-primary" id="rpSubmitBtn">
                                <span class="rp-btn-label"><i class="fa-solid fa-key"></i> Reset Password</span>
                            </button>
                        </form>
                    </div>

                    <div id="rpSuccessView" class="cauth-center" hidden>
                        <div class="cauth-verify-icon is-success"><i class="fa-solid fa-circle-check"></i></div>
                        <h2>Password Updated</h2>
                        <p class="cauth-sub">Your password has been changed successfully. You can now log in with your new password.</p>
                        <a href="customer-login" class="cauth-btn cauth-btn-primary"><i class="fa-solid fa-arrow-right-to-bracket"></i> Login to My Account</a>
                    </div>

                <?php elseif ($tokenState === 'expired'): ?>
                    <div class="cauth-verify-icon is-error"><i class="fa-solid fa-clock"></i></div>
                    <h2>This Link Has Expired</h2>
                    <p class="cauth-sub">Password reset links are only valid for 60 minutes. Please request a new one.</p>
                    <a href="customer-forgot-password" class="cauth-btn cauth-btn-primary"><i class="fa-solid fa-rotate"></i> Request New Link</a>

                <?php elseif ($tokenState === 'used'): ?>
                    <div class="cauth-verify-icon is-error"><i class="fa-solid fa-triangle-exclamation"></i></div>
                    <h2>This Link Has Already Been Used</h2>
                    <p class="cauth-sub">This password reset link has already been used. If you still need to reset your password, please request a new link.</p>
                    <a href="customer-forgot-password" class="cauth-btn cauth-btn-primary"><i class="fa-solid fa-rotate"></i> Request New Link</a>

                <?php else: ?>
                    <div class="cauth-verify-icon is-error"><i class="fa-solid fa-triangle-exclamation"></i></div>
                    <h2>Invalid Reset Link</h2>
                    <p class="cauth-sub">This link doesn't look right. Please request a new password reset link.</p>
                    <a href="customer-forgot-password" class="cauth-btn cauth-btn-primary"><i class="fa-solid fa-rotate"></i> Request New Link</a>
                <?php endif; ?>

                <p class="cauth-center" style="font-size:13.5px;color:var(--text);margin-top:18px;">
                    <a href="customer-login" class="cauth-link-muted">Back to Login</a>
                </p>
            </div>
        </div>
    </div>
</div>

<script src="assets/js/jquery-3.7.1.min.js"></script>
<script src="assets/js/customer-auth.js<?php echo function_exists('va_asset_v') ? va_asset_v('assets/js/customer-auth.js') : ''; ?>"></script>
    </body>
</html>
