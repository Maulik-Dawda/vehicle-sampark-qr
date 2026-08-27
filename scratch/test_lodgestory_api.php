<?php
// scratch/test_lodgestory_api.php - Test Lodgestory Masking API Auth & Discovery

$baseUrl = 'https://api.lodgestory.com';
$apiToken = 'lodgestory_JDJiJDEwJFRZbkV6bUg5UmFyZXVGMENCVldCTnVTRzI3emZjUzcvY2VXbzVwL3diNUVCN2Z0OXV1TktD';
$userId = 'ops@partner.com';

echo "=== 1. TESTING AUTH (POST /api/wp-crm/token) ===\n";
$authUrl = $baseUrl . '/api/wp-crm/token';
$postData = json_encode([
    'api_token' => $apiToken,
    'user_id' => $userId
]);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $authUrl);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$authRespRaw = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP CODE: $httpCode\n";
echo "RESPONSE: $authRespRaw\n\n";

$authData = json_decode($authRespRaw, true);
$token = $authData['token'] ?? null;
$orgId = $authData['org'] ?? ($authData['orgId'] ?? null);

if (!$token || !$orgId) {
    echo "ERROR: Failed to authenticate with Lodgestory API.\n";
    exit;
}

echo "AUTHENTICATED SUCCESSFULLY!\n";
echo "JWT Token: " . substr($token, 0, 20) . "...\n";
echo "Org ID: $orgId\n\n";

echo "=== 2. TESTING DISCOVERY (GET /api/wp-crm/voice/{orgId}/mask-configs) ===\n";
$maskConfigsUrl = $baseUrl . "/api/wp-crm/voice/{$orgId}/mask-configs";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $maskConfigsUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $token
]);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$maskRespRaw = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP CODE: $httpCode\n";
echo "RESPONSE: $maskRespRaw\n\n";
