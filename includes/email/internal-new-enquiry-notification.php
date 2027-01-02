<?php
/**
 * Internal New Enquiry Notification -- sent to the operations/sales
 * inbox the moment a new enquiry is registered. See
 * includes/email/email-components.php for the shared component
 * library this is built from.
 *
 * This goes to one fixed, internal address (CRM_STAFF_FORWARD_EMAIL in
 * includes/enquiry-db.php), not to the customer or the public, so
 * unlike the customer-facing tracking flow (which masks passport/
 * mobile for anyone who only has a tracking code -- see
 * crm_mask_passport() etc. in track-application.php) this shows real
 * values: staff triaging a new enquiry need them. What it never does,
 * per the brief, is attach an actual document/scan -- there is no
 * attachment here at all; anything requiring a real file stays behind
 * the authenticated CRM.
 *
 * $data keys: customer_name, email, mobile, reference_number,
 * tracking_code, service_name, received_at, lead_source, status,
 * customer_type ('Registered' or 'Guest' -- whether the submitted email
 * already belongs to a customer account at the moment this enquiry was
 * created), priority, assigned_to, destination_country, visa_type,
 * country_residence, message, enquiry_url, assign_url.
 */

require_once __DIR__ . '/email-components.php';

function render_internal_new_enquiry_notification_email(array $data): array
{
    $customerName = trim((string) ($data['customer_name'] ?? '')) ?: 'Unknown';
    $email = (string) ($data['email'] ?? '');
    $mobile = (string) ($data['mobile'] ?? '');
    $referenceNumber = (string) ($data['reference_number'] ?? '');
    $trackingCode = (string) ($data['tracking_code'] ?? '');
    $serviceName = (string) ($data['service_name'] ?? 'General Enquiry');
    $receivedAt = (string) ($data['received_at'] ?? gmdate('j F Y, g:i A') . ' UTC');
    $leadSource = (string) ($data['lead_source'] ?? 'Website');
    $status = (string) ($data['status'] ?? 'New Enquiry');
    $customerType = (string) ($data['customer_type'] ?? 'Guest');
    $priority = trim((string) ($data['priority'] ?? '')) ?: 'Not yet set';
    $assignedTo = trim((string) ($data['assigned_to'] ?? '')) ?: 'Unassigned';
    $destinationCountry = trim((string) ($data['destination_country'] ?? ''));
    $visaType = trim((string) ($data['visa_type'] ?? ''));
    $countryResidence = trim((string) ($data['country_residence'] ?? ''));
    $message = trim((string) ($data['message'] ?? ''));
    $enquiryUrl = (string) ($data['enquiry_url'] ?? '');
    $assignUrl = (string) ($data['assign_url'] ?? $enquiryUrl);

    $subject = '[NEW ENQUIRY] ' . $serviceName . ' — ' . $trackingCode;
    $preheader = $customerName . ' — ' . $serviceName . ' — ' . $trackingCode;

    $body = email_header('Internal Notification', '&#128101;');
    $body .= email_hero('New Enquiry Received', 'NEW ENQUIRY', EMAIL_GOLD);

    $sectionAHeading = 'padding:28px 32px 10px;font-family:Arial,Helvetica,sans-serif;font-size:13px;font-weight:bold;letter-spacing:0.04em;text-transform:uppercase;color:' . EMAIL_BURGUNDY . ';';
    $sectionPad = 'padding:0 32px 22px;';

    $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
      <tr><td style="' . $sectionAHeading . '">Enquiry Reference</td></tr>
      <tr><td style="' . $sectionPad . '">'
        . email_information_card([
            ['Reference Number', $referenceNumber],
            ['Tracking Code', $trackingCode],
            ['Service Category', $serviceName],
            ['Submitted', $receivedAt],
            ['Lead Source', $leadSource],
            ['Enquiry Status', $status],
            ['Customer Type', $customerType],
        ])
        . '</td></tr>';

    $customerRows = [
        ['Customer Name', $customerName, '&#128100;'],
        ['Registered Email', $email ?: 'Not provided', '&#9993;'],
        ['Mobile Number', $mobile !== '' ? ('+91 ' . $mobile) : 'Not provided', '&#9742;'],
    ];
    if ($countryResidence !== '') { $customerRows[] = ['Country / Location', $countryResidence, '&#127760;']; }
    if ($destinationCountry !== '') { $customerRows[] = ['Destination', $destinationCountry, '&#9992;']; }
    if ($visaType !== '') { $customerRows[] = ['Visa Category', $visaType, '&#128196;']; }

    $body .= '<tr><td style="' . $sectionAHeading . '">Customer Information</td></tr>
      <tr><td style="' . $sectionPad . '">' . email_information_card($customerRows) . '</td></tr>';

    $summaryHtml = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:13.5px;color:' . EMAIL_MUTED . ';padding-bottom:6px;">Enquiry Message</td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.7;color:' . EMAIL_CHARCOAL . ';background:' . EMAIL_WHITE . ';border:1px solid ' . EMAIL_BORDER . ';border-radius:8px;padding:14px 16px;">'
        . nl2br(email_esc($message !== '' ? $message : '(No additional message provided.)'))
        . '</td></tr>
        </table>';

    $body .= '<tr><td style="' . $sectionAHeading . '">Enquiry Summary</td></tr>
      <tr><td style="' . $sectionPad . '">' . $summaryHtml . '</td></tr>';

    $body .= '<tr><td style="' . $sectionAHeading . '">Internal Actions</td></tr>
      <tr><td style="0 32px 10px;padding:0 32px 14px;">'
        . email_action_button_pair('Open in CRM', $enquiryUrl, 'Assign to Consultant', $assignUrl)
        . '</td></tr>
      <tr><td style="' . $sectionPad . '">'
        . email_information_card([
            ['Current Owner', $assignedTo],
            ['Priority', $priority],
        ])
        . '</td></tr>
      <tr><td style="padding:0 32px 28px;">'
        . email_notice('Review customer details and contact the applicant through the approved CRM workflow. Passport and identity documents are never attached to this email -- open the enquiry above for secure, authenticated access to everything on file.')
        . '</td></tr>';

    $body .= '</table>';
    $body .= email_legal_footer();

    $html = email_render_layout($subject, $preheader, $body);

    $textRows = [
        "Reference Number: {$referenceNumber}",
        "Tracking Code: {$trackingCode}",
        "Service Category: {$serviceName}",
        "Submitted: {$receivedAt}",
        "Lead Source: {$leadSource}",
        "Enquiry Status: {$status}",
        "Customer Type: {$customerType}",
        '',
        "Customer Name: {$customerName}",
        'Registered Email: ' . ($email ?: 'Not provided'),
        'Mobile Number: ' . ($mobile !== '' ? ('+91 ' . $mobile) : 'Not provided'),
    ];
    if ($countryResidence !== '') { $textRows[] = "Country / Location: {$countryResidence}"; }
    if ($destinationCountry !== '') { $textRows[] = "Destination: {$destinationCountry}"; }
    if ($visaType !== '') { $textRows[] = "Visa Category: {$visaType}"; }
    $textRows[] = '';
    $textRows[] = 'Enquiry Message:';
    $textRows[] = $message !== '' ? $message : '(No additional message provided.)';
    $textRows[] = '';
    $textRows[] = "Current Owner: {$assignedTo}";
    $textRows[] = "Priority: {$priority}";
    $textRows[] = '';
    $textRows[] = "Open in CRM: {$enquiryUrl}";
    $textRows[] = "Assign to Consultant: {$assignUrl}";

    $text = "A new customer enquiry has been submitted on VisaAgency.in.\n\n"
        . implode("\n", $textRows)
        . "\n\n--\nVisaAgency.in (A unit of Tripgation Private Limited)\nCIN: U63030UP2020PTC128661\n"
        . "Support: +91 78448 19819 | info@tripgation.com | visaagency.in";

    return ['subject' => $subject, 'html' => $html, 'text' => $text];
}
