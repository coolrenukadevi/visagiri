<?php
/**
 * Registration Verification Email -- sent immediately after a customer
 * signs up (pending_verification account already created). See
 * includes/email/email-components.php for the shared component library
 * this is built from, and customer-signup-handler.php /
 * customer-resend-verification-handler.php for the two callers.
 *
 * $data keys: customer_name, verify_url (absolute, carries the raw
 * single-use token in its query string), expires_hours.
 */

require_once __DIR__ . '/email-components.php';

function render_customer_email_verification_email(array $data): array
{
    $customerName = trim((string) ($data['customer_name'] ?? '')) ?: 'there';
    $verifyUrl = (string) ($data['verify_url'] ?? '');
    $expiresHours = (int) ($data['expires_hours'] ?? 24);

    $subject = 'Verify Your Email Address — VISA AGENCY';
    $preheader = 'One click to verify your email and activate your VISA AGENCY account.';

    $body = email_header('VisaAgency.in <info@visaagency.in>', '&#9993;');
    $body .= email_hero('Verify Your Email Address');

    $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
      <tr><td style="padding:32px 32px 8px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:17px;color:' . EMAIL_CHARCOAL . ';padding-bottom:6px;"><strong>Dear ' . email_esc($customerName) . ',</strong></td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.7;color:' . EMAIL_MUTED . ';padding-bottom:22px;">
            Thank you for creating a VISA AGENCY account. Please confirm this is your email address by clicking the button below — your account will not be active until it is verified.
          </td></tr>
        </table>
      </td></tr>
      <tr><td style="padding:0 32px 24px;">' . email_action_button('Verify Email Address', $verifyUrl) . '</td></tr>
      <tr><td style="padding:0 32px 22px;">'
        . email_notice('This link expires in <strong>' . $expiresHours . ' hours</strong> and can only be used once. If it has expired, you can request a new one from the verification page.')
        . '</td></tr>
      <tr><td style="padding:0 32px 28px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.7;color:' . EMAIL_MUTED . ';">
            Didn&rsquo;t create this account? You can safely ignore this email — no account will be activated without verification.
          </td></tr>
        </table>
      </td></tr>
    </table>';

    $body .= email_legal_footer();

    $html = email_render_layout($subject, $preheader, $body);

    $text = "Dear {$customerName},\n\n"
        . "Thank you for creating a VISA AGENCY account. Please confirm this is your email address using the link below — your account will not be active until it is verified.\n\n"
        . "Verify your email: {$verifyUrl}\n\n"
        . "This link expires in {$expiresHours} hours and can only be used once.\n\n"
        . "Didn't create this account? You can safely ignore this email.\n\n"
        . "Regards,\nVisaAgency.in\n\n"
        . "--\nVisaAgency.in (A unit of Tripgation Private Limited)\nCIN: U63030UP2020PTC128661\n"
        . "Support: +91 78448 19819 | info@tripgation.com | visaagency.in";

    return ['subject' => $subject, 'html' => $html, 'text' => $text];
}
