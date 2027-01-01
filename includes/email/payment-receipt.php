<?php
/**
 * Payment Receipt -- sent to the customer whenever staff record a
 * payment against their enquiry (admin/enquiry.php "add_payment"
 * action). There was previously no customer-facing email for this at
 * all -- only an internal crm_notify() row -- so this is a genuinely
 * new send, not a redesign of an existing one. See
 * includes/email/email-components.php for the shared component
 * library this is built from.
 *
 * $data keys: customer_name, reference_number, tracking_code,
 * service_name, payment_amount, payment_method, payment_reference
 * (the transaction/UPI reference, optional), payment_date
 * (human-formatted by the caller), total_paid, balance_due (both
 * floats, already computed by the caller -- reuse crm_payment_status()
 * rather than recomputing here, so the figures always match the CRM).
 */

require_once __DIR__ . '/email-components.php';

function email_money(float $amount): string
{
    return '₹' . number_format($amount, 2);
}

function render_payment_receipt_email(array $data): array
{
    $customerName = trim((string) ($data['customer_name'] ?? '')) ?: 'Applicant';
    $referenceNumber = (string) ($data['reference_number'] ?? '');
    $trackingCode = (string) ($data['tracking_code'] ?? '');
    $serviceName = trim((string) ($data['service_name'] ?? ''));
    $paymentAmount = (float) ($data['payment_amount'] ?? 0);
    $paymentMethod = trim((string) ($data['payment_method'] ?? ''));
    $paymentReference = trim((string) ($data['payment_reference'] ?? ''));
    $paymentDate = (string) ($data['payment_date'] ?? gmdate('j F Y') );
    $totalPaid = (float) ($data['total_paid'] ?? $paymentAmount);
    $balanceDue = (float) ($data['balance_due'] ?? 0);

    $trackUrl = email_base_url() . '/track-application';

    $subject = 'Payment Received — ' . email_money($paymentAmount) . ' — ' . $trackingCode;
    $preheader = 'We have received your payment of ' . email_money($paymentAmount) . ' for ' . $trackingCode . '.';

    $infoRows = [
        ['Amount Received', email_money($paymentAmount), '&#128176;'],
    ];
    if ($paymentMethod !== '') {
        $infoRows[] = ['Payment Method', $paymentMethod, '&#128179;'];
    }
    if ($paymentReference !== '') {
        $infoRows[] = ['Payment Reference', $paymentReference, '&#128220;'];
    }
    $infoRows[] = ['Payment Date', $paymentDate, '&#128197;'];
    $infoRows[] = ['Reference Number', $referenceNumber, '&#128203;'];
    $infoRows[] = ['Tracking Code', $trackingCode, '&#128273;'];
    if ($serviceName !== '') {
        $infoRows[] = ['Service', $serviceName, '&#128188;'];
    }

    $balanceRows = [
        ['Total Paid So Far', email_money($totalPaid), '&#9989;'],
        ['Balance Due', email_money($balanceDue), $balanceDue > 0 ? '&#9203;' : '&#127881;'],
    ];

    $body = email_header('VisaAgency.in <info@visaagency.in>', '&#9993;');
    $body .= email_hero('Payment Received', email_money($paymentAmount));

    $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
      <tr><td style="padding:32px 32px 8px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:17px;color:' . EMAIL_CHARCOAL . ';padding-bottom:6px;"><strong>Dear ' . email_esc($customerName) . ',</strong></td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.7;color:' . EMAIL_MUTED . ';padding-bottom:22px;">
            Thank you. We have received your payment and this has been recorded against your visa application.
          </td></tr>
        </table>
      </td></tr>
      <tr><td style="padding:0 32px 18px;">'
        . email_information_card($infoRows, 'Payment Details')
        . '</td></tr>
      <tr><td style="padding:0 32px 22px;">'
        . email_information_card($balanceRows, 'Account Summary')
        . '</td></tr>'
        . ($balanceDue > 0
            ? '<tr><td style="padding:0 32px 22px;">'
                . email_notice('<strong>A balance of ' . email_money($balanceDue) . ' remains.</strong> Our team will reach out regarding the remaining payment, or you can contact us directly.')
                . '</td></tr>'
            : '<tr><td style="padding:0 32px 22px;">'
                . email_notice('<strong>Your account is now fully paid.</strong> No further payment is due at this time.', '&#127881;')
                . '</td></tr>')
        . '<tr><td style="padding:0 32px 28px;" align="left">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:bold;color:' . EMAIL_BURGUNDY . ';padding-bottom:12px;">Track Your Application</td></tr>
          <tr><td style="padding-bottom:16px;">' . email_action_button('Track Your Application', $trackUrl) . '</td></tr>
          <tr><td style="font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.7;color:' . EMAIL_MUTED . ';">
            This email is a confirmation of payment received and is not a GST/tax invoice. Please contact us if you require a formal invoice.
          </td></tr>
        </table>
      </td></tr>
    </table>';

    $body .= email_legal_footer();

    $html = email_render_layout($subject, $preheader, $body);

    $text = "Dear {$customerName},\n\n"
        . "Thank you. We have received your payment and this has been recorded against your visa application.\n\n"
        . "Amount Received: " . email_money($paymentAmount) . "\n"
        . ($paymentMethod !== '' ? "Payment Method: {$paymentMethod}\n" : '')
        . ($paymentReference !== '' ? "Payment Reference: {$paymentReference}\n" : '')
        . "Payment Date: {$paymentDate}\n"
        . "Reference Number: {$referenceNumber}\n"
        . "Tracking Code: {$trackingCode}\n"
        . ($serviceName !== '' ? "Service: {$serviceName}\n" : '')
        . "\nTotal Paid So Far: " . email_money($totalPaid) . "\n"
        . "Balance Due: " . email_money($balanceDue) . "\n\n"
        . ($balanceDue > 0
            ? "A balance of " . email_money($balanceDue) . " remains. Our team will reach out regarding the remaining payment, or you can contact us directly.\n\n"
            : "Your account is now fully paid. No further payment is due at this time.\n\n")
        . "Track your application anytime at:\n{$trackUrl}\n\n"
        . "This email is a confirmation of payment received and is not a GST/tax invoice. Please contact us if you require a formal invoice.\n\n"
        . "Regards,\nVisaAgency.in\n\n"
        . "--\nVisaAgency.in (A unit of Tripgation Private Limited)\nCIN: U63030UP2020PTC128661\n"
        . "Support: +91 78448 19819 | info@tripgation.com | visaagency.in";

    return ['subject' => $subject, 'html' => $html, 'text' => $text];
}
