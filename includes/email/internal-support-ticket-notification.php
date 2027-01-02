<?php
/**
 * Internal support-ticket notification -- sent to the same internal
 * staff inbox every other internal notification in this codebase uses
 * (CRM_STAFF_FORWARD_EMAIL), for both a new ticket and any follow-up
 * reply. There is no dedicated staff-facing support inbox UI yet, so
 * this email is currently the only way staff learn about a ticket.
 *
 * $data keys: customer_name, customer_email, ticket_ref, subject,
 * message, is_new (bool), created_at, party_label (optional, defaults
 * to 'Customer' -- pass 'Partner' for a B2B partner's own ticket so
 * staff aren't told a B2B company is a "Customer").
 */

require_once __DIR__ . '/email-components.php';

function render_internal_support_ticket_notification_email(array $data): array
{
    $customerName = trim((string) ($data['customer_name'] ?? '')) ?: 'Unknown';
    $customerEmail = (string) ($data['customer_email'] ?? '');
    $ticketRef = (string) ($data['ticket_ref'] ?? '');
    $subject = (string) ($data['subject'] ?? '');
    $message = trim((string) ($data['message'] ?? ''));
    $isNew = (bool) ($data['is_new'] ?? true);
    $createdAt = (string) ($data['created_at'] ?? gmdate('j F Y, g:i A') . ' UTC');
    $partyLabel = (string) ($data['party_label'] ?? 'Customer');

    $emailSubject = ($isNew ? '[NEW SUPPORT TICKET] ' : '[TICKET REPLY] ') . $ticketRef . ' — ' . $subject;
    $preheader = $customerName . ' — ' . $subject;

    $body = email_header('Internal Notification', '&#127912;');
    $body .= email_hero($isNew ? 'New Support Ticket' : 'New Reply on a Support Ticket', $isNew ? 'NEW TICKET' : 'REPLY', EMAIL_GOLD);

    $sectionHeading = 'padding:28px 32px 10px;font-family:Arial,Helvetica,sans-serif;font-size:13px;font-weight:bold;letter-spacing:0.04em;text-transform:uppercase;color:' . EMAIL_BURGUNDY . ';';
    $sectionPad = 'padding:0 32px 22px;';

    $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
      <tr><td style="' . $sectionHeading . '">Ticket Details</td></tr>
      <tr><td style="' . $sectionPad . '">'
        . email_information_card([
            ['Ticket Reference', $ticketRef],
            ['Subject', $subject],
            [$partyLabel . ' Name', $customerName],
            [$partyLabel . ' Email', $customerEmail],
            ['Submitted', $createdAt],
        ])
        . '</td></tr>
      <tr><td style="' . $sectionHeading . '">Message</td></tr>
      <tr><td style="' . $sectionPad . '">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.7;color:' . EMAIL_CHARCOAL . ';background:' . EMAIL_WHITE . ';border:1px solid ' . EMAIL_BORDER . ';border-radius:8px;padding:14px 16px;">'
            . nl2br(email_esc($message))
            . '</td></tr>
        </table>
      </td></tr>
      <tr><td style="padding:0 32px 28px;">'
        . email_notice('Reply to the ' . strtolower($partyLabel) . ' directly at ' . email_esc($customerEmail) . ' -- there is no in-app staff reply UI for support tickets yet.')
        . '</td></tr>
    </table>';

    $body .= email_legal_footer();

    $html = email_render_layout($emailSubject, $preheader, $body);

    $text = ($isNew ? "A new support ticket has been submitted on VisaAgency.in.\n\n" : "A new reply has been added to a support ticket on VisaAgency.in.\n\n")
        . "Ticket Reference: {$ticketRef}\n"
        . "Subject: {$subject}\n"
        . "{$partyLabel} Name: {$customerName}\n"
        . "{$partyLabel} Email: {$customerEmail}\n"
        . "Submitted: {$createdAt}\n\n"
        . "Message:\n{$message}\n\n"
        . "Reply to the " . strtolower($partyLabel) . " directly at {$customerEmail} -- there is no in-app staff reply UI for support tickets yet.\n\n"
        . "--\nVisaAgency.in (A unit of Tripgation Private Limited)\nCIN: U63030UP2020PTC128661\n"
        . "Support: +91 78448 19819 | info@tripgation.com | visaagency.in";

    return ['subject' => $emailSubject, 'html' => $html, 'text' => $text];
}
