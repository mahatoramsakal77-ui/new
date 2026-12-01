<?php

include "../includes/db.php";
include "../includes/session.php";

requireLogin();

$sql = "
    SELECT customer_id, customer_name
    FROM customers
    WHERE status = 'Active' " . (isStaff() ? "AND user_id=" . (int)currentUserId() . " " : "") . "
    ORDER BY customer_name ASC
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    echo '<option value="">Unable to load customers</option>';
    exit;
}

while ($row = mysqli_fetch_assoc($result)) {

    echo '<option value="' . $row['customer_id'] . '">'
        . htmlspecialchars($row['customer_name'])
        . '</option>';
}
?>