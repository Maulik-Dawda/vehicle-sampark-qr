<?php
// scratch/test_portal_api_submit.php - Verify live endpoint submission mapping

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Models/QRCodeModel.php';
require_once __DIR__ . '/../app/Models/SubmissionModel.php';
require_once __DIR__ . '/../app/Services/LodgestoryService.php';

// Simulate POST submission to api/lodgestory_mask.php
$_POST['code'] = 'QRC-853B-32D7';
$_POST['customer_number'] = '9723914037'; // Entered User Number

ob_start();
require __DIR__ . '/../api/lodgestory_mask.php';
$output = ob_get_clean();

echo "=== API ENDPOINT SUBMISSION RESULT ===\n";
echo $output . "\n";
