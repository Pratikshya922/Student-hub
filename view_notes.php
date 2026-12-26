

<?php
require_once 'config.php';

require_login();

$id = $_GET['id'] ?? 0;

$stmt = db()->prepare(
    "SELECT file_path FROM notes WHERE id = ?"
);
$stmt->execute([$id]);

$note = $stmt->fetch();

if (!$note) {
    http_response_code(404);
    exit('Notes not found');
}

$base = realpath(__DIR__ . '/uploads/notes');
$file = realpath(__DIR__ . '/' . $note['file_path']);

if (
    !$base ||
    !$file ||
    !str_starts_with($file, $base . DIRECTORY_SEPARATOR) ||
    !is_file($file)
) {
    http_response_code(404);
    exit('PDF not found');
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="notes.pdf"');
header('X-Content-Type-Options: nosniff');

readfile($file);
exit;
?>
