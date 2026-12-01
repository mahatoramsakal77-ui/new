<?php
// Profile photo upload endpoint.
// Always return JSON so the frontend never receives an HTML/PHP warning page.
ob_start();

include_once "../includes/db.php";
include_once "../includes/session.php";
include_once "../includes/functions.php";

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

$finishJsonError = function ($message, $field = null, $httpCode = 400) {
    while (ob_get_level() > 0) { @ob_end_clean(); }
    http_response_code($httpCode);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode(array_filter([
        'status' => 'error',
        'message' => $message,
        'field' => $field
    ], static fn($v) => $v !== null), JSON_UNESCAPED_UNICODE);
    exit;
};

// Convert unexpected PHP fatals into a JSON response instead of an AJAX parse error.
register_shutdown_function(function () use ($finishJsonError) {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        $finishJsonError('The photo could not be uploaded because of a server error. Please try again.', null, 500);
    }
});

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $finishJsonError('Invalid request. Please try again.');
}

$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId <= 0) {
    $finishJsonError('Your session has expired. Please log in again.', null, 401);
}

if (!isset($_FILES['profile_image'])) {
    $finishJsonError('Please select a profile photo.', 'profileImageInput');
}

$file = $_FILES['profile_image'];
$errorCode = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);

$uploadErrors = [
    UPLOAD_ERR_INI_SIZE   => 'The selected photo is too large for the server upload limit.',
    UPLOAD_ERR_FORM_SIZE  => 'The selected photo is too large. Please choose a smaller photo.',
    UPLOAD_ERR_PARTIAL    => 'The photo upload was interrupted. Please try again.',
    UPLOAD_ERR_NO_FILE    => 'Please select a profile photo.',
    UPLOAD_ERR_NO_TMP_DIR => 'The server could not prepare the photo upload. Please try again.',
    UPLOAD_ERR_CANT_WRITE => 'The server could not save the photo. Please try again.',
    UPLOAD_ERR_EXTENSION  => 'The photo upload was blocked by the server. Please try again.'
];

if ($errorCode !== UPLOAD_ERR_OK) {
    $finishJsonError($uploadErrors[$errorCode] ?? 'The photo could not be uploaded. Please try again.', 'profileImageInput');
}

$tmpName = (string)($file['tmp_name'] ?? '');
$size = (int)($file['size'] ?? 0);

if ($tmpName === '' || !is_uploaded_file($tmpName)) {
    $finishJsonError('The selected photo could not be read. Please choose the photo again.', 'profileImageInput');
}

if ($size <= 0) {
    $finishJsonError('The selected photo is empty. Please choose another photo.', 'profileImageInput');
}

if ($size > 2 * 1024 * 1024) {
    $finishJsonError('Please choose a smaller photo. The maximum size is 2 MB.', 'profileImageInput');
}

// Validate the actual image bytes, not the filename or browser MIME type.
$imageInfo = @getimagesize($tmpName);
if ($imageInfo === false || empty($imageInfo['mime'])) {
    $finishJsonError('The selected file is not a valid image. Please choose a JPG, PNG, WEBP or GIF photo.', 'profileImageInput');
}

$mime = strtolower((string)$imageInfo['mime']);
$allowed = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif'
];

if (!isset($allowed[$mime])) {
    $finishJsonError('Please choose a JPG, PNG, WEBP or GIF photo.', 'profileImageInput');
}

// Use finfo as an additional byte-level check when the extension is available.
if (class_exists('finfo')) {
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedMime = strtolower((string)$finfo->file($tmpName));
    if ($detectedMime !== $mime || !isset($allowed[$detectedMime])) {
        $finishJsonError('The selected file type could not be verified. Please choose a normal image file.', 'profileImageInput');
    }
}

$uploadDir = __DIR__ . '/../assets/uploads/profiles/';

if (!is_dir($uploadDir)) {
    if (!@mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
        $finishJsonError('We could not prepare the photo folder. Please contact the administrator.', null, 500);
    }
}

if (!is_writable($uploadDir)) {
    $finishJsonError('The photo folder is not writable. Please contact the administrator.', null, 500);
}

$extension = $allowed[$mime];
try {
    $randomPart = bin2hex(random_bytes(16));
} catch (Throwable $e) {
    $randomPart = bin2hex(openssl_random_pseudo_bytes(16));
}

$newFileName = 'user_' . $userId . '_' . $randomPart . '.' . $extension;
$destination = $uploadDir . $newFileName;

if (!@move_uploaded_file($tmpName, $destination)) {
    $finishJsonError('We could not save your photo. Please try again.', null, 500);
}

// Fetch the current photo before changing the database.
$oldName = '';
$stmt = mysqli_prepare($conn, 'SELECT profile_image FROM users WHERE user_id = ? LIMIT 1');
if (!$stmt) {
    @unlink($destination);
    $finishJsonError('We could not save your photo. Please try again.', null, 500);
}

mysqli_stmt_bind_param($stmt, 'i', $userId);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    @unlink($destination);
    $finishJsonError('We could not save your photo. Please try again.', null, 500);
}

mysqli_stmt_bind_result($stmt, $oldNameValue);
if (mysqli_stmt_fetch($stmt)) {
    $oldName = (string)($oldNameValue ?? '');
}
mysqli_stmt_close($stmt);

// Save the new filename.
$stmt = mysqli_prepare($conn, 'UPDATE users SET profile_image = ? WHERE user_id = ? LIMIT 1');
if (!$stmt) {
    @unlink($destination);
    $finishJsonError('We could not update your profile photo. Please try again.', null, 500);
}

mysqli_stmt_bind_param($stmt, 'si', $newFileName, $userId);
$updated = mysqli_stmt_execute($stmt);
$affected = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

if (!$updated || $affected < 1) {
    @unlink($destination);
    $finishJsonError('We could not update your profile photo. Please try again.', null, 500);
}

// Remove only the previous profile image from our own upload directory.
if ($oldName !== '') {
    $safeOldName = basename($oldName);
    $oldPath = $uploadDir . $safeOldName;
    if (is_file($oldPath)) {
        @unlink($oldPath);
    }
}

while (ob_get_level() > 0) { @ob_end_clean(); }

echo json_encode([
    'status' => 'success',
    'message' => 'Your profile photo has been updated successfully.',
    'image' => '../assets/uploads/profiles/' . rawurlencode($newFileName)
], JSON_UNESCAPED_UNICODE);
exit;
