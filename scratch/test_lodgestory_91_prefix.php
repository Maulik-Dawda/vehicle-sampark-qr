<?php
// scratch/test_lodgestory_91_prefix.php - Verify 91 prefix formatting for customerNumber and followMeNumber

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Services/LodgestoryService.php';

$lodgestory = new LodgestoryService();
$res = $lodgestory->registerCustomerMasking('9876543210', '9723914037', 'QRC-853B-32D7');

echo "=== TEST 91 PREFIX FORMATTING ===\n";
echo "Customer Number: " . $res['customer_number'] . "\n";
echo "Follow-Me Number: " . $res['follow_me_number'] . "\n";
echo "Code Key: " . $res['code'] . "\n";
print_r($res);
