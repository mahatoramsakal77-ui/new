<?php
include "../includes/db.php";
include "../includes/session.php";

requireLogin();
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST") jsonError("This action is not available.");

$customerId = (int)($_POST["customer_id"] ?? 0);
$customerName = trim((string)($_POST["customer_name"] ?? ""));
$email = trim((string)($_POST["email"] ?? ""));
$phone = trim((string)($_POST["phone"] ?? ""));
$address = trim((string)($_POST["address"] ?? ""));
$status = trim((string)($_POST["status"] ?? ""));

if ($customerId <= 0) jsonError("The selected customer could not be found.");
if ($customerName === "") jsonError("Customer name is required. Please enter a customer name.", "customer_name");
if (!isValidName($customerName, 2, 100)) jsonError("Please enter a valid customer name, e.g. Aakash Gupta.", "customer_name");
if ($email === "") jsonError("Email address is required. Please enter an email such as name@example.com.", "email");
if (!isValidEmail($email, 100)) jsonError("Please enter a valid email address, such as name@example.com.", "email");
if (!isValidPhone($phone)) jsonError("Please enter a valid mobile number, e.g. 9812345678.", "phone");
if (strlen($address) > 255) jsonError("Address is too long. Please enter a shorter address.", "address");
if (!in_array($status, ["Active", "Inactive"], true)) jsonError("Please select a valid customer status.", "status");

$exists = mysqli_prepare($conn, "SELECT customer_id FROM customers WHERE customer_id=? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : "") . " LIMIT 1");
if (!$exists) jsonError("We could not verify the selected customer. Please try again.");
mysqli_stmt_bind_param($exists, "i", $customerId);
mysqli_stmt_execute($exists);
$existsResult = mysqli_stmt_get_result($exists);
if (!$existsResult || mysqli_num_rows($existsResult) === 0) { mysqli_stmt_close($exists); jsonError("This customer no longer exists. Please refresh the page."); }
mysqli_stmt_close($exists);

$stmt = mysqli_prepare($conn, "SELECT customer_id FROM customers WHERE LOWER(email)=LOWER(?) AND customer_id<>? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : "") . " LIMIT 1");
if (!$stmt) jsonError("We could not validate the email address. Please try again.");
mysqli_stmt_bind_param($stmt, "si", $email, $customerId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if ($result && mysqli_num_rows($result) > 0) { mysqli_stmt_close($stmt); jsonError("Another customer with this email already exists.", "email"); }
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($conn, "SELECT customer_id FROM customers WHERE phone=? AND customer_id<>? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : "") . " LIMIT 1");
if (!$stmt) jsonError("We could not validate the mobile number. Please try again.");
mysqli_stmt_bind_param($stmt, "si", $phone, $customerId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if ($result && mysqli_num_rows($result) > 0) { mysqli_stmt_close($stmt); jsonError("Another customer with this mobile number already exists.", "phone"); }
mysqli_stmt_close($stmt);

$hasAddress = columnExists($conn, "customers", "address");
if ($hasAddress) {
    $stmt = mysqli_prepare($conn, "UPDATE customers SET customer_name=?, phone=?, email=?, address=?, status=? WHERE customer_id=? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : ""));
    if ($stmt) mysqli_stmt_bind_param($stmt, "sssssi", $customerName, $phone, $email, $address, $status, $customerId);
} else {
    $stmt = mysqli_prepare($conn, "UPDATE customers SET customer_name=?, phone=?, email=?, status=? WHERE customer_id=? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : ""));
    if ($stmt) mysqli_stmt_bind_param($stmt, "ssssi", $customerName, $phone, $email, $status, $customerId);
}

if (!$stmt || !mysqli_stmt_execute($stmt)) { if ($stmt) mysqli_stmt_close($stmt); jsonError("We could not update this customer. Please check the details and try again."); }
mysqli_stmt_close($stmt);
jsonSuccess("Customer updated successfully.");
?>
