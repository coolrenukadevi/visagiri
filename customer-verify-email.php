<?php
$page_noindex = true;
$page_title = "Verify Your Email &ndash; Visa Agency";
$page_description = "Verify your email address to activate your VISA AGENCY customer account.";
require_once __DIR__ . '/includes/customer-db.php';
require_once __DIR__ . '/includes/customer-csrf.php';
require_once __DIR__ . '/includes/email/customer-registration-success.php';

$pdo = customer_db();
$token = trim((string) ($_GET['token'] ?? ''));
$emailParam = trim((string) ($_GET['email'] ?? ''));

/** @var array{state:string,customer:?array,reason:?string} */
$view = ['state' => 'pending', 'customer' => null, 'reason' => null];

if ($token !== '') {
    $lookup = customer_lookup_token($pdo, $token, 'verify_email');
    if ($lookup['ok']) {
        customer_consume_token($pdo, $lookup['token']['id']);
        $alreadyActive = $lookup['customer']['status'] !== 'pending_verification';
        customer_activate($pdo, (int) $lookup['customer']['id']);
        $view['state'] = 'success';
        $view['customer'] = customer_find_by_id($pdo, (int) $lookup['customer']['id']);

        // Only the transition pending_verification -> active actually
        // triggers the welcome email; a token somehow re-submitted for an
        // already-active account (can't normally happen since the token
        // is consumed above on its one valid use, but kept as a guard)
        // must never re-send it.
        if (!$alreadyActive) {
            $c = $view['customer'];
            $emailContent = render_customer_registration_success_email([
                'customer_name' => $c['full_name'],
                'customer_ref' => $c['customer_ref'],
                'customer_email' => $c['email'],
                'customer_mobile' => $c['country_code'] . ' ' . $c['mobile'],
                'registration_date' => gmdate('d M Y', strtotime($c['created_at'])),
                'login_url' => email_base_url() . '/customer-login',
            ]);
            email_send_multipart($c['email'], $emailContent['subject'], $emailContent['html'], $emailContent['text'], 'info@visaagency.in');
        }
    } else {
        $view['state'] = $lookup['reason']; // 'expired' | 'used' | 'invalid'
        $view['customer'] = $lookup['customer'] ?? null;
    }
} elseif ($emailParam !== '') {
    $view['customer'] = customer_find_by_email($pdo, $emailParam);
    if ($view['customer'] && $view['customer']['status'] !== 'pending_verification') {
        // Already verified (e.g. link opened twice, or in a second tab
        // after the first one already activated it) -- don't walk them
        // through "verify again", just confirm it's done.
        $view['state'] = 'already-active';
    }
}

