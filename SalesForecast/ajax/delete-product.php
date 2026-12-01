<?php
include "../includes/db.php";
include "../includes/session.php";

requireLogin();
header("Content-Type: application/json; charset=utf-8");

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) jsonError('Invalid product selected.');

$stmt = mysqli_prepare($conn, "SELECT product_id, product_name, status FROM products WHERE product_id=? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : "") . " LIMIT 1");
if (!$stmt) jsonError('Unable to verify the product.');
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if (!$res || mysqli_num_rows($res) === 0) jsonError('Product not found.');
$product = mysqli_fetch_assoc($res);

$inUseStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM sale_items WHERE product_id=?");
if (!$inUseStmt) jsonError('Unable to verify sales history.');
mysqli_stmt_bind_param($inUseStmt, 'i', $id);
mysqli_stmt_execute($inUseStmt);
$inUse = mysqli_fetch_assoc(mysqli_stmt_get_result($inUseStmt));
$inUseCount = (int)($inUse['c'] ?? 0);

if ($inUseCount > 0) {
    if ($product['status'] === 'Inactive') {
        jsonError('This product is already inactive because it has existing sales history.');
    }

    $up = mysqli_prepare($conn, "UPDATE products SET status='Inactive', updated_at=NOW() WHERE product_id=? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : ""));
    if (!$up) jsonError('Unable to deactivate the product.');
    mysqli_stmt_bind_param($up, 'i', $id);
    if (!mysqli_stmt_execute($up)) jsonError('Unable to deactivate the product. Please try again.');
    jsonSuccess('Product "' . $product['product_name'] . '" was moved to Inactive because it has existing sales history.', ['action'=>'inactive']);
}

$del = mysqli_prepare($conn, "DELETE FROM products WHERE product_id=? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : ""));
if (!$del) jsonError('Unable to delete the product.');
mysqli_stmt_bind_param($del, 'i', $id);
if (!mysqli_stmt_execute($del)) jsonError('Unable to delete the product. Please try again.');
jsonSuccess('Product "' . $product['product_name'] . '" deleted successfully.', ['action'=>'deleted']);
