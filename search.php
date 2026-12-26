
<?php
require_once 'config.php';

// GET search.php?q=dbms
// Searches notes, assignments, notices and events.

require_login();

$q = trim($_GET['q'] ?? '');

if (strlen($q) < 2) {
    respond(['error' => 'Enter at least 2 characters'], 422);
}

$like = '%' . $q . '%';
$pdo = db();

function find($pdo, $sql, $like) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$like, $like]);
    return $stmt->fetchAll();
}

try {
    respond([
        'notes' => find(
            $pdo,
            'SELECT * FROM notes WHERE title LIKE ? OR description LIKE ?',
            $like
        ),

        'assignments' => find(
            $pdo,
            'SELECT * FROM assignments WHERE title LIKE ? OR description LIKE ?',
            $like
        ),

        'notices' => find(
            $pdo,
            'SELECT * FROM notices WHERE title LIKE ? OR body LIKE ?',
            $like
        ),

        'events' => find(
            $pdo,
            'SELECT * FROM events WHERE title LIKE ? OR description LIKE ?',
            $like
        )
    ]);
} catch (PDOException $e) {
    respond(['error' => 'Search failed. Please try again.'], 500);
}

