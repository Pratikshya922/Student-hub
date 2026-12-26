
<?php
// Common setup: Session, Database and Helper Functions

session_start();

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    exit;
}

// Database connection
function db() {
    static $pdo = null;

    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=localhost;dbname=student-hub;charset=utf8mb4',
                'root',
                '',
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            respond([
                'error' => 'Database connection failed. Check XAMPP MySQL and database name.'
            ], 500);
        }
    }

    return $pdo;
}

// JSON response
function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

// Read JSON or form input
function input() {
    $j = json_decode(file_get_contents('php://input'), true);
    return is_array($j) ? $j : $_POST;
}

// Login check
function require_login() {
    if (empty($_SESSION['user'])) {
        respond(['error' => 'Login required'], 401);
    }

    return $_SESSION['user'];
}

// Admin check
function require_admin() {
    $u = require_login();

    if (($u['role'] ?? '') !== 'admin') {
        respond(['error' => 'Admin only'], 403);
    }

    return $u;
}

// Select allowed fields
function pick($in, $fields) {
    $o = [];

    foreach ($fields as $f) {
        if (isset($in[$f])) {
            $o[$f] = $in[$f];
        }
    }

    return $o;
}

// Generic CRUD function
function crud($table, $fields, $o = []) {
    $pdo = db();
    $m = $_SERVER['REQUEST_METHOD'];
    $id = $_GET['id'] ?? null;
    $cols = $o['select'] ?? '*';

    // GET: Read records
    if ($m === 'GET') {
        if (isset($o['read_admin'])) {
            require_admin();
        } else {
            require_login();
        }

        if ($id) {
            $s = $pdo->prepare("SELECT $cols FROM $table WHERE id = ?");
            $s->execute([$id]);
            $r = $s->fetch();

            if ($r) {
                respond($r);
            }

            respond(['error' => 'Not found'], 404);
        }

        $where = [];
        $params = [];

        foreach (($o['filters'] ?? []) as $f) {
            if (isset($_GET[$f])) {
                $where[] = "$f = ?";
                $params[] = $_GET[$f];
            }
        }

        $sql = "SELECT $cols FROM $table";

        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY id DESC';

        $s = $pdo->prepare($sql);
        $s->execute($params);

        respond($s->fetchAll());
    }

    $in = input();

    // POST: Create record
    if ($m === 'POST') {
        if (isset($o['no_create'])) {
            respond(['error' => 'Not allowed'], 405);
        }

        $u = isset($o['student_create'])
            ? require_login()
            : require_admin();

        $data = pick($in, $fields);

        foreach (array_diff($fields, $o['optional'] ?? []) as $f) {
            if (!isset($data[$f]) || $data[$f] === '') {
                respond(['error' => "$f is required"], 422);
            }
        }

        if (isset($o['student_create'])) {
            $data['student_id'] = $u['id'];
        }

        $c = array_keys($data);

        $sql = "INSERT INTO $table (" .
            implode(',', $c) .
            ") VALUES (" .
            implode(',', array_fill(0, count($c), '?')) .
            ")";

        $s = $pdo->prepare($sql);

        try {
            $s->execute(array_values($data));
        } catch (PDOException $e) {
            respond(['error' => 'Invalid data. Check foreign IDs or duplicate records.'], 422);
        }

        respond([
            'message' => 'Created',
            'id' => $pdo->lastInsertId()
        ], 201);
    }

    // PUT or DELETE: Admin only
    if ($m === 'PUT' || $m === 'DELETE') {
        require_admin();

        if (!$id) {
            respond(['error' => 'id is required'], 422);
        }

        // DELETE
        if ($m === 'DELETE') {
            $s = $pdo->prepare("DELETE FROM $table WHERE id = ?");
            $s->execute([$id]);

            respond(['message' => 'Deleted']);
        }

        // PUT: Update record
        $data = pick($in, $fields);

        if (!$data) {
            respond(['error' => 'Nothing to update'], 422);
        }

        $set = implode(',', array_map(
            fn($c) => "$c = ?",
            array_keys($data)
        ));

        $s = $pdo->prepare("UPDATE $table SET $set WHERE id = ?");

        try {
            $s->execute([...array_values($data), $id]);
        } catch (PDOException $e) {
            respond(['error' => 'Invalid data'], 422);
        }

        respond(['message' => 'Updated']);
    }

    respond(['error' => 'Method not allowed'], 405);
}
