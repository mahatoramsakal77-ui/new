<?php

include "../includes/db.php";
include "../includes/session.php";

requireLogin();

$id = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($id <= 0) {

    echo json_encode([
        "error" => "Invalid Product ID"
    ]);

    exit;
}


// ======================================
// Get Product Selling Price
// ======================================

$sql = "
    SELECT
        product_id,
        selling_price
    FROM products
    WHERE product_id = ? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : "") . "
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {

    echo json_encode([
        "error" => "Database Error"
    ]);

    exit;
}

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);


// ======================================
// Product Found
// ======================================

if ($result && mysqli_num_rows($result) > 0) {

    $row = mysqli_fetch_assoc($result);

    echo json_encode([

        "product_id" => (int) $row['product_id'],

        "selling_price" => (float) $row['selling_price']

    ]);

} else {

    echo json_encode([
        "error" => "Product Not Found"
    ]);
}


mysqli_stmt_close($stmt);

?>