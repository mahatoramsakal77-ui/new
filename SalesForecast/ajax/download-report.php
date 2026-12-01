<?php

include "../includes/db.php";
include "../includes/session.php";

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS reports (report_id INT(11) NOT NULL AUTO_INCREMENT, report_name VARCHAR(150) NOT NULL, report_type VARCHAR(30) NOT NULL, file_path VARCHAR(255) DEFAULT NULL, generated_by INT(11) DEFAULT NULL, created_at TIMESTAMP NOT NULL DEFAULT current_timestamp(), PRIMARY KEY (report_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

if (!isset($_GET['id']) || !ctype_digit((string)$_GET['id'])) {
    http_response_code(400);
    exit("Invalid report request.");
}

$reportId = (int)$_GET['id'];

$isAdmin = function_exists('isAdmin') && isAdmin();
$userId = (int)($_SESSION['user_id'] ?? 0);
if ($isAdmin) {
    $stmt = mysqli_prepare($conn, "SELECT report_name, file_path FROM reports WHERE report_id = ? LIMIT 1");
} else {
    $stmt = mysqli_prepare($conn, "SELECT report_name, file_path FROM reports WHERE report_id = ? AND generated_by = ? LIMIT 1");
}
if (!$stmt) {
    http_response_code(500);
    exit("Unable to process the report request.");
}

if ($isAdmin) {
    mysqli_stmt_bind_param($stmt, "i", $reportId);
} else {
    mysqli_stmt_bind_param($stmt, "ii", $reportId, $userId);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$row || empty($row['file_path'])) {
    http_response_code(404);
    exit("Report file was not found.");
}

$relative = str_replace(['\\', '..'], '/', (string)$row['file_path']);
$relative = ltrim($relative, '/');
$baseDir = realpath(__DIR__ . '/../');
$file = realpath(__DIR__ . '/../' . $relative);

$allowedPrefix = realpath(__DIR__ . '/../assets/uploads/reports');

if (!$baseDir || !$file || !$allowedPrefix || strpos($file, $allowedPrefix . DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) {
    http_response_code(404);
    exit("Report file was not found.");
}

$downloadName = preg_replace('/[^A-Za-z0-9._ -]/', '', (string)$row['report_name']);
$downloadName = trim($downloadName) ?: 'sales-report';
$downloadName .= '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Length: ' . filesize($file));
header('Content-Disposition: attachment; filename="' . str_replace('"', '', $downloadName) . '"');
header('X-Content-Type-Options: nosniff');

readfile($file);
exit;

?>
