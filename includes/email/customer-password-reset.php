<?php
/**
 * Password Reset Email -- sent when a customer requests a reset via
 * customer-forgot-password.php. Only ever sent if the account actually
 * exists and is active (the handler itself replies with the same
 * generic "if an account exists..." message either way, so this
 * template's existence/non-existence is never itself a signal).
 *
 * $data keys: customer_name, reset_url, expires_minutes.
 */

require_once __DIR__ . '/email-components.php';

function render_customer_password_reset_email(array $data): array
{
    $customerName = trim((string) ($data['customer_name'] ?? '')) ?: 'there';
    $resetUrl = (string) ($data['reset_url'] ?? '');
    $expiresMinutes = (int) ($data['expires_minutes'] ?? 60);

    $subject = 'Reset Your VISA AGENCY Account Password';
    $preheader = 'Use this secure link to reset your VISA AGENCY account password.';

    $body = email_header('VisaAgency.in <info@visaagency.in>', '&#128274;');
    $body .= email_hero('Reset Your Password');

    $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
      <tr><td style="padding:32px 32px 8px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:17px;color:' . EMAIL_CHARCOAL . ';padding-bottom:6px;"><strong>Dear ' . email_esc($customerName) . ',</strong></td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.7;color:' . EMAIL_MUTED . ';padding-bottom:22px;">
            We received a request to reset the password on your VISA AGENCY account. Click the button below to choose a new password.
          </td></tr>
        </table>
      </td></tr>
      <tr><td style="padding:0 32px 24px;">' . email_action_button('Reset My Password', $resetUrl) . '</td></tr>
      <tr><td style="padding:0 32px 22px;">'
        . email_notice('This link expires in <strong>' . $expiresMinutes . ' minutes</strong> and can only be used once.')
        . '</td></tr>
      <tr><td style="padding:0 32px 28px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.7;color:' . EMAIL_MUTED . ';">
            <strong>Didn&rsquo;t request this?</strong> Your password has not been changed. You can safely ignore this email, or contact support if you have concerns about your account&rsquo;s security.
          </td></tr>
        </table>
      </td></tr>
    </table>';

    $body .= email_legal_footer();

    $html = email_render_layout($subject, $preheader, $body);

    $text = "Dear {$customerName},\n\n"
        . "We received a request to reset the password on your VISA AGENCY account. Use the link below to choose a new password.\n\n"
        . "Reset your password: {$resetUrl}\n\n"
        . "This link expires in {$expiresMinutes} minutes and can only be used once.\n\n"
        . "Didn't request this? Your password has not been changed. You can safely ignore this email, or contact support if you have concerns about your account's security.\n\n"
        . "Regards,\nVisaAgency.in\n\n"
        . "--\nVisaAgency.in (A unit of Tripgation Private Limited)\nCIN: U63030UP2020PTC128661\n"
        . "Support: +91 78448 19819 | info@tripgation.com | visaagency.in";

    return ['subject' => $subject, 'html' => $html, 'text' => $text];
}
