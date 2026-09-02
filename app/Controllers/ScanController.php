<?php
// app/Controllers/ScanController.php - Public QR Code Scanner & Call Relay Controller

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../Models/QRCodeModel.php';
require_once __DIR__ . '/../Models/SubmissionModel.php';
require_once __DIR__ . '/../Models/CallLogModel.php';
require_once __DIR__ . '/../Services/LodgeStoryAPI.php';

class ScanController {
    private $pdo;
    private $qrModel;
    private $subModel;
    private $callLogModel;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->qrModel = new QRCodeModel($pdo);
        $this->subModel = new SubmissionModel($pdo);
        $this->callLogModel = new CallLogModel($pdo);
    }

    public function show() {
        $codeNumber = sanitize($_GET['code'] ?? '');
        $isScanPage = true;
        $pageTitle = 'Vehicle Sampark - Contact Owner';
        $error = '';
        $success = false;

        $ownerDetails = [
            'owner_name' => '',
            'mobile_number' => '',
            'alternate_phone' => '',
            'emergency_mobile_number' => '',
            'whatsapp_number' => '',
            'clean_owner_mobile' => '9825514032',
            'clean_alternate_phone' => '9825514032',
            'car_name' => '',
            'car_number' => '',
            'car_model' => ''
        ];

        if (empty($codeNumber)) {
            $error = 'No QR Code specified. Please scan a valid Vehicle Sampark QR Code.';
            include __DIR__ . '/../Views/scan/portal.php';
            return;
        }

        $qrData = $this->qrModel->findByCode($codeNumber);

        if (!$qrData) {
            // Auto-create pending QR code in default batch so registration form opens seamlessly
            try {
                $chkBatch = $this->pdo->query("SELECT id FROM batches LIMIT 1")->fetch();
                $batchId = $chkBatch ? $chkBatch['id'] : 1;
                if (!$chkBatch) {
                    $this->pdo->exec("INSERT INTO batches (id, batch_name, form_title, form_description, form_schema, total_qrs) VALUES (1, 'Default Batch', 'Vehicle Owner Registration', 'Register vehicle', '[]', 100)");
                    $batchId = 1;
                }
                $insStmt = $this->pdo->prepare("INSERT INTO qr_codes (batch_id, code_number, status, created_at) VALUES (?, ?, 'pending', CURRENT_TIMESTAMP)");
                $insStmt->execute([$batchId, $codeNumber]);
                $qrData = $this->qrModel->findByCode($codeNumber);
            } catch (Throwable $ex) {}
        }

        if (!$qrData) {
            $error = "Vehicle QR Code '$codeNumber' was not found or has been removed.";
            include __DIR__ . '/../Views/scan/portal.php';
            return;
        }

        // 1. Handle Calling Vehicle Owner via BulkSMSPlans Inbound / IVR API
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_call_owner']) && $qrData['status'] === 'submitted') {
            $subRecord = $this->subModel->getByQrId($qrData['id']);
            $ownerDetails = $this->subModel->extractOwnerDetails($subRecord['response_data'] ?? []);
            $cleanOwnerMobile = $ownerDetails['clean_owner_mobile'];

            $userInputNumber = sanitize($_POST['user_number'] ?? '');
            $cleanUserNumber = preg_replace('/[^\d]/', '', $userInputNumber);
            if (strlen($cleanUserNumber) > 10) {
                $cleanUserNumber = substr($cleanUserNumber, -10);
            }
            if (empty($cleanUserNumber) || strlen($cleanUserNumber) < 10) {
                $cleanUserNumber = '9723914037';
            }

            // Log Call to Database
            $this->callLogModel->logCall($codeNumber, $cleanUserNumber, $cleanOwnerMobile, '7971123254', 'BulkSMSPlans Inbound IVR Call Request Triggered');

            // Trigger BulkSMSPlans IVR API with 7971123254
            $apiUrl = 'https://bulksmsplans.com/api/ivr/makeACall';
            $params = [
                'api_id'          => 'APIvRpMDIEc151987',
                'api_password'    => 'fetRZg6V',
                'ivr_number'      => '7971123254',
                'dial'            => $cleanOwnerMobile,
                'receiver_number' => $cleanUserNumber,
                'agent_number'    => $cleanOwnerMobile,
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
            curl_exec($ch);
            curl_close($ch);

            header("Location: scan.php?code=" . urlencode($codeNumber) . "&call_status=initiated");
            exit;
        }

        // 2. Handle First-Time Vehicle Owner Registration Submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $qrData['status'] === 'pending') {
            $fullName = sanitize($_POST['full_name'] ?? '');
            $mobileNumber = sanitize($_POST['mobile_number'] ?? '');
            $alternatePhone = sanitize($_POST['alternate_phone'] ?? '');
            $emergencyMobileNumber = sanitize($_POST['emergency_mobile_number'] ?? '');
            $whatsappNumber = sanitize($_POST['whatsapp_number'] ?? $mobileNumber);
            $carNumber = strtoupper(trim(sanitize($_POST['car_number'] ?? '')));
            $carName = sanitize($_POST['car_name'] ?? '');
            $carModel = sanitize($_POST['car_model'] ?? '');

            if (empty($fullName) || empty($mobileNumber) || empty($alternatePhone) || empty($emergencyMobileNumber) || empty($carNumber) || empty($carName) || empty($carModel)) {
                $error = 'Please fill out all required vehicle owner registration fields.';
            } elseif (!preg_match('/^[A-Za-z0-9\s\-]{4,15}$/', $carNumber)) {
                $error = 'Invalid Car Number format. Example of valid format: GJ-03-NL-0104 or MH-01-AB-1234.';
            } else {
                $responses = [
                    'Full Name' => $fullName,
                    'Mobile Number' => $mobileNumber,
                    'Alternate Phone Number' => $alternatePhone,
                    'WhatsApp Number' => $whatsappNumber,
                    'Emergency Mobile Number' => $emergencyMobileNumber,
                    'Car Number' => $carNumber,
                    'Car Name' => $carName,
                    'Car Model' => $carModel
                ];

                try {
                    $this->pdo->beginTransaction();
                    $submitterIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

                    $this->subModel->createSubmission($qrData['id'], $codeNumber, $responses, $submitterIp);
                    $this->qrModel->updateStatus($qrData['id'], 'submitted');

                    $this->pdo->commit();
                    $success = true;
                    $qrData['status'] = 'submitted';

                } catch (Exception $e) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                    $error = "Database Error: " . $e->getMessage();
                }
            }
        }

        // Extract Vehicle Details for Display
        $ownerDetails = [
            'owner_name' => '',
            'mobile_number' => '',
            'alternate_phone' => '',
            'emergency_mobile_number' => '',
            'whatsapp_number' => '',
            'clean_owner_mobile' => '9723914037',
            'clean_alternate_phone' => '9723914037',
            'car_name' => '',
            'car_number' => '',
            'car_model' => ''
        ];

        if ($qrData['status'] === 'submitted') {
            $subRecord = $this->subModel->getByQrId($qrData['id']);
            if ($subRecord) {
                $ownerDetails = $this->subModel->extractOwnerDetails($subRecord['response_data']);
                // Register active inbound call mapping for direct dial-in
                $this->callLogModel->createMapping($codeNumber, $ownerDetails['clean_owner_mobile'], $_SERVER['REMOTE_ADDR'] ?? '');
            }
        }

        $viewMode = sanitize($_GET['view'] ?? '');
        if ($viewMode === 'garages') {
            $pageTitle = 'Nearest Garages & Service Centers - Vehicle Sampark';
            include __DIR__ . '/../Views/scan/garages.php';
            return;
        }

        if ($viewMode === 'whatsapp_options') {
            $pageTitle = 'Select Safety Alert Reason - Vehicle Sampark';
            include __DIR__ . '/../Views/scan/whatsapp_options.php';
            return;
        }

        $callStatus = sanitize($_GET['call_status'] ?? '');
        $displayUserNumber = sanitize($_GET['user_number'] ?? '');

        include __DIR__ . '/../Views/scan/portal.php';
    }
}
