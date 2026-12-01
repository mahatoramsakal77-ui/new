<?php
include "../includes/db.php";
include "../includes/session.php";

requireLogin();
header("Content-Type: application/json; charset=UTF-8");

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(["status"=>"error","message"=>"Please select a valid category."]);
    exit;
}

$result = mysqli_query($conn, "SELECT category_id, category_name, description, status, created_at FROM categories WHERE category_id=$id" . (isStaff() ? " AND user_id=" . (int)currentUserId() : "") . " LIMIT 1");
if (!$result || mysqli_num_rows($result) === 0) {
    echo json_encode(["status"=>"error","message"=>"This category could not be found. Please refresh the page and try again."]);
    exit;
}

$row = mysqli_fetch_assoc($result);
$row['status'] = $row['status'] ?? 'Inactive';
$row['created_at'] = !empty($row['created_at']) ? date("Y-m-d h:i A", strtotime($row['created_at'])) : 'N/A';
$row['status_code'] = 'success';
echo json_encode($row);
?>
