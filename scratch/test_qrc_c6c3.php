<?php
// scratch/test_qrc_c6c3.php - Inspect QRC-C6C3-D852 record and scan.php rendering

error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Models/QRCodeModel.php';
require_once __DIR__ . '/../app/Models/SubmissionModel.php';

$qrModel = new QRCodeModel($pdo);
$subModel = new SubmissionModel($pdo);

$code = 'QRC-C6C3-D852';
$qrRec = $qrModel->findByCode($code);

echo "=== QR RECORD FOR $code ===\n";
print_r($qrRec);

if ($qrRec) {
    $subRec = $subModel->getByQrId($qrRec['id']);
    echo "=== SUBMISSION RECORD FOR $code ===\n";
    print_r($subRec);
    if ($subRec) {
        $owner = $subModel->extractOwnerDetails($subRec['response_data']);
        echo "=== EXTRACTED OWNER DETAILS ===\n";
        print_r($owner);
    }
}
