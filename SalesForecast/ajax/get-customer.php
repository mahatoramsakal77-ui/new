<?php

include "../includes/db.php";
include "../includes/session.php";

requireLogin();

header("Content-Type: application/json; charset=UTF-8");

// =====================================================
// Check Customer ID
// =====================================================

if (!isset($_POST["id"]) || !ctype_digit((string)$_POST["id"]) || (int)$_POST["id"] <= 0) {

    echo json_encode([
        "error" => "Customer ID is required."
    ]);

    exit;
}


// =====================================================
// Get Customer ID
// =====================================================

$customerId = (int) $_POST["id"];


// =====================================================
// Fetch Customer
// =====================================================

$sql = "
    SELECT
        customer_id,
        customer_name,
        phone,
        email,
        status,
        created_at
    FROM customers
    WHERE customer_id = ?" . (isStaff() ? " AND user_id=" . (int)currentUserId() : "") . "
    LIMIT 1
";


$stmt = mysqli_prepare($conn, $sql);


if (!$stmt) {

    echo json_encode([
        "error" => "Database error."
    ]);

    exit;
}


// =====================================================
// Bind Customer ID
// =====================================================

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $customerId
);


// =====================================================
// Execute
// =====================================================

mysqli_stmt_execute($stmt);


// =====================================================
// Get Result
// =====================================================

$result = mysqli_stmt_get_result($stmt);


if (!$result) {

    mysqli_stmt_close($stmt);

    echo json_encode([
        "error" => "Failed to fetch customer."
    ]);

    exit;
}


// =====================================================
// Check Customer Exists
// =====================================================

if (mysqli_num_rows($result) === 0) {

    mysqli_stmt_close($stmt);

    echo json_encode([
        "error" => "Customer not found."
    ]);

    exit;
}


// =====================================================
// Customer Data
// =====================================================

$row = mysqli_fetch_assoc($result);


// =====================================================
// JSON Response
// =====================================================

echo json_encode([
    "customer_id"   => (int) $row["customer_id"],
    "customer_name" => $row["customer_name"],
    "phone"         => $row["phone"],
    "email"         => $row["email"],
    "status"        => $row["status"],
    "created_at"    => $row["created_at"]
]);


mysqli_stmt_close($stmt);

?>