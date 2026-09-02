<?php
// scratch/test_lodgestory_4821_10m.php - Test code: 4821, label: QR:agent-4821, expiresAt: 10m

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Services/LodgestoryService.php';

$lodgestory = new LodgestoryService();
$res = $lodgestory->registerCustomerMasking('9876543210', '9723914037', 'QRC-853B-32D7', '4821');

echo "=== TEST PAYLOAD BUILT FOR LODGESTORY ===\n";
echo "Customer Number: " . $res['customer_number'] . "\n";
echo "Follow-Me Number: " . $res['follow_me_number'] . "\n";
echo "Code: " . $res['code'] . "\n";
echo "Label: " . $res['label'] . "\n";
echo "Expires At (10 mins): " . $res['expires_at'] . "\n";
print_r($res['payload_sent']);
