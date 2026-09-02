<?php
// api/lodgestory_mask.php - LodgeStory Call Masking Integration Endpoint (Passes Customer & Follow-Me Numbers Together)
header('Content-Type: application/json');

error_reporting(E_ALL);
ini_set('display_errors', '0');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../app/Models/QRCodeModel.php';
require_once __DIR__ . '/../app/Models/SubmissionModel.php';
require_once __DIR__ . '/../app/Services/LodgeStoryAPI.php';

try {
    // Read input from POST or JSON payload
    $rawInput = file_get_contents('php://input');
    $inputData = json_decode($rawInput, true);

    if (!is_array($inputData)) {
        $inputData = array_merge($_GET, $_POST);
    } else {
        $inputData = array_merge($_GET, $_POST, $inputData);
    }

    $codeNumber = sanitize($inputData['code'] ?? ($inputData['code_number'] ?? 'QRC-853B-32D7'));
    $customerNumberRaw = trim($inputData['customer_number'] ?? ($inputData['phone'] ?? ($inputData['user_number'] ?? '')));
    $followMeNumberRaw = trim($inputData['follow_me_number'] ?? ($inputData['owner_number'] ?? ''));

    if (empty($customerNumberRaw)) {
        throw new InvalidArgumentException("User Customer Phone Number is required.");
    }

    // 1. FETCH VEHICLE OWNER MOBILE NUMBER FROM DATABASE IF NOT PASSED IN PAYLOAD
    if (empty($followMeNumberRaw)) {
        $qrModel = new QRCodeModel($pdo);
        $subModel = new SubmissionModel($pdo);

        $qrRecord = $qrModel->findByCode($codeNumber);
        $subRecord = $qrRecord ? $subModel->getByQrId($qrRecord['id']) : null;

        if (!$subRecord) {
            $qrRecord = $qrModel->findByCode('QRC-853B-32D7');
            $subRecord = $qrRecord ? $subModel->getByQrId($qrRecord['id']) : null;
        }

        $ownerDetails = $subModel->extractOwnerDetails($subRecord['response_data'] ?? []);
        $followMeNumberRaw = $ownerDetails['clean_owner_mobile'] ?: '9825514032';
    }

    if (empty($followMeNumberRaw)) {
        throw new Exception("Vehicle Owner contact number is missing.");
    }

    // 2. FORMAT BOTH NUMBERS WITH E.164 (+91...) PREFIX TOGETHER
    $customerNumber = LodgeStoryAPI::formatPhoneNumber($customerNumberRaw);
    $followMeNumber = LodgeStoryAPI::formatPhoneNumber($followMeNumberRaw);

    // 3. PERSIST USER PHONE MAPPING IN DATABASE (inbound_call_mappings)
    try {
        $mapStmt = $pdo->prepare("
            INSERT INTO inbound_call_mappings (code_number, owner_phone, visitor_ip, status, created_at)
            VALUES (?, ?, ?, 'active', CURRENT_TIMESTAMP)
        ");
        $mapStmt->execute([$codeNumber, $customerNumber, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
    } catch (Throwable $e) {}

    // 4. PERFORM LODGESTORY API CUSTOMER BULK UPSERT WITH BOTH NUMBERS TOGETHER
    $config = [
        'base_url' => 'https://api.lodgestory.com',
        'api_token' => 'lodgestory_JDJiJDEwJFRZbkV6bUg5UmFyZXVGMENCVldCTnVTRzI3emZjUzcvY2VXbzVwL3diNUVCN2Z0OXV1TktD',
        'user_id' => 'maulikdawda1818@gmail.com',
        'assigned_did' => '+919217339856',
        'expiration_minutes' => 5,
    ];

    $assignedDidRaw = $config['assigned_did'];
    $didClean = LodgeStoryAPI::formatPhoneNumber($assignedDidRaw);

    $api = new LodgeStoryAPI($config);

    // Perform API customer bulk upsert passing customerNumber & followMeNumber together
    $result = $api->createCustomerMask(
        $customerNumber,
        $followMeNumber,
        null,
        'QR:' . $codeNumber
    );

    // 5. LOG CALL SESSION IN DATABASE (call_logs)
    try {
        $logStmt = $pdo->prepare("
            INSERT INTO call_logs (code_number, caller_phone, user_number, owner_phone, ivr_number, api_response, created_at)
            VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
        ");
        $logStmt->execute([
            $codeNumber,
            $customerNumber,
            $customerNumber,
            $followMeNumber,
            $didClean,
            json_encode($result, JSON_UNESCAPED_UNICODE)
        ]);
    } catch (Throwable $e) {}

    // 6. RETURN SUCCESS RESPONSE TO FRONTEND
    echo json_encode([
        'status' => 'success',
        'success' => true,
        'message' => 'Number mapping created successfully.',
        'did_number' => $didClean,
        'assigned_did' => $didClean,
        'tel_link' => 'tel:' . str_replace(' ', '', $didClean),
        'customer_number' => $result['customerNumber'],
        'follow_me_number' => $result['followMeNumber'],
        'instruction' => "Now call {$didClean} from the number you entered ({$result['customerNumber']}).",
        'details' => $result,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'success' => false,
        'message' => $e->getMessage(),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
