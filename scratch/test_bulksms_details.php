<?php
// scratch/test_bulksms_details.php - Check BulkSMSPlans IVR API endpoints & Post method

$apiId = 'APIvRpMDIEc151987';
$apiPass = 'fetRZg6V';

$endpoints = [
    'https://bulksmsplans.com/api/ivr/makeACall',
    'https://bulksmsplans.com/api/ivr/clickToCall',
    'https://bulksmsplans.com/api/ivr/getIvrNumber',
    'https://bulksmsplans.com/api/ivr/getVirtualNumber',
    'https://bulksmsplans.com/api/ivr/balance',
];

foreach ($endpoints as $ep) {
    echo "\n=== TESTING ENDPOINT: $ep ===\n";
    $postData = [
        'api_id'          => $apiId,
        'api_password'    => $apiPass,
        'ivr_number'      => '7971123254',
        'virtual_number'  => '7971123254',
        'did_number'      => '7971123254',
        'dial'            => '9723914037',
        'receiver_number' => '9723914037',
        'agent_number'    => '9723914037',
        'customer_number' => '9723914037',
        'scheduled'       => '0',
        'timezone_id'     => '0',
        'ai_connect'      => '0'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $ep);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $resp = curl_exec($ch);
    curl_close($ch);

    echo "POST RESPONSE: " . $resp . "\n";
}
