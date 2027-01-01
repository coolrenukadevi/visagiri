<?php
$page_noindex = true;
$page_title = "Customer Login &ndash; Visa Agency";
$page_description = "Log in to your VISA AGENCY customer account to track enquiries, manage applications and access your document checklist.";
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
    <div class="cauth-shell">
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
                <h2>Customer Login</h2>
                <p class="cauth-sub">Welcome back! Please sign in to your account.</p>

                <div class="cauth-alert cauth-alert-error" id="loginAlert" role="alert" hidden></div>

                <form id="customerLoginForm" novalidate>
                    <input type="hidden" name="customer_csrf" value="<?php echo htmlspecialchars(customer_csrf_token()); ?>">

                    <div class="cauth-field">
                        <label for="clIdentifier">Email Address or Mobile Number</label>
                        <div class="cauth-input-wrap">
                            <i class="fa-solid fa-envelope cauth-input-icon"></i>
                            <input type="text" id="clIdentifier" name="identifier" autocomplete="username" required>
                        </div>
                        <span class="cauth-field-error" data-error-for="identifier"></span>
                    </div>

                    <div class="cauth-field">
                        <label for="clPassword">Password</label>
                        <div class="cauth-input-wrap">
                            <i class="fa-solid fa-lock cauth-input-icon"></i>
                            <input type="password" id="clPassword" name="password" autocomplete="current-password" required>
                            <button type="button" class="cauth-toggle-pw" data-toggle-for="clPassword" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
                        </div>
                        <span class="cauth-field-error" data-error-for="password"></span>
                    </div>

                    <div class="cauth-row-between">
                        <label class="cauth-remember">
                            <input type="checkbox" id="clRemember" name="remember_me">
                            <span>Remember me</span>
                        </label>
                        <a href="customer-forgot-password" class="cauth-link-muted">Forgot Password?</a>
                    </div>

                    <button type="submit" class="cauth-btn cauth-btn-primary" id="clSubmitBtn">
                        <span class="cl-btn-label"><i class="fa-solid fa-arrow-right-to-bracket"></i> Login to My Account</span>
                    </button>
                </form>

                <div class="cauth-divider">New to VISA AGENCY?</div>
                <a href="customer-signup" class="cauth-btn cauth-btn-secondary"><i class="fa-solid fa-user-plus"></i> Create an Account</a>
            </div>
        </div>
    </div>
</div>

<script src="assets/js/jquery-3.7.1.min.js"></script>
<script src="assets/js/customer-auth.js<?php echo function_exists('va_asset_v') ? va_asset_v('assets/js/customer-auth.js') : ''; ?>"></script>
    </body>
</html>
