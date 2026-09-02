<?php
// scratch/test_lodgestory_final.php - Final live test of Lodgestory Call Masking integration

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Services/LodgestoryService.php';

$lodgestory = new LodgestoryService();
$auth = $lodgestory->getAuth();

echo "=== LODGESTORY LIVE API AUTHENTICATION ===\n";
echo "Admin Email: maulikdawda1818@gmail.com\n";
echo "Token: " . substr($auth['token'] ?? '', 0, 35) . "...\n";
echo "Org ID: " . ($auth['org_id'] ?? 'N/A') . "\n\n";

$res = $lodgestory->registerCustomerMasking('+919723914037', '+919825514032', 'QRC-853B-32D7', '4821');

echo "HTTP STATUS: " . ($res['http_code'] ?? 'N/A') . "\n";
echo "ASSIGNED DID: " . ($res['assigned_did'] ?? 'N/A') . "\n";
echo "CUSTOMER NUMBER: " . ($res['customer_number'] ?? 'N/A') . "\n";
echo "FOLLOW-ME NUMBER: " . ($res['follow_me_number'] ?? 'N/A') . "\n";
echo "API RESPONSE:\n";
print_r($res['api_response']);
