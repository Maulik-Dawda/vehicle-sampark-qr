<?php
// scratch/test_live_token.php - Test authentication against live Lodgestory API token endpoint

$apiToken = 'lodgestory_JDJiJDEwJFRZbkV6bUg5UmFyZXVGMENCVldCTnVTRzI3emZjUzcvY2VXbzVwL3diNUVCN2Z0OXV1TktD';
$userId = 'maulikdawda1818@gmail.com';

echo "=== TESTING LODGESTORY TOKEN AUTHENTICATION ===\n";
echo "Base URL: https://api.lodgestory.com/api/wp-crm/token\n";
echo "API Token: $apiToken\n";
echo "User ID: $userId\n\n";

$authUrl = 'https://api.lodgestory.com/api/wp-crm/token';
$payload = [
    'api_token' => $apiToken,
    'user_id' => $userId
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $authUrl);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$respRaw = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP STATUS: $httpCode\n";
echo "RESPONSE BODY:\n";
echo $respRaw . "\n";
