<?php
/**
 * Shared right-hand detail panel for the split list/detail layout on
 * My Applications and My Enquiries -- one enquiry's full detail,
 * rendered as a header card + stepper + tabs (Overview / Documents /
 * Timeline / Communication), reusing the exact same data and upload/
 * email-checklist behavior as the original full-page
 * customer-enquiry-detail.php (which still exists standalone).
 *
 * "Communication" is real, not fabricated: WhatsApp, phone, and a link
 * that opens a new Support ticket prefilled with this application's
 * reference -- there's no message-thread feature for enquiries, so this
 * tab doesn't pretend there is one. There's no per-application "Notes"
 * tab for the same reason -- nothing real to show there yet.
 */
require_once __DIR__ . '/enquiry-db.php';

function cp_panel_doc_status_class(string $status): string
{
    $map = ['Uploaded' => 'cp-status-open', 'Verified' => 'cp-status-approved', 'Rejected' => 'cp-status-refused', 'Pending' => 'cp-status-new'];
    return $map[$status] ?? 'cp-status-open';
}

function render_customer_application_panel(PDO $pdo, array $enquiry, array $documents, array $statusHistory, bool $hasChecklist, string $whatsappUrl, string $phoneE164, string $context = 'application'): void
{
    $stages = crm_timeline_stages($enquiry['status']);
    $stageLabels = crm_timeline_labels();
    $flag = crm_country_flag($pdo, $enquiry['destination_country']);
    $isEnquiry = $context === 'enquiry';
    ?>
    <div class="cp-card">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;">
            <div style="display:flex;gap:12px;align-items:center;">
                <div class="cp-flag-badge"><?php echo $flag ? $flag : '<i class="fa-solid fa-earth-americas"></i>'; ?></div>
                <div>
                    <h2 style="margin:0 0 3px;font-size:17px;font-family:'Playfair Display',Georgia,serif;color:var(--theme);"><?php echo htmlspecialchars($enquiry['destination_country']); ?> &ndash; <?php echo htmlspecialchars($enquiry['visa_type']); ?></h2>
                    <div style="font-size:12px;color:var(--text);"><?php echo htmlspecialchars($enquiry['enquiry_ref']); ?> &middot; Submitted <?php echo htmlspecialchars(gmdate('d M Y', strtotime($enquiry['created_at']))); ?></div>
                </div>
            </div>
            <span class="cp-status-pill <?php echo crm_status_badge_class($enquiry['status']); ?>" style="font-size:12.5px;padding:7px 16px;"><?php echo htmlspecialchars($enquiry['status']); ?></span>
        </div>

        <div style="display:flex;<?php echo $isEnquiry ? 'flex-wrap:wrap;' : ''; ?>gap:20px;align-items:stretch;margin-top:10px;">
            <div style="display:flex;overflow-x:auto;gap:0;padding:10px 4px 4px;flex:1;min-width:260px;">
                <?php foreach ($stageLabels as $i => $label): ?>
                <?php $state = $stages[$i] ?? 'pending'; ?>
                <div style="flex:1;min-width:100px;text-align:center;position:relative;">
                    <?php if ($i > 0): ?><div style="position:absolute;top:13px;left:-50%;width:100%;height:2px;background:<?php echo ($state === 'done' || $state === 'current') ? 'var(--brand-gold)' : 'var(--border)'; ?>;"></div><?php endif; ?>
                    <div style="position:relative;width:26px;height:26px;border-radius:50%;margin:0 auto 8px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;
                        background:<?php echo $state === 'done' ? 'var(--brand-gold)' : ($state === 'current' ? 'var(--theme)' : '#fff'); ?>;
                        color:<?php echo $state === 'pending' || $state === 'na' ? 'var(--text)' : '#fff'; ?>;
                        border:2px solid <?php echo $state === 'pending' || $state === 'na' ? 'var(--border)' : ($state === 'done' ? 'var(--brand-gold)' : 'var(--theme)'); ?>;">
                        <?php echo $state === 'done' ? '<i class="fa-solid fa-check"></i>' : ($i + 1); ?>
                    </div>
                    <div style="font-size:10px;color:var(--text);line-height:1.3;"><?php echo htmlspecialchars($label); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if ($isEnquiry && !in_array($enquiry['status'], CRM_CLOSED_STATUSES, true)): ?>
            <div style="background:var(--bg);border:1px solid var(--brand-gold);border-radius:10px;padding:12px 16px;min-width:190px;flex-shrink:0;">
                <div style="font-size:11px;color:var(--text);text-transform:uppercase;letter-spacing:0.03em;"><i class="fa-solid fa-calendar-check" style="color:var(--brand-gold);margin-right:5px;"></i>Expected Response</div>
                <div style="font-size:13px;font-weight:700;color:var(--header);margin-top:3px;">Within 1&ndash;2 Working Days</div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="cp-card" style="padding-bottom:0;">
        <div class="cp-detail-tabs">
            <button type="button" class="cp-detail-tab is-active" data-panel-tab="overview">Overview</button>
            <button type="button" class="cp-detail-tab" data-panel-tab="documents">Documents (<?php echo count($documents); ?>)</button>
            <?php if (!$isEnquiry): ?>
            <button type="button" class="cp-detail-tab" data-panel-tab="timeline">Timeline</button>
            <?php endif; ?>
            <button type="button" class="cp-detail-tab" data-panel-tab="communication">Communication<?php echo $isEnquiry ? ' (' . count($statusHistory) . ')' : ''; ?></button>
        </div>

        <div class="cp-detail-tab-panel is-active" data-panel-content="overview" style="padding:20px 4px;">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:16px;font-size:13px;">
                <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Tracking Code</div><strong><?php echo htmlspecialchars($enquiry['tracking_code'] ?: '&mdash;'); ?></strong></div>
                <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Service</div><strong><?php echo htmlspecialchars($enquiry['service_required']); ?></strong></div>
                <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Travel Date</div><strong><?php echo htmlspecialchars($enquiry['travel_date'] ?: '&mdash;'); ?></strong></div>
                <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Travellers</div><strong><?php echo (int) $enquiry['travellers']; ?></strong></div>
                <?php if ($enquiry['visa_consultant']): ?>
                <div><div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:3px;">Assigned Consultant</div><strong><?php echo htmlspecialchars($enquiry['visa_consultant']); ?></strong></div>
                <?php endif; ?>
            </div>
            <?php if ($enquiry['message']): ?>
            <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--border);">
                <div style="color:var(--text);font-size:11px;text-transform:uppercase;margin-bottom:5px;">Your Message</div>
                <p style="font-size:13px;color:var(--header);margin:0;white-space:pre-wrap;"><?php echo htmlspecialchars($enquiry['message']); ?></p>
            </div>
            <?php endif; ?>
        </div>

        <div class="cp-detail-tab-panel" data-panel-content="documents" style="padding:20px 4px;">
            <div class="cp-alert cp-alert-success" id="docUploadAlert" style="display:none;margin-bottom:14px;padding:10px 14px;border-radius:8px;background:#E6F4EA;color:#1E7A34;font-size:12.5px;"></div>
            <div class="cp-alert cp-alert-error" id="docUploadError" style="display:none;margin-bottom:14px;padding:10px 14px;border-radius:8px;background:#FDECEA;color:#912018;font-size:12.5px;"></div>
            <form id="docUploadForm" method="post" enctype="multipart/form-data" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:18px;padding:14px;background:var(--bg);border-radius:10px;">
                <input type="hidden" name="enquiry_ref" value="<?php echo htmlspecialchars($enquiry['enquiry_ref']); ?>">
                <select name="category" style="padding:9px 12px;border-radius:8px;border:1px solid var(--border);font-size:12.5px;">
                    <?php foreach (CRM_DOC_CATEGORIES as $c): ?><option value="<?php echo htmlspecialchars($c); ?>"><?php echo htmlspecialchars($c); ?></option><?php endforeach; ?>
                </select>
                <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" required style="font-size:12.5px;">
                <button type="submit" class="cp-btn cp-btn-primary"><i class="fa-solid fa-cloud-arrow-up"></i> Upload</button>
            </form>
            <?php if (!$documents): ?>
            <div class="cp-empty"><i class="fa-solid fa-folder-open"></i>No documents uploaded yet.</div>
            <?php else: ?>
            <div class="cp-table-wrap">
            <table class="cp-table">
                <thead><tr><th>Document</th><th>Category</th><th>Uploaded</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($documents as $doc): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($doc['original_filename']); ?></td>
                        <td><?php echo htmlspecialchars($doc['category']); ?></td>
                        <td><?php echo htmlspecialchars(gmdate('d M Y', strtotime($doc['uploaded_at']))); ?></td>
                        <td><span class="cp-status-pill <?php echo cp_panel_doc_status_class($doc['status']); ?>"><?php echo htmlspecialchars($doc['status']); ?></span></td>
                        <td><a href="customer-document-download.php?id=<?php echo (int) $doc['id']; ?>" class="cp-row-link">Download</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php endif; ?>
        </div>

        <div class="cp-detail-tab-panel" data-panel-content="timeline" style="padding:20px 4px;">
            <?php if (!$statusHistory): ?>
            <div class="cp-empty" style="padding:24px 12px;"><i class="fa-solid fa-clock-rotate-left"></i>No status changes yet.</div>
            <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:14px;">
                <?php foreach (array_reverse($statusHistory) as $su): ?>
                <div style="display:flex;gap:10px;align-items:flex-start;">
                    <i class="fa-solid fa-circle-check" style="color:var(--brand-gold);margin-top:3px;font-size:12px;"></i>
                    <div>
                        <div style="font-size:12.5px;font-weight:600;color:var(--header);">
                            <?php echo $su['previous_status'] ? htmlspecialchars($su['previous_status']) . ' &rarr; ' : ''; ?><?php echo htmlspecialchars($su['new_status']); ?>
                        </div>
                        <?php if ($su['message']): ?><div style="font-size:12px;color:var(--text);margin-top:2px;"><?php echo htmlspecialchars($su['message']); ?></div><?php endif; ?>
                        <div style="font-size:11px;color:var(--text);margin-top:2px;"><?php echo htmlspecialchars(gmdate('d M Y, g:i A', strtotime($su['created_at']))); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="cp-detail-tab-panel" data-panel-content="communication" style="padding:20px 4px;">
            <?php if ($isEnquiry): ?>
            <?php if ($statusHistory): ?>
            <div style="display:flex;flex-direction:column;gap:14px;margin-bottom:20px;">
                <?php foreach (array_reverse($statusHistory) as $su): ?>
                <div style="display:flex;gap:10px;align-items:flex-start;">
                    <i class="fa-solid fa-circle-check" style="color:var(--brand-gold);margin-top:3px;font-size:12px;"></i>
                    <div>
                        <div style="font-size:12.5px;font-weight:600;color:var(--header);">
                            <?php echo $su['previous_status'] ? htmlspecialchars($su['previous_status']) . ' &rarr; ' : ''; ?><?php echo htmlspecialchars($su['new_status']); ?>
                        </div>
                        <?php if ($su['message']): ?><div style="font-size:12px;color:var(--text);margin-top:2px;"><?php echo htmlspecialchars($su['message']); ?></div><?php endif; ?>
                        <div style="font-size:11px;color:var(--text);margin-top:2px;"><?php echo htmlspecialchars(gmdate('d M Y, g:i A', strtotime($su['created_at']))); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="cp-empty" style="padding:16px 12px;"><i class="fa-solid fa-clock-rotate-left"></i>No updates yet.</div>
            <?php endif; ?>
            <p style="font-size:12.5px;color:var(--text);margin:0 0 12px;">There's no in-app message thread yet -- reach us directly, or reply to your consultant via a support ticket referencing this enquiry.</p>
            <?php else: ?>
            <p style="font-size:13px;color:var(--text);margin:0 0 16px;">There's no in-app message thread for applications yet -- reach us directly, or open a support ticket referencing this application.</p>
            <?php endif; ?>
            <div style="display:flex;flex-direction:column;gap:10px;max-width:320px;">
                <a href="<?php echo htmlspecialchars($whatsappUrl); ?>" target="_blank" rel="noopener" class="cp-btn cp-btn-primary" style="justify-content:center;"><i class="fa-brands fa-whatsapp"></i> Chat on WhatsApp</a>
                <a href="tel:<?php echo htmlspecialchars($phoneE164); ?>" class="cp-btn cp-btn-secondary" style="justify-content:center;"><i class="fa-solid fa-phone"></i> Call Support</a>
                <a href="customer-support.php?subject=<?php echo urlencode('Question about ' . $enquiry['enquiry_ref']); ?>" class="cp-btn cp-btn-secondary" style="justify-content:center;"><i class="fa-solid fa-headset"></i> <?php echo $isEnquiry ? 'Reply to Consultant' : 'Open a Support Ticket'; ?></a>
            </div>
        </div>
    </div>

    <div class="cp-card" style="display:flex;flex-wrap:wrap;gap:10px;">
        <button type="button" class="cp-btn cp-btn-primary" data-jump-tab="documents"><i class="fa-solid fa-cloud-arrow-up"></i> Upload Documents</button>
        <?php if (!$isEnquiry && $hasChecklist): ?>
        <button type="button" id="emailChecklistBtn" class="cp-btn cp-btn-secondary" data-ref="<?php echo htmlspecialchars($enquiry['enquiry_ref']); ?>"><i class="fa-solid fa-paper-plane"></i> Email My Checklist</button>
        <?php endif; ?>
        <a href="customer-support.php?subject=<?php echo urlencode('Question about ' . $enquiry['enquiry_ref']); ?>" class="cp-btn cp-btn-secondary"><i class="fa-solid fa-comment-dots"></i> <?php echo $isEnquiry ? 'Reply to Consultant' : 'Contact Consultant'; ?></a>
        <a href="<?php echo htmlspecialchars($whatsappUrl); ?>" target="_blank" rel="noopener" class="cp-btn cp-btn-secondary"><i class="fa-brands fa-whatsapp"></i> Chat on WhatsApp</a>
    </div>
    <div class="cp-form-banner" id="checklistBanner" style="display:none;"></div>

    <script>
    (function () {
        var tabs = document.querySelectorAll('.cp-detail-tab');
        var panels = document.querySelectorAll('.cp-detail-tab-panel');
        function activate(name) {
            tabs.forEach(function (t) { t.classList.toggle('is-active', t.dataset.panelTab === name); });
            panels.forEach(function (p) { p.classList.toggle('is-active', p.dataset.panelContent === name); });
        }
        tabs.forEach(function (t) { t.addEventListener('click', function () { activate(t.dataset.panelTab); }); });
        document.querySelectorAll('[data-jump-tab]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                activate(btn.dataset.jumpTab);
                document.querySelector('.cp-detail-tabs').scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        });

        var uploadForm = document.getElementById('docUploadForm');
        if (uploadForm) {
            uploadForm.addEventListener('submit', function (e) {
                e.preventDefault();
                var form = this;
                var alertOk = document.getElementById('docUploadAlert');
                var alertErr = document.getElementById('docUploadError');
                alertOk.style.display = 'none';
                alertErr.style.display = 'none';
                var submitBtn = form.querySelector('button[type="submit"]');
                submitBtn.disabled = true;
                fetch('customer-document-upload-handler.php', { method: 'POST', body: new FormData(form) })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        submitBtn.disabled = false;
                        if (data.success) {
                            alertOk.textContent = data.message;
                            alertOk.style.display = 'block';
                            setTimeout(function () { window.location.reload(); }, 900);
                        } else {
                            alertErr.textContent = data.message;
                            alertErr.style.display = 'block';
                        }
                    })
                    .catch(function () {
                        submitBtn.disabled = false;
                        alertErr.textContent = 'Something went wrong. Please try again.';
                        alertErr.style.display = 'block';
                    });
            });
        }

        var checklistBtn = document.getElementById('emailChecklistBtn');
        if (checklistBtn) {
            checklistBtn.addEventListener('click', function () {
                var banner = document.getElementById('checklistBanner');
                checklistBtn.disabled = true;
                var fd = new FormData();
                fd.append('enquiry_ref', checklistBtn.dataset.ref);
                var csrfMeta = document.querySelector('meta[name="customer-csrf-token"]');
                if (csrfMeta) { fd.append('customer_csrf', csrfMeta.content); }
                fetch('customer-email-checklist-handler.php', { method: 'POST', body: fd })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        checklistBtn.disabled = false;
                        banner.className = 'cp-form-banner is-' + (data.success ? 'success' : 'error');
                        banner.textContent = data.message;
                        banner.style.display = 'block';
                    })
                    .catch(function () {
                        checklistBtn.disabled = false;
                        banner.className = 'cp-form-banner is-error';
                        banner.textContent = 'Something went wrong. Please try again.';
                        banner.style.display = 'block';
                    });
            });
        }
    })();
    </script>
    <?php
}
