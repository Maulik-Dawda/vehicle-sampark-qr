<?php
$username = 'maulik';
$password = 'maulik@1811';
$hash = password_hash($password, PASSWORD_BCRYPT);
$verify = password_verify($password, $hash);

echo "Username: $username\n";
echo "Password: $password\n";
echo "BCRYPT Hash: $hash\n";
echo "Verification: " . ($verify ? "SUCCESS" : "FAILED") . "\n";
