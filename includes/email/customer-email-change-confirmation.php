<?php
/**
 * Email-change confirmation -- sent to the NEW address a customer enters
 * on customer-profile.php's Contact Details tab. The account's verified
 * login email is only swapped once this link is clicked (see
 * customer_confirm_email_change() in includes/customer-db.php); this
 * email going unclicked leaves the old address as the account's login
 * email indefinitely.
 *
 * $data keys: customer_name, new_email, confirm_url, expires_hours.
 */

require_once __DIR__ . '/email-components.php';

function render_customer_email_change_confirmation_email(array $data): array
{
    $customerName = trim((string) ($data['customer_name'] ?? '')) ?: 'there';
    $newEmail = (string) ($data['new_email'] ?? '');
    $confirmUrl = (string) ($data['confirm_url'] ?? '');
    $expiresHours = (int) ($data['expires_hours'] ?? 24);

    $subject = 'Confirm Your New Email Address — VISA AGENCY';
    $preheader = 'One click to confirm ' . $newEmail . ' as your VISA AGENCY account email.';

    $body = email_header('VisaAgency.in <info@visaagency.in>', '&#9993;');
    $body .= email_hero('Confirm Your New Email Address');

    $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
      <tr><td style="padding:32px 32px 8px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:17px;color:' . EMAIL_CHARCOAL . ';padding-bottom:6px;"><strong>Dear ' . email_esc($customerName) . ',</strong></td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.7;color:' . EMAIL_MUTED . ';padding-bottom:22px;">
            You requested to change your VISA AGENCY account email to <strong>' . email_esc($newEmail) . '</strong>. Click the button below to confirm this address. Your account will keep logging in with your current email until you do.
          </td></tr>
        </table>
      </td></tr>
      <tr><td style="padding:0 32px 24px;">' . email_action_button('Confirm New Email', $confirmUrl) . '</td></tr>
      <tr><td style="padding:0 32px 22px;">'
        . email_notice('This link expires in <strong>' . $expiresHours . ' hours</strong> and can only be used once.')
        . '</td></tr>
      <tr><td style="padding:0 32px 28px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.7;color:' . EMAIL_MUTED . ';">
            Didn&rsquo;t request this change? You can safely ignore this email — your account email will not change unless this link is clicked.
          </td></tr>
        </table>
      </td></tr>
    </table>';

    $body .= email_legal_footer();

    $html = email_render_layout($subject, $preheader, $body);

    $text = "Dear {$customerName},\n\n"
        . "You requested to change your VISA AGENCY account email to {$newEmail}. Use the link below to confirm this address. Your account will keep logging in with your current email until you do.\n\n"
        . "Confirm your new email: {$confirmUrl}\n\n"
        . "This link expires in {$expiresHours} hours and can only be used once.\n\n"
        . "Didn't request this change? You can safely ignore this email.\n\n"
        . "Regards,\nVisaAgency.in\n\n"
        . "--\nVisaAgency.in (A unit of Tripgation Private Limited)\nCIN: U63030UP2020PTC128661\n"
        . "Support: +91 78448 19819 | info@tripgation.com | visaagency.in";

    return ['subject' => $subject, 'html' => $html, 'text' => $text];
}
