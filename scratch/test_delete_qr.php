<?php
// scratch/test_delete_qr.php - TestQRCodeModel deleteByCode method

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Models/QRCodeModel.php';

$qrModel = new QRCodeModel($pdo);

$dummyCode = 'QRC-TEST-DEL-' . rand(1000, 9999);
$stmt = $pdo->prepare("INSERT INTO qr_codes (batch_id, code_number, status) VALUES (1, ?, 'pending')");
$stmt->execute([$dummyCode]);

echo "Created test dummy QR tag: $dummyCode\n";

$checkBefore = $qrModel->findByCode($dummyCode);
echo "Check before delete: " . ($checkBefore ? "Found" : "Not Found") . "\n";

$deleted = $qrModel->deleteByCode($dummyCode);
echo "Delete operation result: " . ($deleted ? "Success" : "Failed") . "\n";

$checkAfter = $qrModel->findByCode($dummyCode);
echo "Check after delete: " . ($checkAfter ? "Found" : "Cleaned up successfully!") . "\n";
