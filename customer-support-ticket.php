<?php
/**
 * Single support-ticket thread -- real messages only, ownership checked
 * before the shared portal shell renders any HTML (same pattern as
 * customer-enquiry-detail.php/customer-checklist-detail.php) so a bad
 * or foreign ?id= gets a real 404, not a 200 with a message inside it.
 */
require_once __DIR__ . '/includes/customer-support-db.php';
require_once __DIR__ . '/includes/customer-auth.php';

customer_require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$customerId = customer_session_id();
$pdo = customer_support_db();
$ticket = $id ? customer_support_find_ticket($pdo, $id, $customerId) : null;

if (!$ticket) {
    http_response_code(404);
    $CP_PAGE_TITLE = 'Not Found';
    require_once __DIR__ . '/includes/customer-portal-top.php';
    ?>
    <div class="cp-page-head"><div><h1>Not Found</h1><p>This ticket doesn't exist or isn't linked to your account.</p></div></div>
    <a href="customer-support.php" class="cp-btn cp-btn-secondary">&larr; Back to Support</a>
    <?php
    require_once __DIR__ . '/includes/customer-portal-bottom.php';
    exit;
}

$CP_PAGE_TITLE = $ticket['ticket_ref'];
$CP_ACTIVE_NAV = 'support';
$CP_BREADCRUMB = [['label' => 'Support', 'href' => 'customer-support.php'], ['label' => $ticket['ticket_ref']]];
require_once __DIR__ . '/includes/customer-portal-top.php';

$messages = customer_support_messages($pdo, (int) $ticket['id']);
?>
<div class="cp-page-head">
    <div>
        <h1><?php echo htmlspecialchars($ticket['subject']); ?></h1>
        <p><?php echo htmlspecialchars($ticket['ticket_ref']); ?> &middot; Opened <?php echo htmlspecialchars(gmdate('d M Y', strtotime($ticket['created_at']))); ?></p>
    </div>
    <span class="cp-status-pill <?php echo $ticket['status'] === 'Resolved' ? 'cp-status-completed' : 'cp-status-open'; ?>"><?php echo htmlspecialchars($ticket['status']); ?></span>
</div>

<div class="cp-card" style="padding-bottom:0;">
    <div class="cp-detail-tabs">
        <button type="button" class="cp-detail-tab is-active" data-panel-tab="conversation">Conversation (<?php echo count($messages); ?>)</button>
        <button type="button" class="cp-detail-tab" data-panel-tab="info">Ticket Info</button>
    </div>

    <div class="cp-detail-tab-panel is-active" data-panel-content="conversation" style="padding:20px 4px;">
        <div style="display:flex;flex-direction:column;gap:14px;">
            <?php foreach ($messages as $m): ?>
            <div style="padding:12px 14px;border-radius:10px;background:<?php echo $m['sender_type'] === 'customer' ? 'var(--bg)' : '#fff'; ?>;border:1px solid var(--border);">
                <div style="font-size:11.5px;font-weight:700;color:var(--header);margin-bottom:4px;"><?php echo $m['sender_type'] === 'customer' ? htmlspecialchars($cpCustomer['full_name']) : 'VISA AGENCY Support'; ?> <span style="font-weight:400;color:var(--text);">&middot; <?php echo htmlspecialchars(gmdate('d M Y, g:i A', strtotime($m['created_at']))); ?></span></div>
                <div style="font-size:13px;color:var(--header);white-space:pre-wrap;"><?php echo htmlspecialchars($m['message']); ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if ($ticket['status'] !== 'Resolved'): ?>
        <div style="margin-top:20px;padding-top:18px;border-top:1px solid var(--border);">
            <form id="replyForm" method="post">
                <div class="cp-form-group">
                    <label class="cp-form-label">Add a Reply</label>
                    <textarea name="message" class="cp-form-input" rows="3" required></textarea>
                    <div class="cp-form-error-text" data-error-for="message"></div>
                </div>
                <div class="cp-form-actions">
                    <button type="submit" class="cp-btn cp-btn-primary" id="replyBtn"><i class="fa-solid fa-paper-plane"></i> Send Reply</button>
                    <button type="button" class="cp-btn cp-btn-secondary" id="closeTicketBtn">Mark as Resolved</button>
                </div>
                <div class="cp-form-banner" id="replyBanner"></div>
            </form>
        </div>
        <?php else: ?>
        <div class="cp-form-hint" style="margin-top:18px;">This ticket is marked resolved. Open a new ticket if you need further help.</div>
        <?php endif; ?>
    </div>

    <div class="cp-detail-tab-panel" data-panel-content="info" style="padding:20px 4px;">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:16px;font-size:13px;">
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Ticket Reference</div><strong><?php echo htmlspecialchars($ticket['ticket_ref']); ?></strong></div>
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Status</div><strong><?php echo htmlspecialchars($ticket['status']); ?></strong></div>
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Opened</div><strong><?php echo htmlspecialchars(gmdate('d M Y, g:i A', strtotime($ticket['created_at']))); ?></strong></div>
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Last Updated</div><strong><?php echo htmlspecialchars(gmdate('d M Y, g:i A', strtotime($ticket['updated_at']))); ?></strong></div>
            <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Messages</div><strong><?php echo count($messages); ?></strong></div>
        </div>
        <div class="cp-form-hint" style="margin-top:18px;">There's no file-attachment feature for support tickets yet -- if you need to share a document, mention it in your reply and our team will follow up by email.</div>
    </div>
</div>

<script>
(function () {
    var tabs = document.querySelectorAll('.cp-detail-tab');
    var panels = document.querySelectorAll('.cp-detail-tab-panel');
    tabs.forEach(function (t) {
        t.addEventListener('click', function () {
            tabs.forEach(function (x) { x.classList.toggle('is-active', x === t); });
            panels.forEach(function (p) { p.classList.toggle('is-active', p.dataset.panelContent === t.dataset.panelTab); });
        });
    });
})();
</script>

<script>
var ticketId = <?php echo (int) $ticket['id']; ?>;
var csrfMeta = document.querySelector('meta[name="customer-csrf-token"]');

var replyForm = document.getElementById('replyForm');
if (replyForm) {
    replyForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var banner = document.getElementById('replyBanner');
        var btn = document.getElementById('replyBtn');
        btn.disabled = true;
        var fd = new FormData(replyForm);
        fd.append('ticket_id', ticketId);
        fetch('customer-support-reply-handler.php', { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                btn.disabled = false;
                if (data.success) {
                    window.location.reload();
                } else {
                    banner.className = 'cp-form-banner is-error';
                    banner.textContent = data.message;
                    banner.style.display = 'block';
                }
            })
            .catch(function () {
                btn.disabled = false;
                banner.className = 'cp-form-banner is-error';
                banner.textContent = 'Something went wrong. Please try again.';
                banner.style.display = 'block';
            });
    });

    document.getElementById('closeTicketBtn').addEventListener('click', function () {
        if (!confirm('Mark this ticket as resolved?')) { return; }
        var fd = new FormData();
        fd.append('ticket_id', ticketId);
        if (csrfMeta) { fd.append('customer_csrf', csrfMeta.content); }
        fetch('customer-support-close-handler.php', { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (data) { if (data.success) { window.location.reload(); } });
    });
}
</script>

<?php require_once __DIR__ . '/includes/customer-portal-bottom.php'; ?>
