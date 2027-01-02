<?php
/**
 * Guest Registration Invite -- sent once, right after a guest (not
 * logged in) enquiry is registered, ONLY when the submitted email does
 * not already belong to a customer account (checked by the caller
 * before this is even rendered -- see enquiry-handler.php/quick-
 * enquiry-handler.php). Never sent to someone who already has an
 * account: they're already covered by the ordinary confirmation email
 * and the existing email-based auto-link on login/portal visit (see
 * customer_link_existing_enquiries() in includes/customer-db.php).
 *
 * The invite link points at customer-register-invite.php?token=... --
 * a real route in this codebase (not a placeholder) that validates the
 * single-use token, then hands the visitor into the real, existing
 * customer-signup.php form (with their name/email/mobile prefilled)
 * rather than creating or activating any account itself. Email
 * verification still happens through the normal signup flow.
 *
 * $data keys: customer_name, reference_number, tracking_code,
 * service_name, invite_url, track_url.
 */

require_once __DIR__ . '/email-components.php';

function render_guest_registration_invite_email(array $data): array
{
    $customerName = trim((string) ($data['customer_name'] ?? '')) ?: 'Applicant';
    $referenceNumber = (string) ($data['reference_number'] ?? '');
    $trackingCode = (string) ($data['tracking_code'] ?? '');
    $serviceName = (string) ($data['service_name'] ?? 'General Enquiry');
    $inviteUrl = (string) ($data['invite_url'] ?? '');
    $trackUrl = (string) ($data['track_url'] ?? (email_base_url() . '/track-application'));

    $subject = 'Your VisaAgency Enquiry Is Registered — Create Your Customer Account';
    $preheader = 'Your enquiry ' . $trackingCode . ' is registered. Create a free account to track it and manage your visa journey in one place.';

    $body = email_header('VisaAgency.in <info@visaagency.in>', '&#128100;');
    $body .= email_hero('Your Enquiry Is Safe With Us!', $trackingCode);

    $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
      <tr><td style="padding:32px 32px 8px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:17px;color:' . EMAIL_CHARCOAL . ';padding-bottom:6px;"><strong>Dear ' . email_esc($customerName) . ',</strong></td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.7;color:' . EMAIL_MUTED . ';padding-bottom:22px;">
            Thank you for choosing VisaAgency.in. Your enquiry has been successfully registered with our team.
            You can already track your enquiry using the tracking reference below. We also invite you to create
            your free VisaAgency customer account to enjoy a more convenient and organised visa assistance experience.
          </td></tr>
        </table>
      </td></tr>
      <tr><td style="padding:0 32px 22px;">'
        . email_information_card([
            ['Reference Number', $referenceNumber, '&#128203;'],
            ['Tracking Code', $trackingCode, '&#128273;'],
            ['Service', $serviceName, '&#128188;'],
            ['Status', 'Received', '&#9201;'],
        ])
        . '</td></tr>
      <tr><td style="padding:0 32px 8px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:bold;color:' . EMAIL_BURGUNDY . ';padding-bottom:12px;">Benefits of Creating Your Account</td></tr>
        </table>
      </td></tr>
      <tr><td style="padding:0 32px 22px;">'
        . email_information_card([
            ['1', 'View all your visa enquiries in one place'],
            ['2', 'Track application progress'],
            ['3', 'Download and access visa checklists'],
            ['4', 'Upload and manage travel documents'],
            ['5', 'Save your preferred countries'],
            ['6', 'Manage family members and additional travellers'],
            ['7', 'Receive important application notifications'],
            ['8', 'Communicate with our support team'],
        ])
        . '</td></tr>
      <tr><td style="padding:0 32px 10px;">'
        . email_action_button('Create Your Free Account', $inviteUrl)
        . '</td></tr>
      <tr><td style="padding:0 32px 22px;">'
        . email_notice('This invitation link is unique to you and can only be used once. It expires in 7 days.')
        . '</td></tr>
      <tr><td style="padding:0 32px 28px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:13px;color:' . EMAIL_MUTED . ';padding-bottom:10px;">Prefer to just check on your enquiry for now?</td></tr>
          <tr><td>' . email_action_button('Track My Enquiry', $trackUrl, false) . '</td></tr>
        </table>
      </td></tr>
      <tr><td style="padding:0 32px 28px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.7;color:' . EMAIL_CHARCOAL . ';">
        We look forward to assisting you with your travel plans.<br><br>
        Warm regards,<br>
        <strong>Customer Assistance Team</strong><br>
        VisaAgency.in
      </td></tr>
    </table>';

    $body .= email_legal_footer();

    $html = email_render_layout($subject, $preheader, $body);

    $text = "Dear {$customerName},\n\n"
        . "Thank you for choosing VisaAgency.in. Your enquiry has been successfully registered with our team. "
        . "You can already track your enquiry using the tracking reference below. We also invite you to create "
        . "your free VisaAgency customer account to enjoy a more convenient and organised visa assistance experience.\n\n"
        . "Reference Number: {$referenceNumber}\n"
        . "Tracking Code: {$trackingCode}\n"
        . "Service: {$serviceName}\n"
        . "Status: Received\n\n"
        . "Benefits of creating your account:\n"
        . "1. View all your visa enquiries in one place\n"
        . "2. Track application progress\n"
        . "3. Download and access visa checklists\n"
        . "4. Upload and manage travel documents\n"
        . "5. Save your preferred countries\n"
        . "6. Manage family members and additional travellers\n"
        . "7. Receive important application notifications\n"
        . "8. Communicate with our support team\n\n"
        . "Create your free account: {$inviteUrl}\n"
        . "(This link is unique to you, single-use, and expires in 7 days.)\n\n"
        . "Prefer to just track your enquiry for now? {$trackUrl}\n\n"
        . "We look forward to assisting you with your travel plans.\n\n"
        . "Warm regards,\nCustomer Assistance Team\nVisaAgency.in\n\n"
        . "--\nVisaAgency.in (A unit of Tripgation Private Limited)\nCIN: U63030UP2020PTC128661\n"
        . "Support: +91 78448 19819 | info@tripgation.com | visaagency.in";

    return ['subject' => $subject, 'html' => $html, 'text' => $text];
}
