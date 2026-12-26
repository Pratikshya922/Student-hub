
<?php
// Student Hub Authentication
// Actions: register, login, logout, me

require_once 'config.php';

$action = $_GET['action'] ?? '';
$pdo = db();

// ---------------- REGISTER ----------------
if ($action === 'register') {

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['error' => 'POST method required'], 405);
    }

    $in = input();

    $name = trim($in['name'] ?? '');
    $email = trim($in['email'] ?? '');
    $password = $in['password'] ?? '';

    if (
        $name === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($password) < 6
    ) {
        respond([
            'error' => 'Name, valid email and password (minimum 6 characters) required'
        ], 422);
    }

    $s = $pdo->prepare('SELECT id FROM students WHERE email = ?');
    $s->execute([$email]);

    if ($s->fetch()) {
        respond(['error' => 'Email already registered'], 409);
    }

    $s = $pdo->prepare(
        'INSERT INTO students
        (name, email, password, course_id, semester, phone)
        VALUES (?, ?, ?, ?, ?, ?)'
    );

    try {
        $s->execute([
            $name,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            !empty($in['course_id']) ? $in['course_id'] : null,
            !empty($in['semester']) ? $in['semester'] : null,
            $in['phone'] ?? null
        ]);
    } catch (PDOException $e) {
        respond(['error' => 'Registration failed. Please check your details.'], 422);
    }

    respond(['message' => 'Registered successfully'], 201);
}

// ---------------- LOGIN ----------------
if ($action === 'login') {

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['error' => 'POST method required'], 405);
    }

    $in = input();

    $email = trim($in['email'] ?? '');
    $password = $in['password'] ?? '';
    $role = ($in['role'] ?? 'student') === 'admin'
        ? 'admin'
        : 'student';

    if ($email === '' || $password === '') {
        respond(['error' => 'Email and password required'], 422);
    }

    $table = ($role === 'admin') ? 'admins' : 'students';

    $s = $pdo->prepare("SELECT * FROM $table WHERE email = ?");
    $s->execute([$email]);

    $u = $s->fetch();

    if (!$u || !password_verify($password, $u['password'])) {
        respond(['error' => 'Invalid email or password'], 401);
    }

    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id' => (int)$u['id'],
        'name' => $u['name'],
        'role' => $role
    ];

    respond([
        'message' => 'Login successful',
        'user' => $_SESSION['user']
    ]);
}

// ---------------- LOGOUT ----------------
if ($action === 'logout') {

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['error' => 'POST method required'], 405);
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();

    respond(['message' => 'Logged out successfully']);
}

// ---------------- CHECK LOGIN ----------------
if ($action === 'me') {

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        respond(['error' => 'GET method required'], 405);
    }

    respond(require_login());
}

// ---------------- UNKNOWN ACTION ----------------
respond(['error' => 'Unknown action'], 400);
