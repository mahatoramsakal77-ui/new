<?php

include "../includes/db.php";
include "../includes/session.php";

requireLogin();

header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    jsonError("Invalid request method.");
}

if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    jsonError("Your session has expired. Please refresh the page and try again.");
}

$reportIdRaw = $_POST['report_id'] ?? '';
if (!ctype_digit((string)$reportIdRaw) || (int)$reportIdRaw <= 0) {
    jsonError("Please select a valid report.");
}

$reportId = (int)$reportIdRaw;

$stmt = mysqli_prepare($conn, "SELECT file_path FROM reports WHERE report_id = ? " . (isStaff() ? "AND generated_by=" . (int)currentUserId() : "") . " LIMIT 1");
if (!$stmt) {
    jsonError("Unable to process the report request. Please try again.");
}
mysqli_stmt_bind_param($stmt, "i", $reportId);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    jsonError("Unable to find the selected report. Please try again.");
}
$result = mysqli_stmt_get_result($stmt);
$row = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if (!$row) {
    jsonError("The selected report no longer exists.");
}

$filePath = (string)($row['file_path'] ?? '');
$file = null;
if ($filePath !== '') {
    $relative = str_replace(['\\', '..'], '/', $filePath);
    $relative = ltrim($relative, '/');
    $allowedPrefix = realpath(__DIR__ . '/../assets/uploads/reports');
    $candidate = realpath(__DIR__ . '/../' . $relative);
    if ($allowedPrefix && $candidate && strpos($candidate, $allowedPrefix . DIRECTORY_SEPARATOR) === 0 && is_file($candidate)) {
        $file = $candidate;
    }
}

mysqli_begin_transaction($conn);
try {
    $deleteStmt = mysqli_prepare($conn, "DELETE FROM reports WHERE report_id = ? " . (isStaff() ? "AND generated_by=" . (int)currentUserId() : "") . " LIMIT 1");
    if (!$deleteStmt) {
        throw new RuntimeException("prepare failed");
    }
    mysqli_stmt_bind_param($deleteStmt, "i", $reportId);
    if (!mysqli_stmt_execute($deleteStmt) || mysqli_stmt_affected_rows($deleteStmt) !== 1) {
        mysqli_stmt_close($deleteStmt);
        throw new RuntimeException("delete failed");
    }
    mysqli_stmt_close($deleteStmt);
    mysqli_commit($conn);
} catch (Throwable $e) {
    mysqli_rollback($conn);
    error_log("SalesForecast report delete failed for report {$reportId}: " . $e->getMessage());
    jsonError("The report could not be deleted. Please try again.");
}

if ($file !== null) {
    if (!@unlink($file)) {
        error_log("SalesForecast report file cleanup failed: " . $file);
    }
}

jsonSuccess("The report was deleted successfully.");

?>
