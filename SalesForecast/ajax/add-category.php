<?php
require_once "../includes/db.php";
require_once "../includes/session.php";

header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    jsonError("This action is not available. Please try again.");
}

$categoryName = trim((string)($_POST['category_name'] ?? ''));
$description  = trim((string)($_POST['description'] ?? ''));
$status       = trim((string)($_POST['status'] ?? 'Active'));

if ($categoryName === '') {
    jsonError("Please enter a category name, e.g. Electronics.", 'category_name');
}
if (!isValidCategoryName($categoryName)) {
    jsonError("Please enter a valid category name, e.g. Electronics or Home & Kitchen.", 'category_name');
}
if (strlen($description) > 255) {
    jsonError("Description is too long. Please enter a shorter description.", 'description');
}
if (!in_array($status, ['Active', 'Inactive'], true)) {
    jsonError("Please select a valid category status.", 'status');
}

$stmt = mysqli_prepare($conn, "SELECT category_id FROM categories WHERE LOWER(category_name)=LOWER(?)" . (isStaff() ? " AND user_id=" . (int)currentUserId() : "") . " LIMIT 1");
if (!$stmt) jsonError("We could not validate the category right now. Please try again.");
mysqli_stmt_bind_param($stmt, 's', $categoryName);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    jsonError("We could not validate the category right now. Please try again.");
}
$result = mysqli_stmt_get_result($stmt);
$duplicate = $result && mysqli_num_rows($result) > 0;
mysqli_stmt_close($stmt);

if ($duplicate) {
    jsonError("A category with this name already exists. Please choose another name.", 'category_name');
}

$ownerId = isStaff() ? (int)currentUserId() : 0;
if (isStaff()) {
    $stmt = mysqli_prepare($conn, "INSERT INTO categories (category_name, description, status, user_id) VALUES (?, ?, ?, ?)");
    if ($stmt) mysqli_stmt_bind_param($stmt, 'sssi', $categoryName, $description, $status, $ownerId);
} else {
    $stmt = mysqli_prepare($conn, "INSERT INTO categories (category_name, description, status) VALUES (?, ?, ?)");
    if ($stmt) mysqli_stmt_bind_param($stmt, 'sss', $categoryName, $description, $status);
}
if (!$stmt) jsonError("We couldn't save the category. Please try again.");
$ok = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if (!$ok) {
    jsonError("We couldn't save the category. Please try again.");
}

jsonSuccess("Category added successfully.");
?>
