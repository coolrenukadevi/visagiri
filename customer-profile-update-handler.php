<?php
/**
 * AJAX JSON handler shared by all three real My Profile tabs (Personal
 * Information, Contact Details, Passport & Travel Identity) -- each tab
 * is its own <form> and posts only its own fields, so this only touches
 * columns that are actually present in the request (via
 * array_key_exists(), not `?? ''`): saving the Contact Details tab must
 * never blank out Personal Information's columns and vice versa. Every
 * field is optional -- a customer can save a partial profile -- but
 * whatever IS submitted is validated for real (a malformed PAN, DOB or
 * email is rejected with a field-specific message, never silently
 * stored). The account login email (customers.email) is NOT editable
 * here -- see customer-email-change-handler.php for that, which requires
 * confirmation before it takes effect.
 */
require_once __DIR__ . '/includes/customer-auth.php';
require_once __DIR__ . '/includes/customer-csrf.php';
require_once __DIR__ . '/includes/rate-limit.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

customer_require_login();
customer_csrf_require_or_json403();

$pdo = customer_db();
if (!rate_limit_allow($pdo, 'customer-profile-update', 20, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait a minute and try again.']);
    exit;
}

$customerId = customer_session_id();
$errors = [];
$set = []; // column => bound value, only for fields actually present in this request

if (array_key_exists('full_name', $_POST)) {
    $fullName = trim((string) $_POST['full_name']);
    if ($fullName === '' || mb_strlen($fullName) > 120) {
        $errors['full_name'] = 'Please enter your full name.';
    } else {
        $set['full_name'] = $fullName;
    }
}

if (array_key_exists('date_of_birth', $_POST)) {
    $dob = trim((string) $_POST['date_of_birth']);
    if ($dob === '') {
        $set['date_of_birth'] = null;
    } else {
        $d = DateTimeImmutable::createFromFormat('Y-m-d', $dob);
        $today = new DateTimeImmutable('today');
        if (!$d || $d->format('Y-m-d') !== $dob || $d >= $today || $d < $today->modify('-120 years')) {
            $errors['date_of_birth'] = 'Please enter a valid date of birth.';
        } else {
            $set['date_of_birth'] = $dob;
        }
    }
}

if (array_key_exists('pan_number', $_POST)) {
    $pan = strtoupper(trim((string) $_POST['pan_number']));
    if ($pan !== '' && !preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $pan)) {
        $errors['pan_number'] = 'PAN should be in the format ABCDE1234F.';
    } else {
        $set['pan_number'] = $pan ?: null;
    }
}

$passportChanged = false;
if (array_key_exists('passport_number', $_POST)) {
    $passportNumber = strtoupper(trim((string) $_POST['passport_number']));
    if ($passportNumber !== '' && !preg_match('/^[A-Z0-9]{5,15}$/', $passportNumber)) {
        $errors['passport_number'] = 'Please enter a valid passport number.';
    } else {
        $set['passport_number'] = $passportNumber ?: null;
    }
}
if (array_key_exists('passport_expiry_date', $_POST)) {
    $passportExpiry = trim((string) $_POST['passport_expiry_date']);
    if ($passportExpiry === '') {
        $set['passport_expiry_date'] = null;
        $passportChanged = true;
    } else {
        $d = DateTimeImmutable::createFromFormat('Y-m-d', $passportExpiry);
        if (!$d || $d->format('Y-m-d') !== $passportExpiry) {
            $errors['passport_expiry_date'] = 'Please enter a valid passport expiry date.';
        } else {
            $set['passport_expiry_date'] = $passportExpiry;
            $passportChanged = true;
        }
    }
}

$phoneFields = ['secondary_mobile' => 'Please enter a valid phone number.', 'whatsapp_number' => 'Please enter a valid WhatsApp number.'];
foreach ($phoneFields as $field => $message) {
    if (array_key_exists($field, $_POST)) {
        $val = trim((string) $_POST[$field]);
        if ($val !== '' && !preg_match('/^[0-9+\-\s]{7,16}$/', $val)) {
            $errors[$field] = $message;
        } else {
            $set[$field] = $val ?: null;
        }
    }
}

$emailFields = ['official_email' => 'Please enter a valid official email address.', 'personal_email' => 'Please enter a valid personal email address.'];
foreach ($emailFields as $field => $message) {
    if (array_key_exists($field, $_POST)) {
        $val = trim((string) $_POST[$field]);
        if ($val !== '' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
            $errors[$field] = $message;
        } else {
            $set[$field] = $val ?: null;
        }
    }
}

// Free-text / select fields with no further validation beyond a length
// cap -- each is optional and simply stored as given when present.
$plainFields = [
    'nationality', 'country_of_residence', 'current_city', 'state_province', 'gender', 'postal_code',
    'preferred_contact_method', 'preferred_contact_time', 'preferred_language',
    'employment_status', 'occupation', 'designation', 'employer_name', 'company_address', 'business_type',
    'industry', 'company_website', 'years_of_experience', 'annual_income', 'business_ownership_status',
    'professional_contact', 'preferred_departure_airport', 'preferred_application_city', 'preferred_visa_category',
    'preferred_travel_class', 'preferred_accommodation_type', 'preferred_travel_purpose', 'preferred_travel_language',
];
foreach ($plainFields as $field) {
    if (array_key_exists($field, $_POST)) {
        $val = trim((string) $_POST[$field]);
        if (mb_strlen($val) > 120) {
            $errors[$field] = 'This value is too long.';
        } else {
            $set[$field] = $val ?: null;
        }
    }
}
$longTextFields = ['residential_address' => 500, 'travel_history_notes' => 2000];
foreach ($longTextFields as $field => $maxLen) {
    if (array_key_exists($field, $_POST)) {
        $val = trim((string) $_POST[$field]);
        if (mb_strlen($val) > $maxLen) {
            $errors[$field] = 'This is too long.';
        } else {
            $set[$field] = $val ?: null;
        }
    }
}

if ($errors) {
    echo json_encode(['success' => false, 'message' => 'Please fix the highlighted fields.', 'errors' => $errors]);
    exit;
}

if (!$set) {
    echo json_encode(['success' => true, 'message' => 'Nothing to update.']);
    exit;
}

// A changed passport expiry date means a renewed (or corrected) passport
// -- the 6-month reminder must be able to fire again for the new date,
// so the "already alerted" flag is cleared whenever the date changes.
if ($passportChanged) {
    $set['passport_expiry_alert_sent_at'] = null;
}

$set['updated_at'] = gmdate('c');

$assignments = implode(', ', array_map(fn($col) => "$col = ?", array_keys($set)));
$params = array_values($set);
$params[] = $customerId;

$pdo->prepare("UPDATE customers SET $assignments WHERE id = ?")->execute($params);

echo json_encode(['success' => true, 'message' => 'Profile updated successfully.']);
