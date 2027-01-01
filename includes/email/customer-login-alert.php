<?php
/**
 * New Login Alert -- sent only when customer_check_and_register_device()
 * (includes/customer-db.php) determines a login came from a device/
 * browser not previously seen for this account, not on every login.
 * Matches the brief's "E. New Login Alert" spec.
 *
 * $data keys: customer_name, login_time (already human-formatted by the
 * caller), ip_address, device_description (from
 * customer_describe_user_agent()), reset_url.
 */

require_once __DIR__ . '/email-components.php';

function render_customer_login_alert_email(array $data): array
{
    $customerName = trim((string) ($data['customer_name'] ?? '')) ?: 'there';
    $loginTime = (string) ($data['login_time'] ?? gmdate('j F Y, g:i A') . ' UTC');
    $ipAddress = (string) ($data['ip_address'] ?? 'Not available');
    $deviceDescription = (string) ($data['device_description'] ?? 'Unknown device');
    $resetUrl = (string) ($data['reset_url'] ?? (email_base_url() . '/customer-forgot-password'));

    $subject = 'New Login to Your VISA AGENCY Account';
    $preheader = 'We noticed a login to your VISA AGENCY account from a new device.';

    $body = email_header('VisaAgency.in <info@visaagency.in>', '&#128274;');
    $body .= email_hero('New Login Detected', 'SECURITY ALERT');

    $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
      <tr><td style="padding:32px 32px 8px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:17px;color:' . EMAIL_CHARCOAL . ';padding-bottom:6px;"><strong>Dear ' . email_esc($customerName) . ',</strong></td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.7;color:' . EMAIL_MUTED . ';padding-bottom:22px;">
            We noticed a login to your VISA AGENCY account from a device we haven&rsquo;t seen before. If this was you, no action is needed.
          </td></tr>
        </table>
      </td></tr>
      <tr><td style="padding:0 32px 22px;">'
        . email_information_card([
            ['Date & Time', $loginTime, '&#128197;'],
            ['Device', $deviceDescription, '&#128241;'],
            ['IP Address', $ipAddress, '&#127760;'],
        ], 'Login Details')
        . '</td></tr>
      <tr><td style="padding:0 32px 22px;">'
        . email_notice('<strong>Wasn&rsquo;t this you?</strong> Reset your password immediately and contact our support team at +91 78448 19819 or info@tripgation.com.')
        . '</td></tr>
      <tr><td style="padding:0 32px 28px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="padding-bottom:16px;">' . email_action_button('Reset My Password', $resetUrl) . '</td></tr>
        </table>
      </td></tr>
    </table>';

    $body .= email_legal_footer();

    $html = email_render_layout($subject, $preheader, $body);

    $text = "Dear {$customerName},\n\n"
        . "We noticed a login to your VISA AGENCY account from a device we haven't seen before. If this was you, no action is needed.\n\n"
        . "Date & Time: {$loginTime}\n"
        . "Device: {$deviceDescription}\n"
        . "IP Address: {$ipAddress}\n\n"
        . "Wasn't this you? Reset your password immediately: {$resetUrl}\n"
        . "Or contact support: +91 78448 19819 | info@tripgation.com\n\n"
        . "Regards,\nVisaAgency.in\n\n"
        . "--\nVisaAgency.in (A unit of Tripgation Private Limited)\nCIN: U63030UP2020PTC128661\n"
        . "Support: +91 78448 19819 | info@tripgation.com | visaagency.in";

    return ['subject' => $subject, 'html' => $html, 'text' => $text];
}
