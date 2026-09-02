<?php
// scratch/test_5min_expiration.php - Verify 5-minute expiration calculation in LodgeStory API payload

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Services/LodgeStoryAPI.php';

$_POST['code'] = 'QRC-853B-32D7';
$_POST['customer_number'] = '+919723914037';
$_POST['follow_me_number'] = '+919825514032';

ob_start();
require __DIR__ . '/../api/lodgestory_mask.php';
$output = ob_get_clean();

echo "=== 5 MINUTE EXPIRATION TEST RESULT ===\n";
$json = json_decode($output, true);
echo "Current UTC Time: " . gmdate('Y-m-d\TH:i:s.000\Z') . "\n";
echo "ExpiresAt in Payload: " . ($json['details']['expiresAt'] ?? 'N/A') . "\n";
echo "Full API Response:\n";
print_r($json);
