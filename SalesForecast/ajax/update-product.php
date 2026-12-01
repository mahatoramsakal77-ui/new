<?php

include "../includes/db.php";
include "../includes/session.php";

requireLogin();

header("Content-Type: application/json");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request method."]);
    exit;
}

$product_id   = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
$product_name = trim($_POST['product_name'] ?? '');
$category_id  = isset($_POST['category_id']) ? (int) $_POST['category_id'] : 0;
$price        = $_POST['price'] ?? '';
$stock        = $_POST['stock'] ?? '';
$status       = trim($_POST['status'] ?? '');

// =====================================================
// Strict Validation
// =====================================================

if ($product_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid product selected."]);
    exit;
}

if ($product_name === "") {
    jsonError("Please enter a product name.", "product_name");
}

if (strlen($product_name) > 150) {
    jsonError("Product name is too long. Please enter a shorter name.", "product_name");
}

if (!isValidProductName($product_name)) {
    jsonError("Please enter a valid product name, e.g. Laptop Pro or iPhone 15.", "product_name");
}

if ($category_id <= 0) {
    echo json_encode(["status" => "error", "field" => "category_id", "message" => "Please select a valid category."]);
    exit;
}

$categoryStmt = mysqli_prepare($conn, "SELECT category_id FROM categories WHERE category_id=? AND status='Active' " . (isStaff() ? "AND user_id=" . (int)currentUserId() : "") . " LIMIT 1");
if (!$categoryStmt) jsonError("We could not verify the selected category. Please try again.", "category_id");
mysqli_stmt_bind_param($categoryStmt, 'i', $category_id);
mysqli_stmt_execute($categoryStmt);
$categoryCheck = mysqli_stmt_get_result($categoryStmt);
$categoryValid = $categoryCheck && mysqli_num_rows($categoryCheck) > 0;
mysqli_stmt_close($categoryStmt);
if (!$categoryValid) {
    echo json_encode(["status" => "error", "field" => "category_id", "message" => "The selected category does not exist or is inactive."]);
    exit;
}

if (!isValidMoney($price)) {
    echo json_encode(["status" => "error", "field" => "price", "message" => "Please enter a valid price, e.g. 899.00."]);
    exit;
}

if ($stock === "" || !ctype_digit((string)$stock)) {
    echo json_encode(["status" => "error", "field" => "stock", "message" => "Please enter a valid stock quantity, e.g. 25."]);
    exit;
}

if (!in_array($status, ["Active", "Inactive"])) {
    echo json_encode(["status" => "error", "field" => "status", "message" => "Please select a valid status."]);
    exit;
}

$productExistsStmt = mysqli_prepare($conn, "SELECT product_id FROM products WHERE product_id=? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : "") . " LIMIT 1");
if (!$productExistsStmt) jsonError("We could not verify the selected product. Please try again.");
mysqli_stmt_bind_param($productExistsStmt, 'i', $product_id);
mysqli_stmt_execute($productExistsStmt);
$productExists = mysqli_stmt_get_result($productExistsStmt);
$productFound = $productExists && mysqli_num_rows($productExists) > 0;
mysqli_stmt_close($productExistsStmt);
if (!$productFound) {
    echo json_encode(["status" => "error", "message" => "Product not found. It may have already been deleted."]);
    exit;
}

$price = (float) $price;
$stock = (int) $stock;

// =====================================================
// Duplicate Check (excluding current record)
// =====================================================

$checkStmt = mysqli_prepare($conn, "SELECT product_id FROM products WHERE LOWER(product_name) = LOWER(?) AND product_id != ? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : ""));
mysqli_stmt_bind_param($checkStmt, "si", $product_name, $product_id);
mysqli_stmt_execute($checkStmt);
$checkResult = mysqli_stmt_get_result($checkStmt);

if ($checkResult && mysqli_num_rows($checkResult) > 0) {
    mysqli_stmt_close($checkStmt);
    jsonError("Another product with this name already exists.", "product_name");
}
mysqli_stmt_close($checkStmt);

// =====================================================
// Update
// =====================================================

$stmt = mysqli_prepare($conn, "
    UPDATE products
    SET product_name = ?, category_id = ?, selling_price = ?, stock = ?, status = ?
    WHERE product_id = ? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : "") . "
");

mysqli_stmt_bind_param($stmt, "sidisi", $product_name, $category_id, $price, $stock, $status, $product_id);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode(["status" => "success", "message" => "Product updated successfully."]);
} else {
    echo json_encode(["status" => "error", "message" => "Something went wrong while updating the product. Please try again."]);
}

?>
