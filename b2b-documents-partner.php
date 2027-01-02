<?php
/**
 * Document Templates library -- surfaces the same 3 real, already-built
 * templates on the public downloads.php page (Visa Document Checklist,
 * Cover Letter, NOC) rather than inventing a second copy of their content.
 * There is no per-destination/category template library in this codebase
 * yet, so this page is deliberately limited to what's real: 3 general-
 * purpose templates, honestly labelled as such.
 */
$PP_PAGE_TITLE = 'Document Templates';
$PP_ACTIVE_NAV = 'documents';
require __DIR__ . '/includes/partner-layout-top.php';

$templates = [
    [
        'title' => 'Visa Document Checklist',
        'description' => 'A general starting checklist of documents most visa categories require. For a destination- and category-specific list, use Visa Information Search instead.',
        'icon' => 'clipboard-list',
    ],
    [
        'title' => 'Cover Letter Template',
        'description' => 'A general-purpose visa cover letter structure for your client to fill in and sign.',
        'icon' => 'file-signature',
    ],
    [
        'title' => 'No Objection Certificate (NOC) Template',
        'description' => "For your client's employer to confirm leave approval and continued employment.",
        'icon' => 'building',
    ],
];
?>
<div class="pp-page-header">
    <div>
        <h1 class="pp-page-title">Document Templates</h1>
        <p class="pp-page-subtitle">General-purpose templates you can share with clients to help prepare their application.</p>
    </div>
</div>

<div class="pp-alert pp-alert-warning" style="margin-bottom:20px;">
    <strong>These are general-purpose starting templates, not legal documents.</strong>
    <p>Always adapt them to the client's specific situation and the exact format requested by the destination's embassy, consulate or visa application centre. For a destination- and category-specific document list with real requirement levels, use <a href="b2b-visa-information.php">Visa Information Search</a> instead.</p>
</div>

<div class="pp-table-wrap">
<table class="pp-table">
    <thead>
        <tr><th>Template</th><th>Description</th><th>Scope</th><th></th></tr>
    </thead>
    <tbody>
        <?php foreach ($templates as $t): ?>
        <tr>
            <td><i class="fa-solid fa-<?php echo htmlspecialchars($t['icon']); ?>" style="color:var(--theme);margin-right:8px;"></i><strong><?php echo htmlspecialchars($t['title']); ?></strong></td>
            <td><?php echo htmlspecialchars($t['description']); ?></td>
            <td>General (all destinations)</td>
            <td><a href="downloads.php" target="_blank" rel="noopener" class="pp-btn pp-btn-secondary"><i class="fa-solid fa-print"></i> View &amp; Print</a></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php require __DIR__ . '/includes/partner-layout-bottom.php'; ?>
