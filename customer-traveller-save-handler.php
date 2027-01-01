<?php
/**
 * AJAX JSON handler: add or edit a traveller on the Family & Additional
 * Travellers tab. Creates a new record when traveller_id is absent/0;
 * otherwise updates the existing one after re-checking it belongs to
 * the logged-in customer. A minor (DOB implying under 18) requires a
 * guardian name -- enforced here, not just hinted at in the UI.
 */
require_once __DIR__ . '/includes/customer-travellers-db.php';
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

$pdo = customer_travellers_db();
if (!rate_limit_allow($pdo, 'customer-traveller-save', 30, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait a minute and try again.']);
    exit;
}

$customerId = customer_session_id();
$travellerId = filter_input(INPUT_POST, 'traveller_id', FILTER_VALIDATE_INT);

$fullName = trim((string) ($_POST['full_name'] ?? ''));
$dob = trim((string) ($_POST['date_of_birth'] ?? ''));
$gender = trim((string) ($_POST['gender'] ?? ''));
$nationality = trim((string) ($_POST['nationality'] ?? ''));
$relationship = trim((string) ($_POST['relationship'] ?? ''));
$passportNumber = strtoupper(trim((string) ($_POST['passport_number'] ?? '')));
$passportExpiry = trim((string) ($_POST['passport_expiry_date'] ?? ''));
$guardianName = trim((string) ($_POST['guardian_name'] ?? ''));
$guardianRelationship = trim((string) ($_POST['guardian_relationship'] ?? ''));

$errors = [];

if ($fullName === '' || mb_strlen($fullName) > 120) {
    $errors['full_name'] = 'Please enter the traveller\'s full legal name.';
}
if (!in_array($relationship, TRAVELLER_RELATIONSHIPS, true)) {
    $errors['relationship'] = 'Please select a relationship.';
}
if ($dob !== '') {
    $d = DateTimeImmutable::createFromFormat('Y-m-d', $dob);
    $today = new DateTimeImmutable('today');
    if (!$d || $d->format('Y-m-d') !== $dob || $d >= $today || $d < $today->modify('-120 years')) {
        $errors['date_of_birth'] = 'Please enter a valid date of birth.';
    }
}
if ($passportNumber !== '' && !preg_match('/^[A-Z0-9]{5,15}$/', $passportNumber)) {
    $errors['passport_number'] = 'Please enter a valid passport number.';
}
if ($passportExpiry !== '') {
    $d = DateTimeImmutable::createFromFormat('Y-m-d', $passportExpiry);
    if (!$d || $d->format('Y-m-d') !== $passportExpiry) {
        $errors['passport_expiry_date'] = 'Please enter a valid passport expiry date.';
    }
}

// Minor protection: a guardian name is required whenever the DOB
// indicates the traveller is under 18 -- checked here even if the
// front-end's own conditional-required hint was bypassed.
if (!$errors && customer_traveller_is_minor($dob) && $guardianName === '') {
    $errors['guardian_name'] = 'A guardian name is required for a traveller under 18.';
}

if ($errors) {
    echo json_encode(['success' => false, 'message' => 'Please fix the highlighted fields.', 'errors' => $errors]);
    exit;
}

$data = [
    'full_name' => $fullName,
    'date_of_birth' => $dob,
    'gender' => $gender,
    'nationality' => $nationality,
    'relationship' => $relationship,
    'passport_number' => $passportNumber,
    'passport_expiry_date' => $passportExpiry,
    'guardian_name' => $guardianName,
    'guardian_relationship' => $guardianRelationship,
];

if ($travellerId) {
    $existing = customer_traveller_find($pdo, $travellerId, $customerId);
    if (!$existing) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Traveller not found.']);
        exit;
    }
    customer_traveller_update($pdo, $travellerId, $data);
    echo json_encode(['success' => true, 'message' => 'Traveller updated.', 'traveller_id' => $travellerId]);
} else {
    $newId = customer_traveller_create($pdo, $customerId, $data);
    echo json_encode(['success' => true, 'message' => 'Traveller added.', 'traveller_id' => $newId]);
}
