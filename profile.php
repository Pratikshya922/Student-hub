
<?php
require_once 'config.php';

// GET = View profile
// PUT = Update profile
$u = require_login();

if (($u['role'] ?? '') !== 'student') {
    respond(['error' => 'Students only'], 403);
}

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'PUT') {
    $in = input();

    $data = pick($in, ['name', 'phone', 'course_id', 'semester']);

    if (!empty($in['password'])) {
        if (strlen($in['password']) < 6) {
            respond(['error' => 'Password min 6 chars'], 422);
        }

        $data['password'] = password_hash($in['password'], PASSWORD_DEFAULT);
    }

    if (!$data) {
        respond(['error' => 'Nothing to update'], 422);
    }

    $set = implode(',', array_map(
        fn($column) => "$column = ?",
        array_keys($data)
    ));

    $stmt = $pdo->prepare(
        "UPDATE students SET $set WHERE id = ?"
    );

    $stmt->execute([...array_values($data), $u['id']]);

    respond(['message' => 'Profile updated successfully']);
}

if ($method === 'GET') {
    $stmt = $pdo->prepare(
        'SELECT s.id, s.name, s.email, s.phone, s.semester,
                s.course_id, c.name AS course
         FROM students s
         LEFT JOIN courses c ON c.id = s.course_id
         WHERE s.id = ?'
    );

    $stmt->execute([$u['id']]);
    respond($stmt->fetch());
}

respond(['error' => 'Method not allowed'], 405);
