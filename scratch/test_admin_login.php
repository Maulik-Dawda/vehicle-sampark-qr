<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Models/AdminModel.php';

$adminModel = new AdminModel($pdo);
$admin = $adminModel->getAdminByUsername('maulik');

echo "=== ADMIN RECORD FOR 'maulik' ===\n";
var_dump($admin);

if ($admin) {
    $passHash = $admin['password_hash'] ?? ($admin['password'] ?? '');
    echo "Password Hash in DB: " . $passHash . "\n";
    $verify = password_verify('maulik@1811', $passHash);
    echo "Password Verify ('maulik@1811'): " . ($verify ? "SUCCESS (MATCHES!)" : "FAILED") . "\n";
} else {
    echo "Admin user 'maulik' not found in database!\n";
}
