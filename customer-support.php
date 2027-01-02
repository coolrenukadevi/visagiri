<?php
/**
 * Support -- list of the customer's own tickets + a form to open a new
 * one. There is no dedicated staff-facing support inbox UI yet (see
 * includes/customer-support-db.php) -- every new ticket/reply emails
 * the internal staff inbox instead, same as every other internal
 * notification in this codebase.
 */
require_once __DIR__ . '/includes/customer-support-db.php';

$CP_PAGE_TITLE = 'Support';
$CP_ACTIVE_NAV = 'support';
$CP_BREADCRUMB = [['label' => 'Support']];
require_once __DIR__ . '/includes/customer-portal-top.php';

$pdo = customer_support_db();
$customerId = (int) $cpCustomer['id'];

$tickets = customer_support_list_tickets($pdo, $customerId);
$openCount = count(array_filter($tickets, fn($t) => $t['status'] !== 'Resolved'));
$resolvedCount = count($tickets) - $openCount;

function cp_ticket_status_class(string $status): string
{
    return $status === 'Resolved' ? 'cp-status-completed' : 'cp-status-open';
}
?>
<div class="cp-page-head">
    <div>
        <h1>Support & Assistance</h1>
        <p>Our team is here to help you throughout your visa and travel journey.</p>
    </div>
    <div class="cp-card" style="margin:0;padding:10px 16px;">
        <div class="cp-form-hint"><i class="fa-solid fa-clock" style="color:var(--brand-gold);margin-right:5px;"></i>Support Hours</div>
        <div style="font-size:12.5px;font-weight:700;color:var(--header);"><?php echo $site_hours; ?></div>
    </div>
</div>

<div class="cp-summary-grid" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr));">
    <a href="<?php echo htmlspecialchars($site_whatsapp_url); ?>" target="_blank" rel="noopener" class="cp-summary-card"><div class="cp-summary-icon"><i class="fa-brands fa-whatsapp"></i></div><div><div style="font-size:14px;font-weight:700;color:var(--header);">WhatsApp Support</div><div class="cp-summary-label">Chat with our team</div></div></a>
    <a href="tel:<?php echo htmlspecialchars($site_phone_e164); ?>" class="cp-summary-card"><div class="cp-summary-icon"><i class="fa-solid fa-phone"></i></div><div><div style="font-size:14px;font-weight:700;color:var(--header);">Call Us</div><div class="cp-summary-label"><?php echo htmlspecialchars($site_phone_display); ?></div></div></a>
    <button type="button" class="cp-summary-card" id="newTicketBtn" style="border:none;text-align:left;width:100%;font:inherit;"><div class="cp-summary-icon"><i class="fa-solid fa-ticket"></i></div><div><div style="font-size:14px;font-weight:700;color:var(--header);">Raise a Support Request</div><div class="cp-summary-label">Open a ticket</div></div></button>
</div>

<div class="cp-split-layout cp-split-layout-saved">
<div>
<div class="cp-summary-grid" style="margin-bottom:16px;">
    <div class="cp-summary-card" style="cursor:default;"><div class="cp-summary-icon"><i class="fa-solid fa-headset"></i></div><div><div class="cp-summary-count"><?php echo count($tickets); ?></div><div class="cp-summary-label">All Tickets</div></div></div>
    <div class="cp-summary-card" style="cursor:default;"><div class="cp-summary-icon"><i class="fa-solid fa-hourglass-half"></i></div><div><div class="cp-summary-count"><?php echo $openCount; ?></div><div class="cp-summary-label">Open</div></div></div>
    <div class="cp-summary-card" style="cursor:default;"><div class="cp-summary-icon"><i class="fa-solid fa-circle-check"></i></div><div><div class="cp-summary-count"><?php echo $resolvedCount; ?></div><div class="cp-summary-label">Resolved</div></div></div>
</div>

<div class="cp-card" id="newTicketCard" style="display:none;">
    <div class="cp-card-head"><h2>Open a New Ticket</h2></div>
    <form id="newTicketForm" method="post">
        <div class="cp-form-grid">
            <div class="cp-form-group is-wide">
                <label class="cp-form-label">Subject</label>
                <input type="text" name="subject" class="cp-form-input" maxlength="150" required>
                <div class="cp-form-error-text" data-error-for="subject"></div>
            </div>
            <div class="cp-form-group is-wide">
                <label class="cp-form-label">Message</label>
                <textarea name="message" class="cp-form-input" rows="4" required></textarea>
                <div class="cp-form-error-text" data-error-for="message"></div>
            </div>
        </div>
        <div class="cp-form-actions">
            <button type="submit" class="cp-btn cp-btn-primary" id="submitTicketBtn"><i class="fa-solid fa-paper-plane"></i> Submit Ticket</button>
            <button type="button" class="cp-btn cp-btn-secondary" id="cancelNewTicketBtn">Cancel</button>
        </div>
        <div class="cp-form-banner" id="newTicketBanner"></div>
    </form>
