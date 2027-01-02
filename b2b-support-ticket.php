<?php
/**
 * Single support-ticket thread -- ownership checked before the layout
 * renders, same pattern as b2b-application.php/b2b-quotation.php, so a
 * bad or foreign ?id= is a real 404.
 */
ob_start();
$PP_PAGE_TITLE = 'Support Ticket';
$PP_ACTIVE_NAV = 'support';
require __DIR__ . '/includes/partner-layout-top.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$ticket = $id ? b2b_support_find_ticket($pdo, $id, partner_id()) : null;

if (!$ticket) {
    http_response_code(404);
    $PP_PAGE_TITLE = 'Not Found';
    ?>
    <div class="pp-card">This ticket doesn't exist or isn't linked to your account. <a href="b2b-support.php">&larr; Back to Support</a></div>
    <?php
    require __DIR__ . '/includes/partner-layout-bottom.php';
    exit;
}

$messages = b2b_support_messages($pdo, (int) $ticket['id']);
?>
<div class="pp-page-header">
    <div>
        <h1 class="pp-page-title"><?php echo htmlspecialchars($ticket['subject']); ?></h1>
        <p class="pp-page-subtitle"><?php echo htmlspecialchars($ticket['ticket_ref']); ?> &middot; Opened <?php echo htmlspecialchars(gmdate('d M Y', strtotime($ticket['created_at']))); ?></p>
    </div>
    <span class="pp-status-badge <?php echo $ticket['status'] === 'Resolved' ? 'status-ticket-resolved' : 'status-ticket-open'; ?>"><?php echo htmlspecialchars($ticket['status']); ?></span>
</div>

<div class="pp-card">
    <div style="display:flex;flex-direction:column;gap:14px;">
        <?php foreach ($messages as $m): ?>
        <div style="padding:12px 14px;border-radius:10px;background:<?php echo $m['sender_type'] === 'Partner' ? 'var(--bg)' : '#fff'; ?>;border:1px solid var(--border);">
            <div style="font-size:11.5px;font-weight:700;color:var(--header);margin-bottom:4px;"><?php echo htmlspecialchars($m['sender_name'] ?: $m['sender_type']); ?> <span style="font-weight:400;color:var(--text);">&middot; <?php echo htmlspecialchars(gmdate('d M Y, g:i A', strtotime($m['created_at']))); ?></span></div>
            <div style="font-size:13px;color:var(--header);white-space:pre-wrap;"><?php echo htmlspecialchars($m['message']); ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if ($ticket['status'] !== 'Resolved'): ?>
    <div style="margin-top:20px;padding-top:18px;border-top:1px solid var(--border);">
        <form id="replyForm" method="post">
            <label style="display:block;font-size:12.5px;font-weight:600;margin-bottom:5px;">Add a Reply</label>
            <textarea name="message" rows="3" required style="width:100%;border:1px solid var(--border);border-radius:8px;padding:9px 12px;font-family:inherit;font-size:13px;"></textarea>
            <div class="pp-form-note is-error" id="replyError"></div>
            <div style="display:flex;gap:10px;margin-top:10px;">
                <button type="submit" class="pp-btn pp-btn-primary" id="replyBtn"><i class="fa-solid fa-paper-plane"></i> Send Reply</button>
                <button type="button" class="pp-btn pp-btn-secondary" id="closeTicketBtn">Mark as Resolved</button>
            </div>
        </form>
    </div>
    <?php else: ?>
    <p class="pp-form-note" style="margin-top:18px;">This ticket is marked resolved. Open a new ticket if you need further help.</p>
    <?php endif; ?>
</div>

<script>
var ticketId = <?php echo (int) $ticket['id']; ?>;
var b2bCsrf = <?php echo json_encode(b2b_csrf_token()); ?>;
var replyForm = document.getElementById('replyForm');
if (replyForm) {
    replyForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var err = document.getElementById('replyError');
        var btn = document.getElementById('replyBtn');
        err.textContent = '';
        btn.disabled = true;
        var fd = new FormData(replyForm);
        fd.append('ticket_id', ticketId);
        fd.append('b2b_csrf', b2bCsrf);
        fetch('b2b-support-reply-handler.php', { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                btn.disabled = false;
                if (data.success) {
                    window.location.reload();
                } else {
                    err.textContent = data.message;
                }
            })
            .catch(function () {
                btn.disabled = false;
                err.textContent = 'Something went wrong. Please try again.';
            });
    });

    document.getElementById('closeTicketBtn').addEventListener('click', function () {
        if (!confirm('Mark this ticket as resolved?')) { return; }
        var fd = new FormData();
        fd.append('ticket_id', ticketId);
        fd.append('b2b_csrf', b2bCsrf);
        fetch('b2b-support-close-handler.php', { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (data) { if (data.success) { window.location.reload(); } });
    });
}
</script>

<?php require __DIR__ . '/includes/partner-layout-bottom.php'; ?>
