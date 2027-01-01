<?php
/**
 * Internal notification -- sent to the same internal staff inbox every
 * other internal notification in this codebase uses
 * (CRM_STAFF_FORWARD_EMAIL) when a customer requests their account be
 * deactivated from the Security & Privacy tab. There is no public
 * self-service deactivation: this only records the request and alerts
 * staff to follow up, it never changes the account's status itself.
 *
 * $data keys: customer_name, customer_email, customer_ref, requested_at.
 */

require_once __DIR__ . '/email-components.php';

function render_internal_deactivation_request_notification_email(array $data): array
{
    $customerName = trim((string) ($data['customer_name'] ?? '')) ?: 'Unknown';
    $customerEmail = (string) ($data['customer_email'] ?? '');
    $customerRef = (string) ($data['customer_ref'] ?? '');
    $requestedAt = (string) ($data['requested_at'] ?? gmdate('j F Y, g:i A') . ' UTC');

    $emailSubject = '[ACCOUNT DEACTIVATION REQUEST] ' . $customerRef . ' — ' . $customerName;
    $preheader = $customerName . ' has requested their account be deactivated.';

    $body = email_header('Internal Notification', '&#9888;');
    $body .= email_hero('Account Deactivation Requested', 'ACTION NEEDED', EMAIL_BURGUNDY);

    $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
      <tr><td style="padding:28px 32px 22px;">'
        . email_information_card([
            ['Customer Name', $customerName],
            ['Customer ID', $customerRef],
            ['Customer Email', $customerEmail],
            ['Requested On', $requestedAt],
        ])
        . '</td></tr>
      <tr><td style="padding:0 32px 28px;">'
        . email_notice('This only records the request -- the account has not been deactivated automatically. Please follow up with the customer directly at ' . email_esc($customerEmail) . ' to confirm and action the request.')
        . '</td></tr>
    </table>';

    $body .= email_legal_footer();

    $html = email_render_layout($emailSubject, $preheader, $body);

    $text = "A customer has requested their VisaAgency.in account be deactivated.\n\n"
        . "Customer Name: {$customerName}\n"
        . "Customer ID: {$customerRef}\n"
        . "Customer Email: {$customerEmail}\n"
        . "Requested On: {$requestedAt}\n\n"
        . "This only records the request -- the account has not been deactivated automatically. Please follow up with the customer directly to confirm and action the request.\n\n"
        . "--\nVisaAgency.in (A unit of Tripgation Private Limited)\nCIN: U63030UP2020PTC128661\n"
        . "Support: +91 78448 19819 | info@tripgation.com | visaagency.in";

    return ['subject' => $emailSubject, 'html' => $html, 'text' => $text];
}
