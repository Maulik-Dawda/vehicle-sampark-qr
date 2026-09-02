<?php
// scratch/test_lodgestory_service_live.php - Test live token acquisition and bulk masking

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Services/LodgestoryService.php';

// Remove old cache file to force fresh auth
$cacheFile = __DIR__ . '/scratch/lodgestory_cache.json';
if (file_exists($cacheFile)) {
    @unlink($cacheFile);
}

$lodgestory = new LodgestoryService();
$auth = $lodgestory->getAuth();

echo "=== FRESH LODGESTORY AUTH ===\n";
echo "Token: " . substr($auth['token'] ?? '', 0, 30) . "...\n";
echo "Org ID: " . ($auth['org_id'] ?? 'N/A') . "\n\n";

$res = $lodgestory->registerCustomerMasking('+919723914037', '+919825514032', 'QRC-853B-32D7', '4821');

echo "HTTP STATUS: " . ($res['http_code'] ?? 'N/A') . "\n";
echo "ASSIGNED DID: " . ($res['assigned_did'] ?? 'N/A') . "\n";
echo "API RESPONSE:\n";
print_r($res['api_response']);
