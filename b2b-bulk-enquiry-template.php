<?php
/**
 * Streams a downloadable CSV template for b2b-bulk-enquiry.php. Columns
 * match b2b_validate_application_row()'s field set exactly -- one changed
 * there must be changed here too.
 */
require_once __DIR__ . '/includes/partner-auth.php';
partner_require_login();
partner_require_permission('create_application');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="visaagency-bulk-enquiry-template.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['full_name', 'email', 'mobile', 'passport_number', 'nationality', 'visa_category', 'destination_country', 'visa_type', 'travel_date', 'travellers', 'message']);
fputcsv($out, ['Ravi Kumar', 'ravi.kumar@example.com', '9876543210', 'Z1234567', 'Indian', 'Tourist Visa', 'Japan', 'Tourist', '2027-06-15', '1', 'Prefers morning appointment slots.']);
fclose($out);
