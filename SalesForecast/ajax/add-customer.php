<?php
include "../includes/db.php";
include "../includes/session.php";

requireLogin();
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST") jsonError("This action is not available.");

$customerName = trim((string)($_POST["customer_name"] ?? ""));
$email = trim((string)($_POST["email"] ?? ""));
$phone = trim((string)($_POST["phone"] ?? ""));
$address = trim((string)($_POST["address"] ?? ""));
$status = trim((string)($_POST["status"] ?? "Active"));

if ($customerName === "") jsonError("Customer name is required. Please enter a customer name.", "customer_name");
if (!isValidName($customerName, 2, 100)) jsonError("Please enter a valid customer name, e.g. Aakash Gupta.", "customer_name");
if ($email === "") jsonError("Email address is required. Please enter an email such as name@example.com.", "email");
if (!isValidEmail($email, 100)) jsonError("Please enter a valid email address, such as name@example.com.", "email");
if (!isValidPhone($phone)) jsonError("Please enter a valid mobile number, e.g. 9812345678.", "phone");
if (strlen($address) > 255) jsonError("Address is too long. Please enter a shorter address.", "address");
if (!in_array($status, ["Active", "Inactive"], true)) jsonError("Please select a valid customer status.", "status");

// Prevent duplicate email/phone without exposing database details.
$stmt = mysqli_prepare($conn, "SELECT customer_id FROM customers WHERE LOWER(email)=LOWER(?)" . (isStaff() ? " AND user_id=" . (int)currentUserId() : "") . " LIMIT 1");
if (!$stmt) jsonError("We could not validate the customer details. Please try again.");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if ($result && mysqli_num_rows($result) > 0) { mysqli_stmt_close($stmt); jsonError("A customer with this email already exists.", "email"); }
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($conn, "SELECT customer_id FROM customers WHERE phone=?" . (isStaff() ? " AND user_id=" . (int)currentUserId() : "") . " LIMIT 1");
if (!$stmt) jsonError("We could not validate the customer details. Please try again.");
mysqli_stmt_bind_param($stmt, "s", $phone);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if ($result && mysqli_num_rows($result) > 0) { mysqli_stmt_close($stmt); jsonError("A customer with this mobile number already exists.", "phone"); }
mysqli_stmt_close($stmt);

$hasAddress = columnExists($conn, "customers", "address");
$ownerId = isStaff() ? (int)currentUserId() : 0;
if (isStaff()) {
    if ($hasAddress) {
        $stmt = mysqli_prepare($conn, "INSERT INTO customers (customer_name, phone, email, address, status, user_id) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt) mysqli_stmt_bind_param($stmt, "sssssi", $customerName, $phone, $email, $address, $status, $ownerId);
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO customers (customer_name, phone, email, status, user_id) VALUES (?, ?, ?, ?, ?)");
        if ($stmt) mysqli_stmt_bind_param($stmt, "ssssi", $customerName, $phone, $email, $status, $ownerId);
    }
} else {
    if ($hasAddress) {
        $stmt = mysqli_prepare($conn, "INSERT INTO customers (customer_name, phone, email, address, status) VALUES (?, ?, ?, ?, ?)");
        if ($stmt) mysqli_stmt_bind_param($stmt, "sssss", $customerName, $phone, $email, $address, $status);
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO customers (customer_name, phone, email, status) VALUES (?, ?, ?, ?)");
        if ($stmt) mysqli_stmt_bind_param($stmt, "ssss", $customerName, $phone, $email, $status);
    }
}

if (!$stmt || !mysqli_stmt_execute($stmt)) { if ($stmt) mysqli_stmt_close($stmt); jsonError("We could not add this customer. Please check the details and try again."); }
mysqli_stmt_close($stmt);
jsonSuccess("Customer added successfully.");
?>
