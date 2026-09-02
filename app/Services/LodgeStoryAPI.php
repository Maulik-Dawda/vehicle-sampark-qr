<?php
// app/Services/LodgeStoryAPI.php - Official LodgeStory Voice QR API Client

class LodgeStoryAPI
{
    private string $baseUrl;
    private string $apiToken;
    private string $userId;
    private ?string $maskConfigId;
    private int $expirationMinutes;
    private string $tokenCacheFile;

    public function __construct(?array $config = null)
    {
        if ($config === null) {
            $config = [
                'base_url' => 'https://api.lodgestory.com',
                'api_token' => 'lodgestory_JDJiJDEwJFRZbkV6bUg5UmFyZXVGMENCVldCTnVTRzI3emZjUzcvY2VXbzVwL3diNUVCN2Z0OXV1TktD',
                'user_id' => 'maulikdawda1818@gmail.com',
                'assigned_did' => '+919217339856',
                'mask_config_id' => null,
                'expiration_minutes' => 5,
                'token_cache_file' => __DIR__ . '/../../scratch/lodgestory_token_cache.json',
            ];
        }

        $this->baseUrl = rtrim($config['base_url'] ?? 'https://api.lodgestory.com', '/');
        $this->apiToken = $config['api_token'] ?? '';
        $this->userId = $config['user_id'] ?? '';
        $this->maskConfigId = $config['mask_config_id'] ?? null;
        $this->expirationMinutes = (int)($config['expiration_minutes'] ?? ($config['expiration_hours'] ? ($config['expiration_hours'] * 60) : 5));
        $this->tokenCacheFile = $config['token_cache_file'] ?? __DIR__ . '/../../scratch/lodgestory_token_cache.json';
    }

    /**
     * Normalize phone numbers to standard E.164 format (+91...)
     */
    public static function formatPhoneNumber(string $number, string $defaultCountryCode = '91'): string
    {
        // Strip non-numeric characters except leading '+'
        $clean = preg_replace('/[^\d+]/', '', trim($number));

        if (empty($clean)) {
            return '';
        }

        if (!str_starts_with($clean, '+')) {
            // Remove leading zero if present
            $clean = ltrim($clean, '0');
            // If doesn't start with country code, prepend default country code
            if (!str_starts_with($clean, $defaultCountryCode)) {
                $clean = $defaultCountryCode . $clean;
            }
            $clean = '+' . $clean;
        }

        return $clean;
    }

    /**
     * Generate deterministic code from customer phone number (digits only)
     */
    public static function generateDeterministicCode(string $e164Number): string
    {
        return preg_replace('/\D/', '', $e164Number);
    }

