<?php
/**
 * Support -- list of the partner's own tickets + a form to open a new one.
 * Mirrors customer-support.php's pattern exactly (same ticket/message
 * shape, same "every ticket emails the internal staff inbox" limitation --
 * there is no dedicated staff support-inbox UI yet). Direct chat with a
 * Relationship Manager already exists separately as b2b-messages.php; this
 * page is for formal, trackable tickets instead.
 */
$PP_PAGE_TITLE = 'Support';
$PP_ACTIVE_NAV = 'support';
require __DIR__ . '/includes/partner-layout-top.php';
require_once __DIR__ . '/includes/site-contact.php';

$tickets = b2b_support_list_tickets($pdo, partner_id());
$openCount = count(array_filter($tickets, fn($t) => $t['status'] !== 'Resolved'));
$resolvedCount = count($tickets) - $openCount;
?>
<div class="pp-page-header">
    <div>
        <h1 class="pp-page-title">Support &amp; Assistance</h1>
        <p class="pp-page-subtitle">Raise a formal ticket, or message your Relationship Manager directly.</p>
    </div>
</div>

<div class="pp-summary-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:20px;">
    <a href="<?php echo htmlspecialchars($site_whatsapp_url); ?>" target="_blank" rel="noopener" class="pp-card" style="display:flex;align-items:center;gap:12px;"><i class="fa-brands fa-whatsapp" style="font-size:20px;color:var(--theme);"></i><div><div style="font-weight:700;color:var(--header);">WhatsApp Support</div><div style="font-size:12px;color:var(--text);">Chat with our team</div></div></a>
    <a href="tel:<?php echo htmlspecialchars($site_phone_e164); ?>" class="pp-card" style="display:flex;align-items:center;gap:12px;"><i class="fa-solid fa-phone" style="font-size:18px;color:var(--theme);"></i><div><div style="font-weight:700;color:var(--header);"><?php echo htmlspecialchars($site_phone_display); ?></div><div style="font-size:12px;color:var(--text);">Call us</div></div></a>
    <a href="b2b-messages.php" class="pp-card" style="display:flex;align-items:center;gap:12px;"><i class="fa-solid fa-comments" style="font-size:18px;color:var(--theme);"></i><div><div style="font-weight:700;color:var(--header);">Message Your RM</div><div style="font-size:12px;color:var(--text);">Direct chat</div></div></a>
    <button type="button" id="newTicketBtn" class="pp-card" style="display:flex;align-items:center;gap:12px;border:none;text-align:left;width:100%;font:inherit;cursor:pointer;"><i class="fa-solid fa-ticket" style="font-size:18px;color:var(--theme);"></i><div><div style="font-weight:700;color:var(--header);">Raise a Support Ticket</div><div style="font-size:12px;color:var(--text);">Open a ticket</div></div></button>
</div>

<div class="pp-card" id="newTicketCard" style="display:none;">
    <h2 style="margin-top:0;">Open a New Ticket</h2>
    <form id="newTicketForm" method="post">
        <?php echo b2b_csrf_field(); ?>
        <div style="margin-bottom:14px;">
            <label style="display:block;font-size:12.5px;font-weight:600;margin-bottom:5px;">Subject</label>
            <input type="text" name="subject" maxlength="150" required style="width:100%;border:1px solid var(--border);border-radius:8px;padding:9px 12px;font-family:inherit;font-size:13px;">
            <div class="pp-form-note is-error" data-error-for="subject"></div>
        </div>
        <div style="margin-bottom:14px;">
            <label style="display:block;font-size:12.5px;font-weight:600;margin-bottom:5px;">Message</label>
            <textarea name="message" rows="4" required style="width:100%;border:1px solid var(--border);border-radius:8px;padding:9px 12px;font-family:inherit;font-size:13px;"></textarea>
            <div class="pp-form-note is-error" data-error-for="message"></div>
        </div>
        <div style="display:flex;gap:10px;">
            <button type="submit" class="pp-btn pp-btn-primary" id="submitTicketBtn"><i class="fa-solid fa-paper-plane"></i> Submit Ticket</button>
            <button type="button" class="pp-btn pp-btn-secondary" id="cancelNewTicketBtn">Cancel</button>
        </div>
        <div class="pp-form-note" id="newTicketBanner"></div>
    </form>
</div>

<div class="pp-card">
    <h2 style="margin-top:0;">My Support Tickets (<?php echo count($tickets); ?>)</h2>
    <?php if (!$tickets): ?>
    <p class="pp-empty-note">No support tickets yet.</p>
    <?php else: ?>
    <div class="pp-table-wrap">
    <table class="pp-table">
        <thead><tr><th>Ticket</th><th>Subject</th><th>Status</th><th>Last Updated</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($tickets as $t): ?>
            <tr>
                <td><?php echo htmlspecialchars($t['ticket_ref']); ?></td>
                <td><?php echo htmlspecialchars($t['subject']); ?></td>
                <td><span class="pp-status-badge <?php echo $t['status'] === 'Resolved' ? 'status-ticket-resolved' : 'status-ticket-open'; ?>"><?php echo htmlspecialchars($t['status']); ?></span></td>
                <td><?php echo htmlspecialchars(gmdate('d M Y', strtotime($t['updated_at']))); ?></td>
                <td><a href="b2b-support-ticket.php?id=<?php echo (int) $t['id']; ?>">View &rarr;</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<script>
var newBtn = document.getElementById('newTicketBtn');
var newCard = document.getElementById('newTicketCard');
newBtn.addEventListener('click', function () { newCard.style.display = 'block'; newBtn.style.display = 'none'; });
document.getElementById('cancelNewTicketBtn').addEventListener('click', function () { newCard.style.display = 'none'; newBtn.style.display = 'inline-flex'; });

document.getElementById('newTicketForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var form = this;
    var banner = document.getElementById('newTicketBanner');
    var btn = document.getElementById('submitTicketBtn');
    form.querySelectorAll('[data-error-for]').forEach(function (el) { el.textContent = ''; });
    btn.disabled = true;
    fetch('b2b-support-create-handler.php', { method: 'POST', body: new FormData(form) })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.success) {
                window.location.href = 'b2b-support-ticket.php?id=' + data.ticket_id;
            } else {
                btn.disabled = false;
                banner.className = 'pp-form-note is-error';
                banner.textContent = data.message;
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
            banner.className = 'pp-form-note is-error';
            banner.textContent = 'Something went wrong. Please try again.';
        });
});
</script>

<?php require __DIR__ . '/includes/partner-layout-bottom.php'; ?>
