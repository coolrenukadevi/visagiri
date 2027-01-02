<?php
/**
 * "Email My Checklist" -- sends the customer the same real document
 * checklist as visa-checklist-pdf.php's download button (same
 * visa_documents rows, grouped by category), for their own enquiry's
 * destination/visa type. Reuses includes/enquiry-db.php's
 * crm_find_checklist_for_enquiry() -- this template never invents
 * checklist items; it only ever renders the rows that function found.
 *
 * $data keys: customer_name, country_name, category_name, enquiry_ref,
 * documents_by_category (category => [visa_documents rows]),
 * doc_category_order, requirement_level_labels.
 */

require_once __DIR__ . '/email-components.php';

function render_customer_checklist_email(array $data): array
{
    $customerName = trim((string) ($data['customer_name'] ?? '')) ?: 'there';
    $countryName = (string) ($data['country_name'] ?? '');
    $categoryName = (string) ($data['category_name'] ?? '');
    $enquiryRef = (string) ($data['enquiry_ref'] ?? '');
    $documentsByCategory = $data['documents_by_category'] ?? [];
    $docCategoryOrder = $data['doc_category_order'] ?? [];
    $levelLabels = $data['requirement_level_labels'] ?? [];

    $subject = "Your {$countryName} {$categoryName} Document Checklist — VISA AGENCY";
    $preheader = "The documents required for your {$countryName} {$categoryName} application.";

    $body = email_header('VisaAgency.in <info@visaagency.in>', '&#128203;');
    $body .= email_hero(email_esc($countryName) . ' ' . email_esc($categoryName) . ' Checklist');

    $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
      <tr><td style="padding:32px 32px 8px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:17px;color:' . EMAIL_CHARCOAL . ';padding-bottom:6px;"><strong>Dear ' . email_esc($customerName) . ',</strong></td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.7;color:' . EMAIL_MUTED . ';padding-bottom:10px;">
            Here is the document checklist for your enquiry <strong>' . email_esc($enquiryRef) . '</strong> (' . email_esc($countryName) . ' &ndash; ' . email_esc($categoryName) . '), as requested from your portal.
          </td></tr>
        </table>
      </td></tr>';

    foreach ($docCategoryOrder as $cat) {
        if (empty($documentsByCategory[$cat])) {
            continue;
        }
        $body .= '<tr><td style="padding:0 32px 6px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
            <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:13.5px;font-weight:700;color:' . EMAIL_BURGUNDY . ';padding:10px 0 8px;border-top:1px solid #eee;">' . email_esc($cat) . '</td></tr>';
        foreach ($documentsByCategory[$cat] as $doc) {
            $level = $levelLabels[$doc['requirement_level']] ?? ucfirst((string) $doc['requirement_level']);
            $body .= '<tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.6;color:' . EMAIL_CHARCOAL . ';padding:3px 0;">&bull; ' . email_esc($doc['label']) . ' <span style="color:' . EMAIL_MUTED . ';font-size:12px;">(' . email_esc($level) . ')</span></td></tr>';
        }
        $body .= '</table></td></tr>';
    }

    $body .= '<tr><td style="padding:20px 32px 28px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.7;color:' . EMAIL_MUTED . ';">
            You can upload these documents directly from your enquiry page in the customer portal. Our team will review each one and let you know if anything needs correcting.
          </td></tr>
        </table>
      </td></tr>
    </table>';

    $body .= email_legal_footer();

    $html = email_render_layout($subject, $preheader, $body);

    $text = "Dear {$customerName},\n\nHere is the document checklist for your enquiry {$enquiryRef} ({$countryName} - {$categoryName}):\n\n";
    foreach ($docCategoryOrder as $cat) {
        if (empty($documentsByCategory[$cat])) {
            continue;
        }
        $text .= "{$cat}:\n";
        foreach ($documentsByCategory[$cat] as $doc) {
            $level = $levelLabels[$doc['requirement_level']] ?? ucfirst((string) $doc['requirement_level']);
            $text .= "- {$doc['label']} ({$level})\n";
        }
        $text .= "\n";
    }
    $text .= "You can upload these documents directly from your enquiry page in the customer portal.\n\n"
        . "Regards,\nVisaAgency.in\n\n"
        . "--\nVisaAgency.in (A unit of Tripgation Private Limited)\nCIN: U63030UP2020PTC128661\n"
        . "Support: +91 78448 19819 | info@tripgation.com | visaagency.in";

    return ['subject' => $subject, 'html' => $html, 'text' => $text];
}
