<?php
// scratch/test_lodgestory_joint_payload.php - Test joint payload submission (customer_number + follow_me_number)

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Services/LodgeStoryAPI.php';

$_POST['code'] = 'QRC-853B-32D7';
$_POST['customer_number'] = '+919723914037';
$_POST['follow_me_number'] = '+919825514032';

ob_start();
require __DIR__ . '/../api/lodgestory_mask.php';
$output = ob_get_clean();

echo "=== JOINT PAYLOAD SUBMISSION RESULT ===\n";
echo $output . "\n";