$displayEmail = $view['customer']['email'] ?? $emailParam;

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
            <div class="cauth-form-card cauth-center">
                <input type="hidden" id="pageCustomerCsrf" value="<?php echo htmlspecialchars(customer_csrf_token()); ?>">
                <div class="cauth-logo" style="justify-content:center;">
                    <a href="/"><img src="<?php echo htmlspecialchars($site_logo_black); ?>" alt="VISA AGENCY"></a>
                </div>

                <?php if ($view['state'] === 'success'): ?>
                    <div class="cauth-verify-icon is-success"><i class="fa-solid fa-circle-check"></i></div>
                    <span class="cauth-status-pill is-success">Email Verified Successfully</span>
                    <h2>You're All Set!</h2>
                    <p class="cauth-sub">Your email has been verified and your VISA AGENCY account is now active. A confirmation email is on its way to you.</p>
                    <a href="customer-login" class="cauth-btn cauth-btn-primary"><i class="fa-solid fa-arrow-right-to-bracket"></i> Login to My Account</a>

                <?php elseif ($view['state'] === 'already-active'): ?>
                    <div class="cauth-verify-icon is-success"><i class="fa-solid fa-circle-check"></i></div>
                    <span class="cauth-status-pill is-success">Email Verified Successfully</span>
                    <h2>Already Verified</h2>
                    <p class="cauth-sub">This account is already verified and active. You can log in now.</p>
                    <a href="customer-login" class="cauth-btn cauth-btn-primary"><i class="fa-solid fa-arrow-right-to-bracket"></i> Login to My Account</a>

                <?php elseif ($view['state'] === 'expired'): ?>
                    <div class="cauth-verify-icon is-error"><i class="fa-solid fa-clock"></i></div>
                    <h2>This Link Has Expired</h2>
                    <p class="cauth-sub">Verification links are valid for a limited time. Request a new one below and we'll send a fresh link right away.</p>
                    <?php if ($displayEmail): ?><div class="cauth-masked-email"><i class="fa-solid fa-envelope"></i> <?php echo htmlspecialchars(customer_mask_email($displayEmail)); ?></div><?php endif; ?>
                    <button type="button" class="cauth-btn cauth-btn-primary" id="resendBtn" data-email="<?php echo htmlspecialchars($displayEmail); ?>"><i class="fa-solid fa-paper-plane"></i> Resend Verification Email</button>
                    <p class="cauth-sub" style="margin-top:16px;"><a href="customer-login" class="cauth-link-muted">Back to Login</a></p>

                <?php elseif ($view['state'] === 'used'): ?>
                    <div class="cauth-verify-icon is-success"><i class="fa-solid fa-circle-check"></i></div>
                    <span class="cauth-status-pill is-success">Email Verified Successfully</span>
                    <h2>Already Verified</h2>
                    <p class="cauth-sub">This verification link has already been used. If your account is active, you can log in now.</p>
                    <a href="customer-login" class="cauth-btn cauth-btn-primary"><i class="fa-solid fa-arrow-right-to-bracket"></i> Login to My Account</a>

                <?php elseif ($view['state'] === 'invalid'): ?>
                    <div class="cauth-verify-icon is-error"><i class="fa-solid fa-triangle-exclamation"></i></div>
                    <h2>Invalid Verification Link</h2>
                    <p class="cauth-sub">This link doesn't look right. Please check the link in your email, or request a new one below.</p>
                    <div class="cauth-field" style="text-align:left;max-width:320px;margin:0 auto 14px;">
                        <label for="resendEmailInput">Email Address</label>
                        <div class="cauth-input-wrap">
                            <i class="fa-solid fa-envelope cauth-input-icon"></i>
                            <input type="email" id="resendEmailInput">
                        </div>
                    </div>
                    <button type="button" class="cauth-btn cauth-btn-primary" id="resendBtnManual"><i class="fa-solid fa-paper-plane"></i> Resend Verification Email</button>
                    <p class="cauth-sub" style="margin-top:16px;"><a href="customer-login" class="cauth-link-muted">Back to Login</a></p>

                <?php else: ?>
                    <div class="cauth-verify-icon"><i class="fa-solid fa-envelope-open-text"></i></div>
                    <span class="cauth-status-pill is-pending">Awaiting Email Verification</span>
                    <h2>Verify Your Email Address</h2>
                    <p class="cauth-sub">We've sent a verification link to your registered email address. Please check your inbox and click the verification button to activate your account.</p>
                    <?php if ($displayEmail): ?><div class="cauth-masked-email"><i class="fa-solid fa-envelope"></i> <?php echo htmlspecialchars(customer_mask_email($displayEmail)); ?></div><?php endif; ?>
                    <a href="https://mail.google.com/" target="_blank" rel="noopener" class="cauth-btn cauth-btn-primary"><i class="fa-solid fa-envelope-open"></i> Open My Email</a>
                    <p class="cauth-sub" style="margin-top:18px;margin-bottom:6px;">Didn't receive the email? Check your spam folder or request another verification email.</p>
                    <button type="button" class="cauth-btn cauth-btn-secondary" id="resendBtn" data-email="<?php echo htmlspecialchars($displayEmail); ?>"><i class="fa-solid fa-rotate"></i> Resend Verification Email</button>
                    <p class="cauth-sub" style="margin-top:16px;"><a href="customer-login" class="cauth-link-muted">Back to Login</a></p>
                <?php endif; ?>

                <div class="cauth-alert cauth-alert-success" id="resendAlert" role="status" hidden></div>
            </div>
        </div>
    </div>
</div>

<script src="assets/js/jquery-3.7.1.min.js"></script>
<script src="assets/js/customer-auth.js<?php echo function_exists('va_asset_v') ? va_asset_v('assets/js/customer-auth.js') : ''; ?>"></script>
    </body>
</html>
