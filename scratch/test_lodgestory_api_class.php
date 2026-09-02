<?php
// scratch/test_lodgestory_api_class.php - Live integration test of LodgeStoryAPI with DB followMeNumber fetch

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Models/QRCodeModel.php';
require_once __DIR__ . '/../app/Models/SubmissionModel.php';
require_once __DIR__ . '/../app/Services/LodgeStoryAPI.php';

// Simulate input with customer_number only
$_POST['code'] = 'QRC-853B-32D7';
$_POST['customer_number'] = '9723914037';

ob_start();
require __DIR__ . '/../api/lodgestory_mask.php';
$output = ob_get_clean();

echo "=== LODGESTORY MASK API OUTPUT ===\n";
echo $output . "\n";
