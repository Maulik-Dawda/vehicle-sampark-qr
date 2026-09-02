<?php
// scratch/push_manual_entry.php - Manually push specific entries to Lodgestory Masking API

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Models/QRCodeModel.php';
require_once __DIR__ . '/../app/Models/SubmissionModel.php';
require_once __DIR__ . '/../app/Services/LodgestoryService.php';

$customerNumber = '919723914037';
$followMeNumber = '919825514032';
$codeKey = '4821';
$expiresAt = gmdate('Y-m-d\TH:i:s.000\Z', time() + 600);

echo "==================================================\n";
echo "MANUALLY PUSHING LODGESTORY API MASKING ENTRY\n";
echo "==================================================\n";
echo "Customer Number (User):  $customerNumber\n";
echo "Follow-Me Number (Owner): $followMeNumber\n";
echo "Code:                     $codeKey\n";
echo "Label:                    QR:agent-$codeKey\n";
echo "Expires At (10 mins):     $expiresAt\n\n";

$lodgestory = new LodgestoryService();

// 1. PUSH WITH customerNumber = 919723914037
$res1 = $lodgestory->registerCustomerMasking($customerNumber, $followMeNumber, 'QRC-853B-32D7', $codeKey);

echo "--- EXACT PAYLOAD SENT TO API ---\n";
echo json_encode($res1['payload_sent'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

echo "--- API RESPONSE RECEIVED ---\n";
echo json_encode($res1['api_response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

// Store in database call_logs and inbound_call_mappings
try {
    $mapStmt = $pdo->prepare("
        INSERT INTO inbound_call_mappings (code_number, owner_phone, visitor_ip, status, created_at)
        VALUES ('QRC-853B-32D7', ?, '127.0.0.1', 'active', CURRENT_TIMESTAMP)
    ");
    $mapStmt->execute([$customerNumber]);

    $logStmt = $pdo->prepare("
        INSERT INTO call_logs (code_number, caller_phone, user_number, owner_phone, ivr_number, api_response, created_at)
        VALUES ('QRC-853B-32D7', ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
    ");
    $logStmt->execute([
        $customerNumber,
        $customerNumber,
        $followMeNumber,
        '+919217339856',
        json_encode($res1, JSON_UNESCAPED_UNICODE)
    ]);
    echo "✅ Successfully stored entries in database tables 'inbound_call_mappings' & 'call_logs'!\n";
} catch (Throwable $e) {
    echo "DB Note: " . $e->getMessage() . "\n";
}
