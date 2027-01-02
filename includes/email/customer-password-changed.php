<?php
/**
 * Password Change Confirmation -- sent immediately after a customer's
 * password is actually changed via customer-reset-password.php, as a
 * security notice (not a CTA email -- there's nothing to click, it's
 * purely "this happened, here's when, contact us if it wasn't you").
 *
 * $data keys: customer_name, changed_at (already human-formatted by the
 * caller, e.g. "1 January 2027, 6:45 PM IST").
 */

require_once __DIR__ . '/email-components.php';

function render_customer_password_changed_email(array $data): array
{
    $customerName = trim((string) ($data['customer_name'] ?? '')) ?: 'there';
    $changedAt = (string) ($data['changed_at'] ?? gmdate('j F Y, g:i A') . ' UTC');

    $subject = 'Your VISA AGENCY Password Has Been Updated';
    $preheader = 'This is a confirmation that your VISA AGENCY account password was just changed.';

    $body = email_header('VisaAgency.in <info@visaagency.in>', '&#128274;');
    $body .= email_hero('Password Updated', 'SECURITY NOTICE');

    $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
      <tr><td style="padding:32px 32px 8px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:17px;color:' . EMAIL_CHARCOAL . ';padding-bottom:6px;"><strong>Dear ' . email_esc($customerName) . ',</strong></td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.7;color:' . EMAIL_MUTED . ';padding-bottom:22px;">
            This is a confirmation that the password for your VISA AGENCY account was successfully updated.
          </td></tr>
        </table>
      </td></tr>
      <tr><td style="padding:0 32px 22px;">'
        . email_information_card([
            ['Changed On', $changedAt, '&#128197;'],
        ])
        . '</td></tr>
      <tr><td style="padding:0 32px 28px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.7;color:' . EMAIL_MUTED . ';">
            <strong>Didn&rsquo;t make this change?</strong> Please contact our support team immediately at +91 78448 19819 or info@tripgation.com so we can help secure your account.
          </td></tr>
        </table>
      </td></tr>
    </table>';

    $body .= email_legal_footer();

    $html = email_render_layout($subject, $preheader, $body);

    $text = "Dear {$customerName},\n\n"
        . "This is a confirmation that the password for your VISA AGENCY account was successfully updated.\n\n"
        . "Changed On: {$changedAt}\n\n"
        . "Didn't make this change? Please contact our support team immediately at +91 78448 19819 or info@tripgation.com so we can help secure your account.\n\n"
        . "Regards,\nVisaAgency.in\n\n"
        . "--\nVisaAgency.in (A unit of Tripgation Private Limited)\nCIN: U63030UP2020PTC128661\n"
        . "Support: +91 78448 19819 | info@tripgation.com | visaagency.in";

    return ['subject' => $subject, 'html' => $html, 'text' => $text];
}
