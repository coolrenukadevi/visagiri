<?php
/**
 * Landing page for the link in customer-email-change-confirmation.php's
 * email. Mirrors customer-verify-email.php's state-machine/markup
 * pattern. Possession of the emailed link is the proof of access to the
 * new inbox -- same security model as the original signup verification
 * link -- so this works whether or not the customer is currently logged
 * in; it doesn't re-check the session against the token's owner.
 */
$page_noindex = true;
$page_title = "Confirm Email Change &ndash; Visa Agency";
$page_description = "Confirm your new email address for your VISA AGENCY customer account.";
require_once __DIR__ . '/includes/customer-db.php';

$pdo = customer_db();
$token = trim((string) ($_GET['token'] ?? ''));

$state = 'invalid';
$newEmail = null;

if ($token !== '') {
    $lookup = customer_lookup_token($pdo, $token, 'change_email');
    if ($lookup['ok']) {
        $customer = $lookup['customer'];
        if ($customer['pending_email']) {
            $newEmail = $customer['pending_email'];
            customer_confirm_email_change($pdo, (int) $customer['id']);
            customer_consume_token($pdo, $lookup['token']['id']);
            $state = 'success';
        } else {
            // Token valid but pending_email already cleared -- either
            // already confirmed via this same link, or superseded by a
            // newer change request.
            customer_consume_token($pdo, $lookup['token']['id']);
            $state = 'already-done';
        }
    } else {
        $state = $lookup['reason']; // 'expired' | 'used' | 'invalid'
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

                <?php if ($state === 'success'): ?>
                    <div class="cauth-verify-icon is-success"><i class="fa-solid fa-circle-check"></i></div>
                    <span class="cauth-status-pill is-success">Email Updated</span>
                    <h2>Your Login Email Has Been Updated</h2>
                    <p class="cauth-sub">You can now log in using <strong><?php echo htmlspecialchars($newEmail); ?></strong>.</p>
                    <a href="customer-login" class="cauth-btn cauth-btn-primary"><i class="fa-solid fa-arrow-right-to-bracket"></i> Login to My Account</a>

                <?php elseif ($state === 'already-done'): ?>
                    <div class="cauth-verify-icon is-success"><i class="fa-solid fa-circle-check"></i></div>
                    <span class="cauth-status-pill is-success">Already Confirmed</span>
                    <h2>This Email Change Was Already Confirmed</h2>
                    <p class="cauth-sub">No further action is needed.</p>
                    <a href="customer-profile.php" class="cauth-btn cauth-btn-primary"><i class="fa-solid fa-user"></i> Go to My Profile</a>

                <?php elseif ($state === 'expired'): ?>
                    <div class="cauth-verify-icon is-error"><i class="fa-solid fa-clock"></i></div>
                    <h2>This Link Has Expired</h2>
                    <p class="cauth-sub">Please log in and request the email change again from My Profile.</p>
                    <a href="customer-login" class="cauth-btn cauth-btn-primary"><i class="fa-solid fa-arrow-right-to-bracket"></i> Login</a>

                <?php elseif ($state === 'used'): ?>
                    <div class="cauth-verify-icon is-success"><i class="fa-solid fa-circle-check"></i></div>
                    <span class="cauth-status-pill is-success">Already Confirmed</span>
                    <h2>This Link Has Already Been Used</h2>
                    <p class="cauth-sub">If your email was changed successfully, you can log in with your new address now.</p>
                    <a href="customer-login" class="cauth-btn cauth-btn-primary"><i class="fa-solid fa-arrow-right-to-bracket"></i> Login</a>

                <?php else: ?>
                    <div class="cauth-verify-icon is-error"><i class="fa-solid fa-triangle-exclamation"></i></div>
                    <h2>Invalid Confirmation Link</h2>
                    <p class="cauth-sub">This link doesn't look right. Please log in and request the email change again from My Profile.</p>
                    <a href="customer-login" class="cauth-btn cauth-btn-primary"><i class="fa-solid fa-arrow-right-to-bracket"></i> Login</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
    </body>
</html>
