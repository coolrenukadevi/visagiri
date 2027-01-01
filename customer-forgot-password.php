<?php
$page_noindex = true;
$page_title = "Forgot Password &ndash; Visa Agency";
$page_description = "Reset your VISA AGENCY customer account password.";
require_once __DIR__ . '/includes/customer-auth.php';
require_once __DIR__ . '/includes/customer-csrf.php';

if (customer_logged_in()) {
    header('Location: customer-dashboard.php');
    exit;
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

                <div id="fpFormView">
                    <h2>Forgot Password?</h2>
                    <p class="cauth-sub">Enter your registered email address and we'll send you a secure link to reset your password.</p>

                    <div class="cauth-alert cauth-alert-error" id="fpAlert" role="alert" hidden></div>

                    <form id="customerForgotForm" novalidate>
                        <input type="hidden" name="customer_csrf" value="<?php echo htmlspecialchars(customer_csrf_token()); ?>">
                        <div class="cauth-field">
                            <label for="fpEmail">Email Address</label>
                            <div class="cauth-input-wrap">
                                <i class="fa-solid fa-envelope cauth-input-icon"></i>
                                <input type="email" id="fpEmail" name="email" autocomplete="email" required>
                            </div>
                            <span class="cauth-field-error" data-error-for="email"></span>
                        </div>
                        <button type="submit" class="cauth-btn cauth-btn-primary" id="fpSubmitBtn">
                            <span class="fp-btn-label"><i class="fa-solid fa-paper-plane"></i> Send Reset Link</span>
                        </button>
                    </form>
                </div>

                <div id="fpSuccessView" class="cauth-center" hidden>
                    <div class="cauth-verify-icon is-success"><i class="fa-solid fa-envelope-circle-check"></i></div>
                    <h2>Check Your Email</h2>
                    <p class="cauth-sub">If an account exists for that email address, we've sent a password reset link. The link expires in 60 minutes.</p>
                </div>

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
