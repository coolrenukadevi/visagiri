<?php
/**
 * Successful Registration Confirmation -- sent ONLY after a customer's
 * email has actually been verified (see customer-verify-email.php),
 * never at signup time, matching the brief's "do not activate until
 * email verification is completed" requirement. See
 * includes/email/email-components.php for the shared component library.
 *
 * $data keys: customer_name, customer_ref, customer_email,
 * customer_mobile, registration_date (already human-formatted by the
 * caller), login_url.
 */

require_once __DIR__ . '/email-components.php';

function render_customer_registration_success_email(array $data): array
{
    $customerName = trim((string) ($data['customer_name'] ?? '')) ?: 'Customer';
    $customerRef = (string) ($data['customer_ref'] ?? '');
    $customerEmail = (string) ($data['customer_email'] ?? '');
    $customerMobile = (string) ($data['customer_mobile'] ?? '');
    $registrationDate = (string) ($data['registration_date'] ?? gmdate('j M Y'));
    $loginUrl = (string) ($data['login_url'] ?? (email_base_url() . '/customer-login'));

    $subject = 'Welcome to VISA AGENCY — Your Account is Successfully Registered';
    $preheader = 'Your email is verified and your VISA AGENCY account is now active.';

    $body = email_header('VisaAgency.in <info@visaagency.in>', '&#9993;');
    $body .= email_hero('You Are Successfully Registered!', 'VERIFIED');

    $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
      <tr><td style="padding:32px 32px 8px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:17px;color:' . EMAIL_CHARCOAL . ';padding-bottom:6px;"><strong>Dear ' . email_esc($customerName) . ',</strong></td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.7;color:' . EMAIL_MUTED . ';padding-bottom:22px;">
            Thank you for registering with VISA AGENCY. Your email address has been successfully verified and your customer account is now active. You can now access your customer dashboard to submit enquiries, create visa checklists, manage documents and track your applications.
          </td></tr>
        </table>
      </td></tr>
      <tr><td style="padding:0 32px 22px;">'
        . email_information_card([
            ['Customer ID', $customerRef, '&#128100;'],
            ['Registered Email', $customerEmail, '&#9993;'],
            ['Mobile Number', $customerMobile, '&#128222;'],
            ['Email Verification', 'Verified', '&#9989;'],
            ['Registration Date', $registrationDate, '&#128197;'],
            ['Account Status', 'Active', '&#9989;'],
        ], 'Customer Registration Details')
        . '</td></tr>
      <tr><td style="padding:0 32px 28px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="padding-bottom:16px;">' . email_action_button('Login to My Account', $loginUrl) . '</td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.7;color:' . EMAIL_MUTED . ';">
            Your VISA AGENCY account is ready. Our team is here to support you throughout your visa and travel journey.
          </td></tr>
        </table>
      </td></tr>
    </table>';

    $body .= email_legal_footer();

    $html = email_render_layout($subject, $preheader, $body);

    $text = "Dear {$customerName},\n\n"
        . "Thank you for registering with VISA AGENCY. Your email address has been successfully verified and your customer account is now active.\n\n"
        . "Customer ID: {$customerRef}\n"
        . "Registered Email: {$customerEmail}\n"
        . "Mobile Number: {$customerMobile}\n"
        . "Email Verification Status: Verified\n"
        . "Registration Date: {$registrationDate}\n"
        . "Account Status: Active\n\n"
        . "You can now access your customer dashboard to submit enquiries, create visa checklists, manage documents and track your applications.\n\n"
        . "Login to your account: {$loginUrl}\n\n"
        . "Your VISA AGENCY account is ready. Our team is here to support you throughout your visa and travel journey.\n\n"
        . "Warm Regards,\nVISA AGENCY Customer Support Team\n\n"
        . "--\nVisaAgency.in (A unit of Tripgation Private Limited)\nCIN: U63030UP2020PTC128661\n"
        . "Support: +91 78448 19819 | info@tripgation.com | visaagency.in";

    return ['subject' => $subject, 'html' => $html, 'text' => $text];
}
