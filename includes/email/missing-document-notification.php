<?php
/**
 * Missing/Rejected Document -- sent to the customer when staff reject
 * an uploaded document (admin/enquiry.php "verify_document" action
 * with decision=Rejected). There was previously no customer-facing
 * email for this at all -- only an internal activity-log row -- so
 * this is a genuinely new send, not a redesign of an existing one.
 *
 * There is no customer-facing re-upload mechanism on this site today
 * (track-application.php only shows document counts, it cannot
 * accept a new file), so the CTA below points at the existing track
 * page and leans on the phone/email contact details in the legal
 * footer, rather than promising an "upload" action that doesn't
 * exist.
 *
 * $data keys: customer_name, reference_number, tracking_code,
 * service_name, document_category, reason (optional -- staff may not
 * always give one).
 */

require_once __DIR__ . '/email-components.php';

function render_missing_document_email(array $data): array
{
    $customerName = trim((string) ($data['customer_name'] ?? '')) ?: 'Applicant';
    $referenceNumber = (string) ($data['reference_number'] ?? '');
    $trackingCode = (string) ($data['tracking_code'] ?? '');
    $serviceName = trim((string) ($data['service_name'] ?? ''));
    $documentCategory = trim((string) ($data['document_category'] ?? 'a required document'));
    $reason = trim((string) ($data['reason'] ?? ''));

    $trackUrl = email_base_url() . '/track-application';

    $subject = 'Action Required — Document Resubmission — ' . $trackingCode;
    $preheader = 'We need a corrected copy of ' . $documentCategory . ' for your application ' . $trackingCode . '.';

    $infoRows = [
        ['Document', $documentCategory, '&#128196;'],
        ['Status', 'Resubmission Required', '&#9888;'],
        ['Reference Number', $referenceNumber, '&#128203;'],
        ['Tracking Code', $trackingCode, '&#128273;'],
    ];
    if ($serviceName !== '') {
        $infoRows[] = ['Service', $serviceName, '&#128188;'];
    }

    $body = email_header('VisaAgency.in <info@visaagency.in>', '&#9993;');
    $body .= email_hero('Action Required on Your Application', 'Document Resubmission Needed');

    $messageHtml = 'Our team reviewed the documents submitted for your visa application and found an issue with <strong>' . email_esc($documentCategory) . '</strong>. We need a corrected or clearer copy before we can proceed.';

    $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
      <tr><td style="padding:32px 32px 8px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:17px;color:' . EMAIL_CHARCOAL . ';padding-bottom:6px;"><strong>Dear ' . email_esc($customerName) . ',</strong></td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.7;color:' . EMAIL_MUTED . ';padding-bottom:22px;">
            ' . $messageHtml . '
          </td></tr>
        </table>
      </td></tr>
      <tr><td style="padding:0 32px 22px;">'
        . email_information_card($infoRows)
        . '</td></tr>'
        . ($reason !== ''
            ? '<tr><td style="padding:0 32px 22px;">'
                . email_notice('<strong>Note from our team:</strong> ' . nl2br(email_esc($reason)), '&#128172;')
                . '</td></tr>'
            : '')
        . '<tr><td style="padding:0 32px 28px;" align="left">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:bold;color:' . EMAIL_BURGUNDY . ';padding-bottom:12px;">What To Do Next</td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.7;color:' . EMAIL_MUTED . ';padding-bottom:16px;">
            Please reply to this email or contact our team using the details below to submit a corrected copy of this document. You can check your overall application status anytime using the button below.
          </td></tr>
          <tr><td style="padding-bottom:16px;">' . email_action_button('Track Your Application', $trackUrl) . '</td></tr>
        </table>
      </td></tr>
    </table>';

    $body .= email_legal_footer();

    $html = email_render_layout($subject, $preheader, $body);

    $text = "Dear {$customerName},\n\n"
        . "Our team reviewed the documents submitted for your visa application and found an issue with \"{$documentCategory}\". We need a corrected or clearer copy before we can proceed.\n\n"
        . "Document: {$documentCategory}\n"
        . "Status: Resubmission Required\n"
        . "Reference Number: {$referenceNumber}\n"
        . "Tracking Code: {$trackingCode}\n"
        . ($serviceName !== '' ? "Service: {$serviceName}\n" : '')
        . ($reason !== '' ? "\nNote from our team: {$reason}\n" : '')
        . "\nPlease reply to this email or contact our team to submit a corrected copy of this document.\n"
        . "Track your application anytime at:\n{$trackUrl}\n\n"
        . "Regards,\nVisaAgency.in\n\n"
        . "--\nVisaAgency.in (A unit of Tripgation Private Limited)\nCIN: U63030UP2020PTC128661\n"
        . "Support: +91 78448 19819 | info@tripgation.com | visaagency.in";

    return ['subject' => $subject, 'html' => $html, 'text' => $text];
}
