<?php

include "../includes/db.php";
include "../includes/session.php";

requireLogin();

$id = isset($_POST['id'])
    ? (int) $_POST['id']
    : 0;

if ($id <= 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Product not found"
    ]);
    exit;
}

$sql = "
    SELECT
        p.product_id,
        p.product_name,
        p.category_id,
        c.category_name,
        p.selling_price,
        p.stock,
        p.status,
        p.created_at
    FROM products p
    LEFT JOIN categories c
        ON p.category_id = c.category_id
    WHERE p.product_id = ?" . (isStaff() ? " AND p.user_id=" . (int)currentUserId() : "") . "
";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Product not found"
    ]);
    exit;
}

$row = mysqli_fetch_assoc($result);

echo json_encode($row);

?>