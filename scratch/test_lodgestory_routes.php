<?php
// scratch/test_lodgestory_routes.php - Test Lodgestory Auth Endpoint Variations

$baseUrl = 'https://api.lodgestory.com';
$apiToken = 'lodgestory_JDJiJDEwJFRZbkV6bUg5UmFyZXVGMENCVldCTnVTRzI3emZjUzcvY2VXbzVwL3diNUVCN2Z0OXV1TktD';
$userId = 'ops@partner.com';

$routes = [
    '/api/wp-crm/token',
    '/wp-crm/token',
    '/api/v1/wp-crm/token',
    '/api/token',
    '/token',
    '/api/v1/token'
];

foreach ($routes as $route) {
    echo "\n--- TESTING ROUTE: $route ---\n";
    $url = $baseUrl . $route;
    
    // Test POST JSON body
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'api_token' => $apiToken,
        'user_id' => $userId
    ]));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    echo "POST JSON Body [$code]: $resp\n";

    // Test POST Header x-api-token
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'user_id' => $userId
    ]));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'x-api-token: ' . $apiToken
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    echo "POST Header x-api-token [$code]: $resp\n";
}
