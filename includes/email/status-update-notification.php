<?php
/**
 * Customer Status Update -- sent whenever staff change an enquiry's
 * status from the CRM and choose to notify the applicant (admin/
 * enquiry.php "update_status" action), and when a visa decision is
 * recorded (the same file's "update_application" action). Both are
 * the same shape of data: a previous/new status, a staff-authored
 * message, and the tracking code -- so one template covers both
 * real trigger points rather than forking into two near-identical
 * files. See includes/email/email-components.php for the shared
 * component library this is built from.
 *
 * $data keys: customer_name, reference_number, tracking_code,
 * service_name, previous_status, new_status, message (the staff-
 * authored or default copy already built by the caller).
 */

require_once __DIR__ . '/email-components.php';

function render_status_update_email(array $data): array
{
    $customerName = trim((string) ($data['customer_name'] ?? '')) ?: 'Applicant';
    $referenceNumber = (string) ($data['reference_number'] ?? '');
    $trackingCode = (string) ($data['tracking_code'] ?? '');
    $serviceName = trim((string) ($data['service_name'] ?? ''));
    $previousStatus = trim((string) ($data['previous_status'] ?? ''));
    $newStatus = (string) ($data['new_status'] ?? '');
    $message = trim((string) ($data['message'] ?? ("Your application status has been updated to \"$newStatus\".")));

    $trackUrl = email_base_url() . '/track-application';

    $subject = 'Application Update — ' . $trackingCode;
    $preheader = 'Your status is now "' . $newStatus . '" — Tracking Code ' . $trackingCode . '.';

    $infoRows = [];
    if ($previousStatus !== '' && $previousStatus !== $newStatus) {
        $infoRows[] = ['Previous Status', $previousStatus, '&#128337;'];
    }
    $infoRows[] = ['Current Status', $newStatus, '&#128994;'];
    $infoRows[] = ['Reference Number', $referenceNumber, '&#128203;'];
    $infoRows[] = ['Tracking Code', $trackingCode, '&#128273;'];
    if ($serviceName !== '') {
        $infoRows[] = ['Service', $serviceName, '&#128188;'];
    }

    $body = email_header('VisaAgency.in <info@visaagency.in>', '&#9993;');
    $body .= email_hero('Your Application Status Has Been Updated', $newStatus);

    $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
      <tr><td style="padding:32px 32px 8px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:17px;color:' . EMAIL_CHARCOAL . ';padding-bottom:6px;"><strong>Dear ' . email_esc($customerName) . ',</strong></td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.7;color:' . EMAIL_MUTED . ';padding-bottom:22px;">
            ' . nl2br(email_esc($message)) . '
          </td></tr>
        </table>
      </td></tr>
      <tr><td style="padding:0 32px 22px;">'
        . email_information_card($infoRows)
        . '</td></tr>
      <tr><td style="padding:0 32px 28px;" align="left">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:bold;color:' . EMAIL_BURGUNDY . ';padding-bottom:12px;">Track Your Application</td></tr>
          <tr><td style="padding-bottom:16px;">' . email_action_button('Track Your Application', $trackUrl) . '</td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.7;color:' . EMAIL_MUTED . ';">
            If you have any questions about this update, our team is here to help.
          </td></tr>
        </table>
      </td></tr>
    </table>';

    $body .= email_legal_footer();

    $html = email_render_layout($subject, $preheader, $body);

    $textRows = '';
    if ($previousStatus !== '' && $previousStatus !== $newStatus) {
        $textRows .= "Previous Status: {$previousStatus}\n";
    }
    $textRows .= "Current Status: {$newStatus}\n"
        . "Reference Number: {$referenceNumber}\n"
        . "Tracking Code: {$trackingCode}\n"
        . ($serviceName !== '' ? "Service: {$serviceName}\n" : '');

    $text = "Dear {$customerName},\n\n"
        . "{$message}\n\n"
        . $textRows . "\n"
        . "Track your application anytime at:\n{$trackUrl}\n\n"
        . "If you have any questions about this update, our team is here to help.\n\n"
        . "Regards,\nVisaAgency.in\n\n"
        . "--\nVisaAgency.in (A unit of Tripgation Private Limited)\nCIN: U63030UP2020PTC128661\n"
        . "Support: +91 78448 19819 | info@tripgation.com | visaagency.in";

    return ['subject' => $subject, 'html' => $html, 'text' => $text];
}
