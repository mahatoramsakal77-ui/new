<?php
require_once "../includes/db.php";
require_once "../includes/session.php";

header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    jsonError("This action is not available. Please try again.");
}

$categoryId   = (int)($_POST['category_id'] ?? 0);
$categoryName = trim((string)($_POST['category_name'] ?? ''));
$description  = trim((string)($_POST['description'] ?? ''));
$status       = trim((string)($_POST['status'] ?? 'Active'));

if ($categoryId <= 0) jsonError("The selected category could not be found.");
if ($categoryName === '') jsonError("Please enter a category name, e.g. Electronics.", 'category_name');
if (!isValidCategoryName($categoryName)) jsonError("Please enter a valid category name, e.g. Electronics or Home & Kitchen.", 'category_name');
if (strlen($description) > 255) jsonError("Description is too long. Please enter a shorter description.", 'description');
if (!in_array($status, ['Active', 'Inactive'], true)) jsonError("Please select a valid category status.", 'status');

$stmt = mysqli_prepare($conn, "SELECT category_id FROM categories WHERE category_id=? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : "") . " LIMIT 1");
if (!$stmt) jsonError("We could not verify the selected category. Please try again.");
mysqli_stmt_bind_param($stmt, 'i', $categoryId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$exists = $result && mysqli_num_rows($result) > 0;
mysqli_stmt_close($stmt);
if (!$exists) jsonError("This category no longer exists. Please refresh the page and try again.");

$stmt = mysqli_prepare($conn, "SELECT category_id FROM categories WHERE LOWER(category_name)=LOWER(?) AND category_id<>? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : "") . " LIMIT 1");
if (!$stmt) jsonError("We could not validate the category name. Please try again.");
mysqli_stmt_bind_param($stmt, 'si', $categoryName, $categoryId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$duplicate = $result && mysqli_num_rows($result) > 0;
mysqli_stmt_close($stmt);
if ($duplicate) jsonError("Another category with this name already exists. Please choose another name.", 'category_name');

$stmt = mysqli_prepare($conn, "UPDATE categories SET category_name=?, description=?, status=? WHERE category_id=? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : "") . " LIMIT 1");
if (!$stmt) jsonError("We couldn't update the category. Please try again.");
mysqli_stmt_bind_param($stmt, 'sssi', $categoryName, $description, $status, $categoryId);
$ok = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);
if (!$ok) jsonError("We couldn't update the category. Please try again.");

jsonSuccess("Category updated successfully.");
?>
