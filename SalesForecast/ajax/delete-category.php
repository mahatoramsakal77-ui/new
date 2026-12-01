<?php

include "../includes/db.php";
include "../includes/session.php";

requireLogin();

header("Content-Type: application/json; charset=UTF-8");

$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(["status" => "error", "message" => "Please select a valid category."]);
    exit;
}

$category = mysqli_query($conn, "SELECT category_name FROM categories WHERE category_id=$id" . (isStaff() ? " AND user_id=" . (int)currentUserId() : "") . " LIMIT 1");
if (!$category || mysqli_num_rows($category) === 0) {
    echo json_encode(["status" => "error", "message" => "This category was not found. Please refresh the page and try again."]);
    exit;
}

$categoryRow = mysqli_fetch_assoc($category);
$categoryName = $categoryRow['category_name'];

$inUse = mysqli_query($conn, "SELECT COUNT(*) AS total FROM products WHERE category_id=$id");
$inUseCount = $inUse ? (int)mysqli_fetch_assoc($inUse)['total'] : 0;

if ($inUseCount > 0) {
    $productWord = $inUseCount === 1 ? 'product' : 'products';
    echo json_encode([
        "status" => "error",
        "message" => "This category is still used by $inUseCount $productWord. Reassign the linked product" . ($inUseCount === 1 ? "" : "s") . " first, then delete the category."
    ]);
    exit;
}

if (mysqli_query($conn, "DELETE FROM categories WHERE category_id=$id" . (isStaff() ? " AND user_id=" . (int)currentUserId() : "") . " LIMIT 1")) {
    echo json_encode(["status" => "success", "message" => "Category deleted successfully."]);
    exit;
}

echo json_encode(["status" => "error", "message" => "We couldn't delete this category. Please try again."]);
?>