<?php
/**
 * Passport expiry reminder -- sent once per customer when their
 * customer-profile.php passport_expiry_date falls within 6 months, via
 * customer_check_passport_expiries() / customer-passport-expiry-check.php
 * (the cron entry point). Mirrors the existing email component library
 * exactly, same as every other customer-facing template in
 * includes/email/.
 *
 * $data keys: customer_name, passport_number_masked, expiry_date
 * (display string, e.g. "15 Mar 2027"), days_left.
 */

require_once __DIR__ . '/email-components.php';

function render_customer_passport_expiry_reminder_email(array $data): array
{
    $customerName = trim((string) ($data['customer_name'] ?? '')) ?: 'there';
    $passportMasked = (string) ($data['passport_number_masked'] ?? '');
    $expiryDate = (string) ($data['expiry_date'] ?? '');
    $daysLeft = (int) ($data['days_left'] ?? 0);
    $profileUrl = email_base_url() . '/customer-profile.php';

    $subject = 'Your Passport Expires in ' . $daysLeft . ' Days — VISA AGENCY';
    $preheader = 'Your passport ' . $passportMasked . ' expires on ' . $expiryDate . '.';

    $body = email_header('VisaAgency.in <info@visaagency.in>', '&#128273;');
    $body .= email_hero('Passport Expiry Reminder');

    $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
      <tr><td style="padding:32px 32px 8px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:17px;color:' . EMAIL_CHARCOAL . ';padding-bottom:6px;"><strong>Dear ' . email_esc($customerName) . ',</strong></td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.7;color:' . EMAIL_MUTED . ';padding-bottom:22px;">
            Our records show your passport <strong>' . email_esc($passportMasked) . '</strong> is due to expire on <strong>' . email_esc($expiryDate) . '</strong> (' . $daysLeft . ' days from now). Most countries require at least 6 months of passport validity for a visa application, so this is a good time to plan a renewal if you have any upcoming travel.
          </td></tr>
        </table>
      </td></tr>
      <tr><td style="padding:0 32px 24px;">' . email_action_button('View My Profile', $profileUrl) . '</td></tr>
      <tr><td style="padding:0 32px 22px;">'
        . email_notice('Already renewed your passport? Update your passport details on your profile and we\'ll track the new expiry date instead.')
        . '</td></tr>
    </table>';

    $body .= email_legal_footer();

    $html = email_render_layout($subject, $preheader, $body);

    $text = "Dear {$customerName},\n\n"
        . "Our records show your passport {$passportMasked} is due to expire on {$expiryDate} ({$daysLeft} days from now). Most countries require at least 6 months of passport validity for a visa application, so this is a good time to plan a renewal if you have any upcoming travel.\n\n"
        . "View your profile: {$profileUrl}\n\n"
        . "Already renewed your passport? Update your details there and we'll track the new expiry date instead.\n\n"
        . "Regards,\nVisaAgency.in\n\n"
        . "--\nVisaAgency.in (A unit of Tripgation Private Limited)\nCIN: U63030UP2020PTC128661\n"
        . "Support: +91 78448 19819 | info@tripgation.com | visaagency.in";

    return ['subject' => $subject, 'html' => $html, 'text' => $text];
}
