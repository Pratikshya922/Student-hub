
<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['error' => 'Invalid request'], 405);
}

require_admin();

if (
    empty($_POST['subject_id']) ||
    empty($_POST['title']) ||
    !isset($_FILES['note_file'])
) {
    respond(['error' => 'Please fill all required fields'], 422);
}

$file = $_FILES['note_file'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    respond(['error' => 'File upload failed'], 422);
}

if ($file['size'] > 10 * 1024 * 1024) {
    respond(['error' => 'Maximum file size is 10MB'], 422);
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);

if ($mime !== 'application/pdf') {
    respond(['error' => 'Only PDF files are allowed'], 422);
}

$folder = __DIR__ . '/uploads/notes/';

if (!is_dir($folder)) {
    if (!mkdir($folder, 0755, true)) {
        respond(['error' => 'Could not create upload folder'], 500);
    }
}

$fileName = bin2hex(random_bytes(16)) . '.pdf';
$destination = $folder . $fileName;

if (!move_uploaded_file($file['tmp_name'], $destination)) {
    respond(['error' => 'Could not save file'], 500);
}

$filePath = 'uploads/notes/' . $fileName;

try {
    $pdo = db();

    $stmt = $pdo->prepare(
        "INSERT INTO notes
        (subject_id, title, description, file_path)
        VALUES (?, ?, ?, ?)"
    );

    $stmt->execute([
        $_POST['subject_id'],
        trim($_POST['title']),
        trim($_POST['description'] ?? ''),
        $filePath
    ]);

    respond([
        'message' => 'Notes uploaded successfully!',
        'id' => $pdo->lastInsertId()
    ], 201);

} catch (PDOException $e) {
    if (file_exists($destination)) {
        unlink($destination);
    }

    respond(['error' => 'Database save failed. Check notes table.'], 500);
}
?>