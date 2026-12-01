<?php
include "../includes/db.php";
include "../includes/session.php";
include "../includes/functions.php";

header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    jsonError("Invalid request. Please try again.");
}

$user_id = (int)($_SESSION['user_id'] ?? 0);
if ($user_id <= 0) jsonError("Your session has expired. Please log in again.");

$full_name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$address = trim($_POST['address'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

if ($full_name === '') jsonError("Please enter your full name.", 'full_name');
if (!isValidName($full_name, 2, 100)) jsonError("Please enter a valid full name, e.g. Aakash Gupta.", 'full_name');
if (!isValidEmail($email, 100)) jsonError("Please enter a valid email address, such as name@example.com.", 'email');
if ($phone !== '' && !isValidPhone($phone)) jsonError("Please enter a valid mobile number, e.g. 9812345678.", 'phone');
if (!isValidText($address, 0, 255)) jsonError("Please shorten the address and try again.", 'address');

if ($password !== '' || $confirm_password !== '') {
    if (strlen($password) < 8) jsonError("Please choose a password with at least 8 characters.", 'password');
    if ($password !== $confirm_password) jsonError("Passwords do not match. Please try again.", 'confirm_password');
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        jsonError("Please choose a stronger password using letters and numbers.", 'password');
    }
}

$stmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE LOWER(email)=LOWER(?) AND user_id<>? LIMIT 1");
if (!$stmt) jsonError("Unable to validate your email right now. Please try again.");
mysqli_stmt_bind_param($stmt, "si", $email, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if ($result && mysqli_num_rows($result) > 0) jsonError("Another account is already using this email. Please use a different email.", 'email');
mysqli_stmt_close($stmt);

$hasPhone = columnExists($conn, 'users', 'phone');
$hasAddress = columnExists($conn, 'users', 'address');

$fields = ["full_name=?", "email=?"];
$types = "ss";
$params = [$full_name, $email];

if ($hasPhone) { $fields[] = "phone=?"; $types .= "s"; $params[] = $phone; }
if ($hasAddress) { $fields[] = "address=?"; $types .= "s"; $params[] = $address; }
if ($password !== '') { $fields[] = "password=?"; $types .= "s"; $params[] = password_hash($password, PASSWORD_DEFAULT); }

$sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE user_id=? LIMIT 1";
$types .= "i";
$params[] = $user_id;

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) jsonError("Unable to update your profile right now. Please try again.");

$refs = [];
$refs[] = $types;
foreach ($params as $k => &$v) $refs[] = &$v;
call_user_func_array([$stmt, 'bind_param'], $refs);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    jsonError("We couldn't save your changes. Please try again.");
}
mysqli_stmt_close($stmt);

jsonSuccess("Your profile has been updated successfully.");
