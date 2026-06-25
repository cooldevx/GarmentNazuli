<?php
require_once __DIR__ . '/app/config/app.php';

$email = 'guru@garmentnazuli.com';
$password = 'password123';

echo "<pre>";
echo "Testing login untuk: $email\n\n";

$user = Database::fetch("SELECT id, name, email, role, is_active, password FROM users WHERE email = ?", [$email]);

if (!$user) {
    echo "GAGAL: User tidak ditemukan\n";
} else {
    echo "OK: User ditemukan\n";
    echo "   is_active = " . $user['is_active'] . "\n";
    echo "   password  = " . substr($user['password'], 0, 40) . "...\n\n";

    $verify = password_verify($password, $user['password']);
    echo "password_verify result = " . ($verify ? "TRUE - password cocok" : "FALSE - password TIDAK cocok") . "\n";
}
echo "</pre>";