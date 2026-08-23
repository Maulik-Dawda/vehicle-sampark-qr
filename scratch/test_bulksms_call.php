<?php
// scratch/test_bulksms_call.php - Test BulkSMSPlans IVR number formats

$formats = [
    ['ivr' => '917971123254', 'dial' => '919723914037'],
    ['ivr' => '7971123254', 'dial' => '919723914037'],
    ['ivr' => '917971123254', 'dial' => '9723914037'],
    ['ivr' => '07971123254', 'dial' => '09723914037'],
    ['ivr' => '+917971123254', 'dial' => '+919723914037'],
];

foreach ($formats as $idx => $fmt) {
    echo "\n=== FORMAT TEST #$idx (IVR: {$fmt['ivr']}, DIAL: {$fmt['dial']}) ===\n";
    $apiUrl = 'https://bulksmsplans.com/api/ivr/makeACall';
    $params = [
        'api_id'          => 'APIvRpMDIEc151987',
        'api_password'    => 'fetRZg6V',
        'ivr_number'      => $fmt['ivr'],
        'dial'            => $fmt['dial'],
        'receiver_number' => $fmt['dial'],
        'agent_number'    => $fmt['dial'],
        'scheduled'       => '0',
        'timezone_id'     => '0',
        'ai_connect'      => '0'
    ];

    $targetUrl = $apiUrl . '?' . http_build_query($params);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $targetUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response = curl_exec($ch);
    curl_close($ch);

    echo "RESPONSE: " . $response . "\n";
}
