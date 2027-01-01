<?php
/**
 * Customer Enquiry Confirmation -- sent immediately after a new enquiry
 * (sitewide popup or the header "Get Assistance" dialogue) is
 * registered. See includes/email/email-components.php for the shared
 * component library this is built from.
 *
 * All fields are dynamic -- nothing here is hardcoded -- and every
 * value that reaches the page goes through email_esc() (the
 * components already escape what's passed to them; the handful of
 * places below that build raw HTML strings escape explicitly).
 *
 * $data keys: customer_name, reference_number, tracking_code,
 * service_name, received_at (already human-formatted by the caller).
 */

require_once __DIR__ . '/email-components.php';

function render_customer_enquiry_confirmation_email(array $data): array
{
    $customerName = trim((string) ($data['customer_name'] ?? '')) ?: 'Applicant';
    $referenceNumber = (string) ($data['reference_number'] ?? '');
    $trackingCode = (string) ($data['tracking_code'] ?? '');
    $serviceName = (string) ($data['service_name'] ?? 'General Enquiry');
    $receivedAt = (string) ($data['received_at'] ?? gmdate('j F Y, g:i A') . ' UTC');

    $trackUrl = email_base_url() . '/track-application';

    $subject = 'Your Enquiry is Registered — ' . $trackingCode;
    $preheader = 'Tracking Code ' . $trackingCode . ' — your ' . $serviceName . ' enquiry is registered with VisaAgency.in.';

    $body = email_header('VisaAgency.in <info@visaagency.in>', '&#9993;');
    $body .= email_hero('Your Enquiry is Registered', $trackingCode);

    $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
      <tr><td style="padding:32px 32px 8px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:17px;color:' . EMAIL_CHARCOAL . ';padding-bottom:6px;"><strong>Dear ' . email_esc($customerName) . ',</strong></td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.7;color:' . EMAIL_MUTED . ';padding-bottom:22px;">
            Thank you for reaching out to VISA AGENCY. Your enquiry has been successfully registered with our team.
          </td></tr>
        </table>
      </td></tr>
      <tr><td style="padding:0 32px 22px;">'
        . email_information_card([
            ['Reference Number', $referenceNumber, '&#128203;'],
            ['Tracking Code', $trackingCode, '&#128273;'],
            ['Service', $serviceName, '&#128188;'],
            ['Received', $receivedAt, '&#128197;'],
        ])
        . '</td></tr>
      <tr><td style="padding:0 32px 22px;">'
        . email_notice('<strong>Please save your reference and tracking code.</strong> You can monitor your enquiry anytime using your Tracking Code and registered mobile number or email address.')
        . '</td></tr>
      <tr><td style="padding:0 32px 28px;" align="left">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:bold;color:' . EMAIL_BURGUNDY . ';padding-bottom:12px;">Track Your Enquiry</td></tr>
          <tr><td style="padding-bottom:16px;">' . email_action_button('Track Your Enquiry', $trackUrl) . '</td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.7;color:' . EMAIL_MUTED . ';">
            Our team will review your request and contact you shortly.
          </td></tr>
        </table>
      </td></tr>
    </table>';

    $body .= email_legal_footer();

    $html = email_render_layout($subject, $preheader, $body);

    $text = "Dear {$customerName},\n\n"
        . "Thank you for reaching out to VISA AGENCY. Your enquiry has been successfully registered with our team.\n\n"
        . "Reference Number: {$referenceNumber}\n"
        . "Tracking Code: {$trackingCode}\n"
        . "Service: {$serviceName}\n"
        . "Received: {$receivedAt}\n\n"
        . "Please save your reference and tracking code. You can monitor your enquiry anytime using your Tracking Code and registered mobile number or email address.\n\n"
        . "Track your enquiry: {$trackUrl}\n\n"
        . "Our team will review your request and contact you shortly.\n\n"
        . "Regards,\nVisaAgency.in\n\n"
        . "--\nVisaAgency.in (A unit of Tripgation Private Limited)\nCIN: U63030UP2020PTC128661\n"
        . "Support: +91 78448 19819 | info@tripgation.com | visaagency.in";

    return ['subject' => $subject, 'html' => $html, 'text' => $text];
}
