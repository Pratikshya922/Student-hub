
<?php
// Run once: http://localhost/student-hub/setup_admin.php

require_once 'config.php';

$pdo = db();

$stmt = $pdo->query('SELECT COUNT(*) FROM admins');
$count = (int) $stmt->fetchColumn();

if ($count > 0) {
    respond(['message' => 'Admin already exists.']);
}

$password = password_hash('admin123', PASSWORD_DEFAULT);

$pdo->prepare(
    'INSERT INTO admins (name, email, password) VALUES (?, ?, ?)'
)->execute([
    'Admin',
    'admin@studenthub.com',
    $password
]);

respond(['message' => 'Admin created successfully.']);
