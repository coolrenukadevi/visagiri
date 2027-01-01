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

function cp_ticket_status_class(string $status): string
{
    return $status === 'Resolved' ? 'cp-status-completed' : 'cp-status-open';
}
?>
<div class="cp-page-head">
    <div>
        <h1>Support</h1>
        <p>Have a question about your enquiry, application or account? Open a ticket and our team will get back to you by email.</p>
    </div>
    <button type="button" class="cp-btn cp-btn-primary" id="newTicketBtn"><i class="fa-solid fa-plus"></i> New Ticket</button>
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
    <div class="cp-card-head"><h2>Your Tickets (<?php echo count($tickets); ?>)</h2></div>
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
