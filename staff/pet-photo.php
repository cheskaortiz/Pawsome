<?php
require_once __DIR__ . '/../includes/auth.php';
auth_require_staff();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/pet_uploads.php';

$rawPetId = $_GET['pet_id'] ?? '';
$petId = is_string($rawPetId)
    ? filter_var($rawPetId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;
if ($petId === false) {
    http_response_code(404);
    exit('File not found.');
}

try {
    $staffId = (int) $_SESSION['staff_id'];
    $statement = $conn->prepare(
        "SELECT p.photo_path
         FROM pets AS p
         INNER JOIN users AS u ON u.user_id = p.user_id AND u.role = 'customer'
         WHERE p.pet_id = ?
           AND (
               p.assigned_staff_id = ?
               OR EXISTS (
                   SELECT 1 FROM appointments AS a
                   WHERE a.pet_id = p.pet_id AND a.user_id = p.user_id AND a.assigned_staff_id = ?
               )
           )
         LIMIT 1"
    );
    $statement->bind_param('iii', $petId, $staffId, $staffId);
    $statement->execute();
    $pet = $statement->get_result()->fetch_assoc();
    $statement->close();
} catch (mysqli_sql_exception $exception) {
    error_log('Pawsome staff pet photo lookup failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('We could not load this file right now.');
}

if (!$pet || empty($pet['photo_path'])) {
    http_response_code(404);
    exit('File not found.');
}
$path = pet_uploaded_file_path($pet['photo_path']);
$uploadDirectory = realpath(PET_UPLOAD_DIRECTORY);
$realPath = $path === null ? false : realpath($path);
if (
    $path === null
    || $uploadDirectory === false
    || $realPath === false
    || dirname($realPath) !== $uploadDirectory
    || is_link($path)
    || !is_file($realPath)
    || !is_readable($realPath)
) {
    http_response_code(404);
    exit('File not found.');
}

$extension = strtolower(pathinfo($realPath, PATHINFO_EXTENSION));
$expectedMimeTypes = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
if (!isset($expectedMimeTypes[$extension])) {
    http_response_code(404);
    exit('File not found.');
}
$fileInfo = finfo_open(FILEINFO_MIME_TYPE);
if ($fileInfo === false) {
    http_response_code(500);
    exit('File validation is unavailable.');
}
$mimeType = finfo_file($fileInfo, $realPath);
finfo_close($fileInfo);
if (!is_string($mimeType) || $mimeType !== $expectedMimeTypes[$extension]) {
    http_response_code(404);
    exit('File not found.');
}
$fileSize = filesize($realPath);
if ($fileSize === false) {
    http_response_code(404);
    exit('File not found.');
}

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . $fileSize);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header('Content-Disposition: inline; filename="pet-photo.' . $extension . '"');
readfile($realPath);
