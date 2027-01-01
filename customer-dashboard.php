<?php
/**
 * Minimal authenticated landing page -- the redirect target after a
 * successful customer login (see TEST 8 in the brief). Deliberately not
 * a full CRM-linked portal (enquiry list, document manager, etc.): no
 * customer-to-enquiry linking exists anywhere in this codebase yet, so
 * building dashboard widgets against data that isn't actually wired up
 * would just be decorative fiction. This page is honest about what's
 * real today -- who you are, your account details, and links to the
 * site's existing real functionality (track an application, start an
 * enquiry, check a document checklist) -- and is the natural place a
 * future real dashboard would be built out from.
 */
$page_noindex = true;
$page_title = "My Account &ndash; Visa Agency";
$page_description = "Your VISA AGENCY customer account.";
require_once __DIR__ . '/includes/customer-db.php';
require_once __DIR__ . '/includes/customer-auth.php';

customer_require_login();

$pdo = customer_db();
$customer = customer_find_by_id($pdo, customer_session_id());
if (!$customer) {
    customer_logout();
    header('Location: customer-login');
    exit;
}

include __DIR__ . '/includes/head-meta.php';
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

<div class="cauth-page" style="min-height:auto;">
    <div style="max-width:880px;margin:0 auto;padding:48px 24px;font-family:'Montserrat',Arial,sans-serif;">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-bottom:28px;">
            <div>
                <p style="margin:0 0 4px;font-size:12.5px;font-weight:700;letter-spacing:0.04em;text-transform:uppercase;color:var(--brand-gold);">My Account</p>
                <h1 style="font-family:'Playfair Display',Georgia,serif;font-size:28px;color:var(--theme);margin:0;">Welcome, <?php echo htmlspecialchars(explode(' ', $customer['full_name'])[0]); ?></h1>
            </div>
            <a href="customer-logout.php" class="cauth-btn cauth-btn-secondary" style="width:auto;padding:11px 20px;"><i class="fa-solid fa-arrow-right-from-bracket"></i> Logout</a>
        </div>

        <div style="background:#fff;border:1px solid var(--border);border-radius:16px;padding:28px;margin-bottom:24px;box-shadow:0 10px 30px rgba(16,24,40,0.06);">
            <h2 style="font-family:'Playfair Display',Georgia,serif;font-size:18px;color:var(--theme);margin:0 0 18px;">Account Details</h2>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:18px;">
                <div style="min-width:0;overflow-wrap:break-word;">
                    <p style="margin:0 0 4px;font-size:11.5px;color:var(--text);text-transform:uppercase;letter-spacing:0.03em;">Customer ID</p>
                    <p style="margin:0;font-weight:700;color:var(--header);"><?php echo htmlspecialchars($customer['customer_ref']); ?></p>
                </div>
                <div style="min-width:0;overflow-wrap:break-word;">
                    <p style="margin:0 0 4px;font-size:11.5px;color:var(--text);text-transform:uppercase;letter-spacing:0.03em;">Email</p>
                    <p style="margin:0;font-weight:700;color:var(--header);"><?php echo htmlspecialchars($customer['email']); ?></p>
                </div>
                <div style="min-width:0;overflow-wrap:break-word;">
                    <p style="margin:0 0 4px;font-size:11.5px;color:var(--text);text-transform:uppercase;letter-spacing:0.03em;">Mobile</p>
                    <p style="margin:0;font-weight:700;color:var(--header);"><?php echo htmlspecialchars($customer['country_code'] . ' ' . $customer['mobile']); ?></p>
                </div>
                <div style="min-width:0;overflow-wrap:break-word;">
                    <p style="margin:0 0 4px;font-size:11.5px;color:var(--text);text-transform:uppercase;letter-spacing:0.03em;">Member Since</p>
                    <p style="margin:0;font-weight:700;color:var(--header);"><?php echo htmlspecialchars(gmdate('d M Y', strtotime($customer['created_at']))); ?></p>
                </div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:18px;">
            <a href="track-application" style="display:block;background:#fff;border:1px solid var(--border);border-radius:14px;padding:22px;text-decoration:none;box-shadow:0 10px 30px rgba(16,24,40,0.06);">
                <i class="fa-solid fa-location-dot" style="color:var(--brand-gold);font-size:22px;"></i>
                <h3 style="font-size:15px;color:var(--header);margin:12px 0 6px;">Track Your Application</h3>
                <p style="font-size:13px;color:var(--text);margin:0;">Check the status of an existing visa enquiry.</p>
            </a>
            <a href="contact" style="display:block;background:#fff;border:1px solid var(--border);border-radius:14px;padding:22px;text-decoration:none;box-shadow:0 10px 30px rgba(16,24,40,0.06);">
                <i class="fa-solid fa-circle-plus" style="color:var(--brand-gold);font-size:22px;"></i>
                <h3 style="font-size:15px;color:var(--header);margin:12px 0 6px;">Start a New Enquiry</h3>
                <p style="font-size:13px;color:var(--text);margin:0;">Begin a new visa application with our team.</p>
            </a>
            <a href="/" style="display:block;background:#fff;border:1px solid var(--border);border-radius:14px;padding:22px;text-decoration:none;box-shadow:0 10px 30px rgba(16,24,40,0.06);">
                <i class="fa-solid fa-magnifying-glass" style="color:var(--brand-gold);font-size:22px;"></i>
                <h3 style="font-size:15px;color:var(--header);margin:12px 0 6px;">Check Visa Requirements</h3>
                <p style="font-size:13px;color:var(--text);margin:0;">Search destination-specific checklists and requirements.</p>
            </a>
        </div>
    </div>
</div>

    </body>
</html>
