<?php
require_once __DIR__ . '/../config/database.php';

try {
    $info = $pdo->query("PRAGMA table_info(admins)")->fetchAll();
    echo "=== ADMINS TABLE COLUMNS ===\n";
    print_r($info);

    $admins = $pdo->query("SELECT * FROM admins")->fetchAll();
    echo "=== ALL ADMINS IN DB ===\n";
    print_r($admins);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
