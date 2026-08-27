<?php
// api/lodgestory_mask.php - Lodgestory Phone Masking Registration Endpoint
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

// Execute Lodgestory Masking Service
$lodgestory = new LodgestoryService();
$maskResult = $lodgestory->registerCustomerMasking($customerInput, $followMeNumber, $codeNumber);

$assignedDid = $maskResult['assigned_did'] ?? '+919217339856';
$formattedCustomer = $maskResult['customer_number'] ?? '+91' . preg_replace('/[^\d]/', '', $customerInput);

// Log mapping into Database call_logs & inbound_call_mappings
try {
    $logStmt = $pdo->prepare("
        INSERT INTO call_logs (code_number, caller_phone, user_number, owner_phone, ivr_number, api_response, created_at)
        VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
    ");
    $logStmt->execute([
        $codeNumber,
        $formattedCustomer,
        $formattedCustomer,
        $followMeNumber,
        $assignedDid,
        json_encode($maskResult, JSON_UNESCAPED_UNICODE)
    ]);
} catch (Throwable $e) {}

echo json_encode([
    'success' => true,
    'assigned_did' => $assignedDid,
    'customer_number' => $formattedCustomer,
    'follow_me_number' => $followMeNumber,
    'code_number' => $codeNumber,
    'instruction' => "Now call {$assignedDid} from the number you entered ({$formattedCustomer}).",
    'tel_link' => "tel:" . preg_replace('/[^\d\+]/', '', $assignedDid),
    'lodgestory_data' => $maskResult
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
exit;
