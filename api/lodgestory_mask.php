<?php
// api/lodgestory_mask.php - Lodgestory Phone Masking & Plate Verification Endpoint
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../app/Models/QRCodeModel.php';
require_once __DIR__ . '/../app/Models/SubmissionModel.php';
require_once __DIR__ . '/../app/Services/LodgestoryService.php';

$rawInput = file_get_contents('php://input');
$jsonInput = json_decode($rawInput, true) ?? [];
$params = array_merge($_GET, $_POST, $jsonInput);

$codeNumber = sanitize($params['code'] ?? ($params['code_number'] ?? 'QRC-853B-32D7'));
$customerInput = sanitize($params['customer_number'] ?? ($params['phone'] ?? '9723914037'));
$inputPlate4 = strtoupper(trim(preg_replace('/[^\w]/', '', $params['last_4_digits'] ?? ($params['plate_last_4'] ?? ''))));

$qrModel = new QRCodeModel($pdo);
$subModel = new SubmissionModel($pdo);

$qrRecord = $qrModel->findByCode($codeNumber);
$subRecord = $qrRecord ? $subModel->getByQrId($qrRecord['id']) : null;

if (!$subRecord) {
    // Fallback default sample QR code
    $qrRecord = $qrModel->findByCode('QRC-853B-32D7');
    $subRecord = $qrRecord ? $subModel->getByQrId($qrRecord['id']) : null;
}

$ownerDetails = $subModel->extractOwnerDetails($subRecord['response_data'] ?? []);
$followMeNumber = $ownerDetails['clean_owner_mobile'] ?: '9723914037';
$registeredPlateClean = strtoupper(trim(preg_replace('/[^\w]/', '', $ownerDetails['car_number'] ?? '0104')));
$registeredPlate4 = substr($registeredPlateClean, -4);

// 1. VERIFY LAST 4 DIGITS OF NUMBER PLATE IF PROVIDED
if (!empty($inputPlate4) && !empty($registeredPlate4)) {
    if ($inputPlate4 !== $registeredPlate4) {
        echo json_encode([
            'success' => false,
            'message' => 'The last 4 digits of the vehicle number plate do not match. Please verify the license plate and try again.'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// Format user phone number
$cleanUserDigits = preg_replace('/[^\d]/', '', $customerInput);
if (strlen($cleanUserDigits) > 10) {
    $cleanUserDigits = substr($cleanUserDigits, -10);
}
if (empty($cleanUserDigits) || strlen($cleanUserDigits) < 10) {
    echo json_encode([
        'success' => false,
        'message' => 'Please enter a valid 10-digit mobile phone number.'
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

$formattedCustomer = '+91' . $cleanUserDigits;

// 2. STORE USER PHONE NUMBER IN DATABASE (inbound_call_mappings)
try {
    $mapStmt = $pdo->prepare("
        INSERT INTO inbound_call_mappings (code_number, owner_phone, visitor_ip, status, created_at)
        VALUES (?, ?, ?, 'active', CURRENT_TIMESTAMP)
    ");
    $mapStmt->execute([$codeNumber, $formattedCustomer, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
} catch (Throwable $e) {}

// 3. FETCH CUSTOMER NUMBER FROM DATABASE FOR CALLING API
$customerNumberForApi = $formattedCustomer;
try {
    $dbCheck = $pdo->prepare("SELECT owner_phone FROM inbound_call_mappings WHERE code_number = ? ORDER BY id DESC LIMIT 1");
    $dbCheck->execute([$codeNumber]);
    $dbRecord = $dbCheck->fetch();
    if (!empty($dbRecord['owner_phone'])) {
        $customerNumberForApi = $dbRecord['owner_phone'];
    }
} catch (Throwable $e) {}

// 4. EXECUTE LODGESTORY MASKING SERVICE USING FETCHED DB CUSTOMER NUMBER
$lodgestory = new LodgestoryService();
$maskResult = $lodgestory->registerCustomerMasking($customerNumberForApi, $followMeNumber, $codeNumber);

$assignedDid = $maskResult['assigned_did'] ?? '+919217339856';

// 5. LOG CALL SESSION TO DATABASE (call_logs)
try {
    $logStmt = $pdo->prepare("
        INSERT INTO call_logs (code_number, caller_phone, user_number, owner_phone, ivr_number, api_response, created_at)
        VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
    ");
    $logStmt->execute([
        $codeNumber,
        $customerNumberForApi,
        $customerNumberForApi,
        $followMeNumber,
        $assignedDid,
        json_encode($maskResult, JSON_UNESCAPED_UNICODE)
    ]);
} catch (Throwable $e) {}

// 6. RETURN SUCCESS JSON WITH DID & DIAL LINK
echo json_encode([
    'success' => true,
    'assigned_did' => $assignedDid,
    'customer_number' => $customerNumberForApi,
    'follow_me_number' => $followMeNumber,
    'code_number' => $codeNumber,
    'instruction' => "Connecting your call via DID {$assignedDid}...",
    'tel_link' => "tel:" . preg_replace('/[^\d\+]/', '', $assignedDid),
    'lodgestory_data' => $maskResult
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
exit;
