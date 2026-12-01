<?php
include "../includes/db.php";
include "../includes/session.php";

requireLogin();
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST") jsonError("This action is not available.");
$id = (int)($_POST["id"] ?? 0);
if ($id <= 0) jsonError("Please select a valid customer.");

$stmt = mysqli_prepare($conn, "SELECT customer_id, customer_name FROM customers WHERE customer_id=? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : "") . " LIMIT 1");
if (!$stmt) jsonError("We could not find this customer. Please try again.");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if (!$result || mysqli_num_rows($result) === 0) { mysqli_stmt_close($stmt); jsonError("This customer no longer exists. Please refresh the page."); }
$customer = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM sales WHERE customer_id=? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : ""));
if (!$stmt) jsonError("We could not check this customer's sales history.");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$inUseCount = $result ? (int)(mysqli_fetch_assoc($result)["c"] ?? 0) : 0;
mysqli_stmt_close($stmt);

if ($inUseCount > 0) jsonError("This customer has existing sales, so they cannot be deleted. Set the customer to Inactive instead.");

$stmt = mysqli_prepare($conn, "DELETE FROM customers WHERE customer_id=? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : ""));
if (!$stmt) jsonError("We could not delete this customer. Please try again.");
mysqli_stmt_bind_param($stmt, "i", $id);
if (!mysqli_stmt_execute($stmt)) { mysqli_stmt_close($stmt); jsonError("We could not delete this customer. Please try again."); }
mysqli_stmt_close($stmt);
jsonSuccess("Customer deleted successfully.");
?>
