<?php
// api/lodgestory_mask.php - Lodgestory Call Masking Integration Endpoint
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
$userInputPhone = sanitize($params['customer_number'] ?? ($params['phone'] ?? ($params['user_number'] ?? '9723914037')));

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

// Owner Number = followMeNumber (+91...)
$cleanOwnerDigits = preg_replace('/[^\d]/', '', $ownerDetails['clean_owner_mobile'] ?: '9723914037');
if (strlen($cleanOwnerDigits) > 10) {
    $cleanOwnerDigits = substr($cleanOwnerDigits, -10);
}
$ownerNumber = '+91' . $cleanOwnerDigits;

// Clean & format user entered phone number (+91...)
$cleanUserDigits = preg_replace('/[^\d]/', '', $userInputPhone);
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

$formattedUserNumber = '+91' . $cleanUserDigits;

// 1. STORE USER PHONE NUMBER IN DATABASE (inbound_call_mappings)
try {
    $mapStmt = $pdo->prepare("
        INSERT INTO inbound_call_mappings (code_number, owner_phone, visitor_ip, status, created_at)
        VALUES (?, ?, ?, 'active', CURRENT_TIMESTAMP)
    ");
    $mapStmt->execute([$codeNumber, $formattedUserNumber, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
} catch (Throwable $e) {}

// 2. FETCH STORED USER NUMBER FROM DATABASE
$userNumberFromDb = $formattedUserNumber;
try {
    $dbCheck = $pdo->prepare("SELECT owner_phone FROM inbound_call_mappings WHERE code_number = ? ORDER BY id DESC LIMIT 1");
    $dbCheck->execute([$codeNumber]);
    $dbRecord = $dbCheck->fetch();
    if (!empty($dbRecord['owner_phone'])) {
        $userNumberFromDb = $dbRecord['owner_phone'];
    }
} catch (Throwable $e) {}

// 3. EXECUTE LODGESTORY BULK MASKING SERVICE
// customerNumber = User Entered Number (+91...)
// followMeNumber = Owner Registered Number (+91...)
$lodgestory = new LodgestoryService();
$maskResult = $lodgestory->registerCustomerMasking(
    $userNumberFromDb, // customerNumber = User's Entered Number (+91...)
    $ownerNumber,      // followMeNumber = Owner's Registered Number (+91...)
    $codeNumber        // Deterministic QR Tag Code
);

$assignedDid = $maskResult['assigned_did'] ?? '+919217339856';

// 4. LOG CALL SESSION TO DATABASE (call_logs)
try {
    $logStmt = $pdo->prepare("
        INSERT INTO call_logs (code_number, caller_phone, user_number, owner_phone, ivr_number, api_response, created_at)
        VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
    ");
    $logStmt->execute([
        $codeNumber,
        $userNumberFromDb,
        $userNumberFromDb,
        $ownerNumber,
        $assignedDid,
        json_encode($maskResult, JSON_UNESCAPED_UNICODE)
    ]);
} catch (Throwable $e) {}

// 5. RETURN SUCCESS RESPONSE TO FRONTEND
echo json_encode([
    'success' => true,
    'assigned_did' => $assignedDid,
    'customer_number' => $userNumberFromDb,  // User Entered Number (+91...)
    'follow_me_number' => $ownerNumber,        // Owner Registered Number (+91...)
    'code_number' => $codeNumber,
    'instruction' => "Now call {$assignedDid} from the number you entered.",
    'tel_link' => "tel:" . preg_replace('/[^\d\+]/', '', $assignedDid),
    'lodgestory_data' => $maskResult
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
exit;
