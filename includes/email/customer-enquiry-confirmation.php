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
 * service_name, destination_country (optional), visa_category
 * (optional), received_at (already human-formatted by the caller).
 * destination_country/visa_category are only shown when the caller
 * actually has them -- General Enquiry-type submissions often have
 * neither, and this never fabricates a value for either.
 */

require_once __DIR__ . '/email-components.php';

function render_customer_enquiry_confirmation_email(array $data): array
{
    $customerName = trim((string) ($data['customer_name'] ?? '')) ?: 'Applicant';
    $referenceNumber = (string) ($data['reference_number'] ?? '');
    $trackingCode = (string) ($data['tracking_code'] ?? '');
    $serviceName = (string) ($data['service_name'] ?? 'General Enquiry');
    $destinationCountry = trim((string) ($data['destination_country'] ?? ''));
    $visaCategory = trim((string) ($data['visa_category'] ?? ''));
    $receivedAt = (string) ($data['received_at'] ?? gmdate('j F Y, g:i A') . ' UTC');

    $trackUrl = email_base_url() . '/track-application';

    $subject = 'Your Enquiry Has Been Successfully Registered — ' . $trackingCode;
    $preheader = 'Tracking Code ' . $trackingCode . ' — your ' . $serviceName . ' enquiry is registered with VisaAgency.in.';

    $body = email_header('VisaAgency.in <info@visaagency.in>', '&#9993;');
    $body .= email_hero('Your Enquiry Has Been Registered!', $trackingCode);

    $infoRows = [
        ['Reference Number', $referenceNumber, '&#128203;'],
        ['Tracking Code', $trackingCode, '&#128273;'],
        ['Service', $serviceName, '&#128188;'],
    ];
    if ($destinationCountry !== '') { $infoRows[] = ['Destination Country', $destinationCountry, '&#9992;']; }
    if ($visaCategory !== '') { $infoRows[] = ['Visa Category', $visaCategory, '&#128196;']; }
    $infoRows[] = ['Submission Date', $receivedAt, '&#128197;'];
    $infoRows[] = ['Current Status', 'Received', '&#9201;'];

    $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
      <tr><td style="padding:32px 32px 8px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:17px;color:' . EMAIL_CHARCOAL . ';padding-bottom:6px;"><strong>Dear ' . email_esc($customerName) . ',</strong></td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.7;color:' . EMAIL_MUTED . ';padding-bottom:22px;">
            Thank you for reaching out to VisaAgency.in. Your enquiry has been successfully registered with our team.
            Our visa assistance specialists will review your request and contact you.
          </td></tr>
        </table>
      </td></tr>
      <tr><td style="padding:0 32px 26px;">' . email_stepper(['Enquiry Registered', 'Under Review', 'Our Team Will Contact You', 'Next Steps'], 0) . '</td></tr>
      <tr><td style="padding:0 32px 22px;">'
        . email_information_card($infoRows)
        . '</td></tr>
      <tr><td style="padding:0 32px 22px;">'
        . email_notice('<strong>Please save your reference and tracking code.</strong> You can monitor your enquiry anytime using your Tracking Code and registered mobile number or email address, subject to the existing authentication and verification process.')
        . '</td></tr>
      <tr><td style="padding:0 32px 28px;" align="left">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="padding-bottom:16px;">' . email_action_button('Track Your Enquiry', $trackUrl) . '</td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.7;color:' . EMAIL_MUTED . ';">
            Our team will review your enquiry and contact you shortly.
          </td></tr>
        </table>
      </td></tr>
    </table>';

    $body .= email_legal_footer();

    $html = email_render_layout($subject, $preheader, $body);

    $textRows = ["Reference Number: {$referenceNumber}", "Tracking Code: {$trackingCode}", "Service: {$serviceName}"];
    if ($destinationCountry !== '') { $textRows[] = "Destination Country: {$destinationCountry}"; }
    if ($visaCategory !== '') { $textRows[] = "Visa Category: {$visaCategory}"; }
    $textRows[] = "Submission Date: {$receivedAt}";
    $textRows[] = "Current Status: Received";

    $text = "Dear {$customerName},\n\n"
        . "Thank you for reaching out to VisaAgency.in. Your enquiry has been successfully registered with our team. "
        . "Our visa assistance specialists will review your request and contact you.\n\n"
        . implode("\n", $textRows) . "\n\n"
        . "Please save your reference and tracking code. You can monitor your enquiry anytime using your Tracking Code and registered mobile number or email address, subject to the existing authentication and verification process.\n\n"
        . "Track your enquiry: {$trackUrl}\n\n"
        . "Our team will review your enquiry and contact you shortly.\n\n"
        . "Regards,\nVisaAgency.in\n\n"
        . "--\nVisaAgency.in (A unit of Tripgation Private Limited)\nCIN: U63030UP2020PTC128661\n"
        . "Support: +91 78448 19819 | info@tripgation.com | visaagency.in";

    return ['subject' => $subject, 'html' => $html, 'text' => $text];
}