    /**
     * Authenticate and get stored JWT token & Org ID (with caching)
     */
    public function getAuthToken(bool $forceRefresh = false): array
    {
        // Check cache file if not forcing refresh
        if (!$forceRefresh && file_exists($this->tokenCacheFile)) {
            $cached = json_decode(file_get_contents($this->tokenCacheFile), true);
            if (is_array($cached) && !empty($cached['token']) && !empty($cached['org'])) {
                $cachedUser = $cached['user_id'] ?? '';
                $cachedToken = $cached['api_token'] ?? '';
                $expiresAt = $cached['expires_at'] ?? 0;
                // Cache valid for 9 days if user_id & api_token match
                if (time() < $expiresAt && $cachedUser === $this->userId && $cachedToken === $this->apiToken) {
                    return [
                        'token' => $cached['token'],
                        'org' => $cached['org'],
                        'from_cache' => true,
                    ];
                }
            }
        }

        // Make authentication API call
        $url = $this->baseUrl . '/api/wp-crm/token';
        $payload = [
            'api_token' => $this->apiToken,
            'user_id' => $this->userId,
        ];

        $response = $this->makeHttpRequest('POST', $url, $payload);

        if (($response['http_code'] ?? 0) !== 200 && ($response['http_code'] ?? 0) !== 201) {
            $errorMsg = $response['data']['message'] ?? ($response['raw_body'] ?? 'Authentication failed');
            if (is_array($errorMsg)) {
                $errorMsg = implode(', ', $errorMsg);
            }
            
            if (str_contains(strtolower($errorMsg), 'access token invalid')) {
                $errorMsg .= ". Please ensure that 'user_id' matches the registered email address associated with your API Token.";
            }

            throw new Exception("LodgeStory Auth Error ({$response['http_code']}): {$errorMsg}");
        }

        $data = $response['data'];
        $token = $data['token'] ?? null;
        $org = $data['org'] ?? null;

        if (!$token || !$org) {
            throw new Exception("Invalid auth response: Missing token or orgId");
        }

        // Cache for 9 days
        $cacheData = [
            'token' => $token,
            'org' => $org,
            'expires_at' => time() + (9 * 86400),
            'user_id' => $this->userId,
            'api_token' => $this->apiToken,
        ];

        $dir = dirname($this->tokenCacheFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        @file_put_contents($this->tokenCacheFile, json_encode($cacheData, JSON_PRETTY_PRINT));

        return [
            'token' => $token,
            'org' => $org,
            'from_cache' => false,
        ];
    }

    /**
     * Discover available mask configurations for the organization
     */
    public function getMaskConfigs(string $token, string $orgId): array
    {
        $url = $this->baseUrl . "/api/wp-crm/voice/{$orgId}/mask-configs";
        $headers = [
            "Authorization: Bearer {$token}",
            "Accept: application/json",
        ];

        $response = $this->makeHttpRequest('GET', $url, null, $headers);

        if ($response['http_code'] === 401) {
            // Token expired, refresh and retry once
            $auth = $this->getAuthToken(true);
            $token = $auth['token'];
            $headers[0] = "Authorization: Bearer {$token}";
            $response = $this->makeHttpRequest('GET', $url, null, $headers);
        }

        if ($response['http_code'] !== 200) {
            $errorMsg = $response['data']['message'] ?? ($response['raw_body'] ?? 'Failed to fetch mask configs');
            if (is_array($errorMsg)) {
                $errorMsg = implode(', ', $errorMsg);
            }
            throw new Exception("Mask Config Discovery Error ({$response['http_code']}): {$errorMsg}");
        }

        return is_array($response['data']) ? $response['data'] : [];
    }

    /**
     * Get active mask config ID (or auto-discover if not provided)
     */
    public function resolveMaskConfigId(string $token, string $orgId): string
    {
        if (!empty($this->maskConfigId)) {
            return $this->maskConfigId;
        }

        $configs = $this->getMaskConfigs($token, $orgId);
        if (empty($configs)) {
            throw new Exception("No mask configurations found for organization {$orgId}");
        }

        // Find active config, or default to first entry
        foreach ($configs as $cfg) {
            if (!empty($cfg['isActive']) && !empty($cfg['id'])) {
                return (string)$cfg['id'];
            }
        }

        if (!empty($configs[0]['id'])) {
            return (string)$configs[0]['id'];
        }

        throw new Exception("No valid mask configuration ID discovered.");
    }

    /**
     * Create Customer Mask mapping entry (Bulk Upsert)
     */
    public function createCustomerMask(
        string $rawCustomerNumber,
        string $rawFollowMeNumber,
        ?string $customConfigId = null,
        ?string $label = null
    ): array {
        // 1. Format Phone Numbers (+91...)
        $customerNumber = self::formatPhoneNumber($rawCustomerNumber);
        $followMeNumber = self::formatPhoneNumber($rawFollowMeNumber);

        if (empty($customerNumber) || strlen($customerNumber) < 10) {
            throw new InvalidArgumentException("Invalid Customer Phone Number");
        }

        if (empty($followMeNumber) || strlen($followMeNumber) < 10) {
            throw new InvalidArgumentException("Invalid Follow-Me Target Phone Number");
        }

        // 2. Obtain Auth Token & Org
        $auth = $this->getAuthToken();
        $token = $auth['token'];
        $orgId = $auth['org'];

        // 3. Resolve Config ID
        $configId = !empty($customConfigId) ? $customConfigId : $this->resolveMaskConfigId($token, $orgId);

        // 4. Build Upsert Payload
        $code = self::generateDeterministicCode($customerNumber);
        $itemLabel = !empty($label) ? $label : ('QR:' . $code);
        $expiresAt = gmdate('Y-m-d\TH:i:s.000\Z', time() + ($this->expirationMinutes * 60));

        $payload = [
            'customers' => [
                [
                    'customerNumber' => $customerNumber,
                    'followMeNumber' => $followMeNumber,
                    'code' => $code,
                    'label' => $itemLabel,
                    'expiresAt' => $expiresAt,
                ]
            ]
        ];

        // 5. Execute API Call
        $url = $this->baseUrl . "/api/wp-crm/voice/{$orgId}/mask-configs/{$configId}/customers/bulk";
        $headers = [
            "Authorization: Bearer {$token}",
            "Content-Type: application/json",
            "Accept: application/json",
        ];

        $response = $this->makeHttpRequest('POST', $url, $payload, $headers);

        // Retry if 401 Unauthorized
        if ($response['http_code'] === 401) {
            $auth = $this->getAuthToken(true);
            $token = $auth['token'];
            $orgId = $auth['org'];
            $headers[0] = "Authorization: Bearer {$token}";
            $url = $this->baseUrl . "/api/wp-crm/voice/{$orgId}/mask-configs/{$configId}/customers/bulk";
            $response = $this->makeHttpRequest('POST', $url, $payload, $headers);
        }

        if ($response['http_code'] !== 200 && $response['http_code'] !== 201) {
            $errorMsg = $response['data']['message'] ?? ($response['raw_body'] ?? 'Bulk customer creation failed');
            if (is_array($errorMsg)) {
                $errorMsg = implode(', ', $errorMsg);
            }
            throw new Exception("LodgeStory API Error ({$response['http_code']}): {$errorMsg}");
        }

        return [
            'success' => true,
            'customerNumber' => $customerNumber,
            'followMeNumber' => $followMeNumber,
            'code' => $code,
            'label' => $itemLabel,
            'expiresAt' => $expiresAt,
            'configId' => $configId,
            'orgId' => $orgId,
            'api_response' => $response['data'],
        ];
    }

    /**
     * Helper method to execute cURL HTTP requests
     */
    private function makeHttpRequest(string $method, string $url, ?array $payload = null, array $headers = []): array
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $defaultHeaders = ['Content-Type: application/json'];
        $finalHeaders = array_merge($defaultHeaders, $headers);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $finalHeaders);

        if ($payload !== null && in_array(strtoupper($method), ['POST', 'PUT', 'PATCH'])) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }

        $rawBody = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($rawBody === false) {
            throw new Exception("cURL Network Error: " . $curlError);
        }

        $decodedData = json_decode($rawBody, true);

        return [
            'http_code' => $httpCode,
            'raw_body' => $rawBody,
            'data' => $decodedData,
        ];
    }
}