</div>

<div class="cp-card">
    <div class="cp-card-head"><h2>My Support Tickets (<?php echo count($tickets); ?>)</h2></div>
    <?php if (!$tickets): ?>
    <div class="cp-empty"><i class="fa-solid fa-headset"></i>No support tickets yet.</div>
    <?php else: ?>
    <div class="cp-table-wrap">
    <table class="cp-table">
        <thead><tr><th>Ticket</th><th>Subject</th><th>Status</th><th>Last Updated</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($tickets as $t): ?>
            <tr>
                <td><?php echo htmlspecialchars($t['ticket_ref']); ?></td>
                <td><?php echo htmlspecialchars($t['subject']); ?></td>
                <td><span class="cp-status-pill <?php echo cp_ticket_status_class($t['status']); ?>"><?php echo htmlspecialchars($t['status']); ?></span></td>
                <td><?php echo htmlspecialchars(gmdate('d M Y', strtotime($t['updated_at']))); ?></td>
                <td><a href="customer-support-ticket.php?id=<?php echo (int) $t['id']; ?>" class="cp-row-link">View &rarr;</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>
</div>

<div>
    <div class="cp-card">
        <div class="cp-profile-section-title" style="font-size:14px;">Frequently Asked Questions</div>
        <div style="display:flex;flex-direction:column;gap:2px;margin-top:8px;">
            <a href="customer-checklists.php" class="cp-quick-link-row"><span><i class="fa-solid fa-clipboard-check"></i> Visa Checklist Guide</span><i class="fa-solid fa-chevron-right"></i></a>
            <a href="customer-applications.php" class="cp-quick-link-row"><span><i class="fa-solid fa-passport"></i> Application Tracking</span><i class="fa-solid fa-chevron-right"></i></a>
            <a href="customer-documents.php" class="cp-quick-link-row"><span><i class="fa-solid fa-cloud-arrow-up"></i> Document Upload Guide</span><i class="fa-solid fa-chevron-right"></i></a>
            <a href="visa-faqs" class="cp-quick-link-row"><span><i class="fa-solid fa-circle-question"></i> General Visa FAQs</span><i class="fa-solid fa-chevron-right"></i></a>
        </div>
    </div>

    <div class="cp-card">
        <div class="cp-profile-section-title" style="font-size:14px;">Contact Information</div>
        <div style="display:flex;flex-direction:column;gap:12px;margin-top:10px;font-size:12.5px;">
            <div><i class="fa-solid fa-phone" style="color:var(--brand-gold);margin-right:6px;"></i><strong><?php echo htmlspecialchars($site_phone_display); ?></strong></div>
            <div><i class="fa-solid fa-envelope" style="color:var(--brand-gold);margin-right:6px;"></i><strong><?php echo htmlspecialchars($site_email); ?></strong></div>
            <div><i class="fa-solid fa-location-dot" style="color:var(--brand-gold);margin-right:6px;"></i><?php echo htmlspecialchars($site_address); ?></div>
        </div>
    </div>
</div>
</div>

<script>
var newBtn = document.getElementById('newTicketBtn');
var newCard = document.getElementById('newTicketCard');
newBtn.addEventListener('click', function () { newCard.style.display = 'block'; newBtn.style.display = 'none'; });

(function () {
    var params = new URLSearchParams(window.location.search);
    var prefillSubject = params.get('subject');
    if (prefillSubject) {
        document.querySelector('#newTicketForm [name="subject"]').value = prefillSubject;
        newCard.style.display = 'block';
        newBtn.style.display = 'none';
        document.querySelector('#newTicketForm [name="message"]').focus();
    }
})();
document.getElementById('cancelNewTicketBtn').addEventListener('click', function () { newCard.style.display = 'none'; newBtn.style.display = 'inline-flex'; });

document.getElementById('newTicketForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var form = this;
    var banner = document.getElementById('newTicketBanner');
    var btn = document.getElementById('submitTicketBtn');
    form.querySelectorAll('[data-error-for]').forEach(function (el) { el.textContent = ''; });
    btn.disabled = true;
    fetch('customer-support-create-handler.php', { method: 'POST', body: new FormData(form) })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.success) {
                window.location.href = 'customer-support-ticket.php?id=' + data.ticket_id;
            } else {
                btn.disabled = false;
                banner.className = 'cp-form-banner is-error';
                banner.textContent = data.message;
                banner.style.display = 'block';
                if (data.errors) {
                    Object.keys(data.errors).forEach(function (field) {
                        var el = form.querySelector('[data-error-for="' + field + '"]');
                        if (el) { el.textContent = data.errors[field]; }
                    });
                }
            }
        })
        .catch(function () {
            btn.disabled = false;
            banner.className = 'cp-form-banner is-error';
            banner.textContent = 'Something went wrong. Please try again.';
            banner.style.display = 'block';
        });
});
</script>

<?php require_once __DIR__ . '/includes/customer-portal-bottom.php'; ?>
