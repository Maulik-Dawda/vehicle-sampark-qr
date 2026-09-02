<?php
// scratch/push_lodgestory_api.php - Live push test to Lodgestory Masking API

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Models/QRCodeModel.php';
require_once __DIR__ . '/../app/Models/SubmissionModel.php';
require_once __DIR__ . '/../app/Services/LodgestoryService.php';

$lodgestory = new LodgestoryService();

// Fetch live registered owner number from database
$subModel = new SubmissionModel($pdo);
$qrModel = new QRCodeModel($pdo);
$qrRecord = $qrModel->findByCode('QRC-853B-32D7');
$subRecord = $qrRecord ? $subModel->getByQrId($qrRecord['id']) : null;
$ownerDetails = $subModel->extractOwnerDetails($subRecord['response_data'] ?? []);
$ownerNumber = $ownerDetails['clean_owner_mobile'] ?: '9723914037';

$userNumber = '9876543210';
$codeKey = '4821';

echo "=== PUSHING VALUES TO LODGESTORY API ===\n";
echo "Customer Number (User): +91$userNumber\n";
echo "Follow-Me Number (Owner): 91$ownerNumber\n";
echo "Code: $codeKey\n";
echo "Label: QR:agent-$codeKey\n\n";

$res = $lodgestory->registerCustomerMasking($userNumber, $ownerNumber, 'QRC-853B-32D7', $codeKey);

echo "HTTP CODE: " . ($res['http_code'] ?? 'N/A') . "\n";
echo "ASSIGNED DID: " . ($res['assigned_did'] ?? 'N/A') . "\n";
echo "RESPONSE FROM LODGESTORY API:\n";
print_r($res['api_response']);
echo "\nPAYLOAD SENT:\n";
print_r($res['payload_sent']);
