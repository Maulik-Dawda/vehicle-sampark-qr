<?php
// scratch/test_lodgestory_keys.php - Test parameter variations for /api/wp-crm/token

$baseUrl = 'https://api.lodgestory.com/api/wp-crm/token';
$rawToken = 'lodgestory_JDJiJDEwJFRZbkV6bUg5UmFyZXVGMENCVldCTnVTRzI3emZjUzcvY2VXbzVwL3diNUVCN2Z0OXV1TktD';
$userId = 'ops@partner.com';

$payloads = [
    'api_token' => ['api_token' => $rawToken, 'user_id' => $userId],
    'apiToken' => ['apiToken' => $rawToken, 'userId' => $userId],
    'token' => ['token' => $rawToken, 'user_id' => $userId],
    'api_token_no_user' => ['api_token' => $rawToken],
    'api_token_email' => ['api_token' => $rawToken, 'user_id' => 'ops@partner.com', 'email' => 'ops@partner.com'],
    'bearer_api_token' => ['api_token' => str_replace('lodgestory_', '', $rawToken), 'user_id' => $userId]
];

foreach ($payloads as $name => $body) {
    echo "=== TESTING PAYLOAD $name ===\n";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $baseUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    echo "[$code] $resp\n\n";
}
