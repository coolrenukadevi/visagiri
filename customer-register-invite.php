<?php
/**
 * Landing page for the link in the Guest Registration Invite email
 * (includes/email/guest-registration-invite.php). Never creates or
 * activates an account itself -- it only validates the single-use
 * token, then hands the visitor into the real, existing
 * customer-signup.php form with their name/email/mobile prefilled
 * (via a short-lived session value, not a URL query string, so none
 * of it leaks through a referrer header or a server log).
 *
 * Token is consumed (marked used) the moment it's found valid here,
 * making the link single-use the way the email promises -- a second
 * click after that lands on the "used" branch below rather than
 * prefilling the form again.
 */
$page_noindex = true;
$page_title = "Complete Your Registration &ndash; Visa Agency";
$page_description = "Finish creating your VISA AGENCY customer account.";
require_once __DIR__ . '/includes/customer-db.php';

$pdo = customer_db();
$token = trim((string) ($_GET['token'] ?? ''));

$view = ['state' => 'invalid'];

if ($token !== '') {
    $lookup = guest_registration_invite_lookup($pdo, $token);
    if ($lookup['ok']) {
        $invite = $lookup['invite'];

        // Race guard: someone may have registered separately (or this
        // same enquiry may already have been claimed by an existing
        // account) between the invite being sent and this click --
        // never create a second account for an email that already has
        // one; send them to log in instead.
        $existingAccount = customer_find_by_email($pdo, $invite['email']);
        if ($existingAccount) {
            guest_registration_invite_consume($pdo, (int) $invite['id']);
            $view = ['state' => 'account-exists', 'email' => $invite['email']];
        } else {
            guest_registration_invite_consume($pdo, (int) $invite['id']);
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['guest_invite_prefill'] = [
                'full_name' => $invite['full_name'],
                'email' => $invite['email'],
                'country_code' => $invite['country_code'],
                'mobile' => $invite['mobile'],
            ];
            header('Location: customer-signup.php');
            exit;
        }
    } else {
        $view = ['state' => $lookup['reason'], 'email' => $lookup['invite']['email'] ?? null]; // 'expired' | 'used' | 'invalid'
    }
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
            <div class="cauth-form-card cauth-center">
                <div class="cauth-logo" style="justify-content:center;">
                    <a href="/"><img src="<?php echo htmlspecialchars($site_logo_black); ?>" alt="VISA AGENCY"></a>
                </div>

                <?php if ($view['state'] === 'account-exists'): ?>
                    <div class="cauth-verify-icon is-success"><i class="fa-solid fa-circle-check"></i></div>
                    <h2>You Already Have an Account</h2>
                    <p class="cauth-sub">An account already exists for <?php echo $view['email'] ? htmlspecialchars(customer_mask_email($view['email'])) : 'this email address'; ?>. Please log in -- your enquiry will appear in My Enquiries once you do.</p>
                    <a href="customer-login" class="cauth-btn cauth-btn-primary"><i class="fa-solid fa-arrow-right-to-bracket"></i> Login to My Account</a>
                    <p class="cauth-sub" style="margin-top:16px;"><a href="customer-forgot-password" class="cauth-link-muted">Forgot your password?</a></p>

                <?php elseif ($view['state'] === 'expired'): ?>
                    <div class="cauth-verify-icon is-error"><i class="fa-solid fa-clock"></i></div>
                    <h2>This Invitation Has Expired</h2>
                    <p class="cauth-sub">Registration invitation links are valid for 7 days. You can still create your account any time -- your enquiry stays safely on file either way.</p>
                    <a href="customer-signup" class="cauth-btn cauth-btn-primary"><i class="fa-solid fa-user-plus"></i> Create My Account</a>
                    <p class="cauth-sub" style="margin-top:16px;"><a href="track-application" class="cauth-link-muted">Track My Enquiry Instead</a></p>

                <?php elseif ($view['state'] === 'used'): ?>
                    <div class="cauth-verify-icon is-success"><i class="fa-solid fa-circle-check"></i></div>
                    <h2>This Link Has Already Been Used</h2>
                    <p class="cauth-sub">This invitation link has already been opened once. If you completed your registration, please log in -- otherwise you can start again below.</p>
                    <a href="customer-login" class="cauth-btn cauth-btn-primary"><i class="fa-solid fa-arrow-right-to-bracket"></i> Login to My Account</a>
                    <p class="cauth-sub" style="margin-top:16px;"><a href="customer-signup" class="cauth-link-muted">Create a New Account Instead</a></p>

                <?php else: ?>
                    <div class="cauth-verify-icon is-error"><i class="fa-solid fa-triangle-exclamation"></i></div>
                    <h2>Invalid Invitation Link</h2>
                    <p class="cauth-sub">This link doesn't look right. You can still create your free account or log in directly below.</p>
                    <a href="customer-signup" class="cauth-btn cauth-btn-primary"><i class="fa-solid fa-user-plus"></i> Create My Account</a>
                    <p class="cauth-sub" style="margin-top:16px;"><a href="customer-login" class="cauth-link-muted">Back to Login</a></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
    </body>
</html>
