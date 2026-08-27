<?php
// scratch/test_lodgestory_mask_endpoint.php - Test Lodgestory endpoint execution

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Services/LodgestoryService.php';

$lodgestory = new LodgestoryService();
$res = $lodgestory->registerCustomerMasking('9876543210', '9723914037', 'QRC-853B-32D7');

echo "=== LODGESTORY MASKING SERVICE RESULT ===\n";
print_r($res);
