<?php

include "../includes/db.php";
include "../includes/session.php";

requireLogin();

header("Content-Type: application/json");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request method."]);
    exit;
}

$product_name = trim($_POST["product_name"] ?? "");
$category_id  = trim($_POST["category_id"] ?? "");
$price        = trim($_POST["price"] ?? "");
$stock        = trim($_POST["stock"] ?? "");
$status       = trim($_POST["status"] ?? "Active");

// =====================================================
// Strict Validation
// =====================================================

if ($product_name === "") {
    jsonError("Please enter a product name.", "product_name");
}

if (strlen($product_name) > 150) {
    jsonError("Product name is too long. Please enter a shorter name.", "product_name");
}

if (!isValidProductName($product_name)) {
    jsonError("Please enter a valid product name, e.g. Laptop Pro or iPhone 15.", "product_name");
}

if ($category_id === "" || !ctype_digit((string) $category_id)) {
    echo json_encode(["status" => "error", "field" => "category_id", "message" => "Please select a valid category."]);
    exit;
}

$categoryStmt = mysqli_prepare($conn, "SELECT category_id FROM categories WHERE category_id=? AND status='Active'" . (isStaff() ? " AND user_id=" . (int)currentUserId() : "") . " LIMIT 1");
if (!$categoryStmt) jsonError("We could not verify the selected category. Please try again.", "category_id");
$categoryIdInt = (int)$category_id;
mysqli_stmt_bind_param($categoryStmt, 'i', $categoryIdInt);
mysqli_stmt_execute($categoryStmt);
$categoryCheck = mysqli_stmt_get_result($categoryStmt);
$categoryValid = $categoryCheck && mysqli_num_rows($categoryCheck) > 0;
mysqli_stmt_close($categoryStmt);
if (!$categoryValid) {
    echo json_encode(["status" => "error", "field" => "category_id", "message" => "The selected category does not exist or is inactive."]);
    exit;
}

if (!isValidMoney($price)) {
    jsonError("Please enter a valid price, e.g. 899.00.", "price");
}

if ((float) $price <= 0) {
    echo json_encode(["status" => "error", "field" => "price", "message" => "Please enter a valid price, e.g. 899.00."]);
    exit;
}

if ((float) $price > 99999999) {
    echo json_encode(["status" => "error", "field" => "price", "message" => "That price is too high. Please enter a smaller amount."]);
    exit;
}

if ($stock === "" || !ctype_digit((string) $stock)) {
    echo json_encode(["status" => "error", "field" => "stock", "message" => "Please enter a valid stock quantity, e.g. 25."]);
    exit;
}

if ((int) $stock < 0) {
    echo json_encode(["status" => "error", "field" => "stock", "message" => "Stock cannot be negative."]);
    exit;
}

if (!in_array($status, ["Active", "Inactive"])) {
    $status = "Active";
}

// =====================================================
// Duplicate Check
// =====================================================

$check = mysqli_prepare($conn, "SELECT product_id FROM products WHERE LOWER(product_name) = LOWER(?)" . (isStaff() ? " AND user_id=" . (int)currentUserId() : "") . " LIMIT 1");
if (!$check) jsonError("We could not validate the product name. Please try again.", "product_name");
mysqli_stmt_bind_param($check, "s", $product_name);
mysqli_stmt_execute($check);
$result = mysqli_stmt_get_result($check);

if ($result && mysqli_num_rows($result) > 0) {
    mysqli_stmt_close($check);
    jsonError("A product with this name already exists.", "product_name");
}
mysqli_stmt_close($check);

// =====================================================
// Insert
// =====================================================

$category_id_int = (int) $category_id;
$price_val = (float) $price;
$stock_val = (int) $stock;

if (isStaff()) {
    $ownerId = (int)currentUserId();
    $stmt = mysqli_prepare($conn, "
        INSERT INTO products (product_name, category_id, selling_price, stock, status, user_id)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    if ($stmt) mysqli_stmt_bind_param($stmt, "sidisi", $product_name, $category_id_int, $price_val, $stock_val, $status, $ownerId);
} else {
    $stmt = mysqli_prepare($conn, "
        INSERT INTO products (product_name, category_id, selling_price, stock, status)
        VALUES (?, ?, ?, ?, ?)
    ");
    if ($stmt) mysqli_stmt_bind_param($stmt, "sidis", $product_name, $category_id_int, $price_val, $stock_val, $status);
}

if (mysqli_stmt_execute($stmt)) {
    echo json_encode(["status" => "success", "message" => "Product \"$product_name\" was added successfully."]);
} else {
    echo json_encode(["status" => "error", "message" => "Something went wrong while saving the product. Please try again."]);
}

?>
