<?php

require_once __DIR__ . '/config/Database.php';

$db = (new Database())->connect();

$name = 'Administrator';
$username = 'admin';
$password = password_hash('admin123', PASSWORD_DEFAULT);

$check = $db->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
$check->execute([$username]);

if ($check->fetch()) {
    echo "Administrator account ('{$username}') already exists.";
    exit;
}

$sql = "INSERT INTO users (name, username, password, role) VALUES (?, ?, ?, 'admin')";
$stmt = $db->prepare($sql);
$stmt->execute([$name, $username, $password]);

echo "Administrator account created successfully. Please delete or secure add_admin.php after setup.";
