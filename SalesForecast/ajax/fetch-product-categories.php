<?php

include "../includes/db.php";
include "../includes/session.php";

requireLogin();

$sql = "SELECT category_id, category_name
        FROM categories
        WHERE status = 'Active' " . (isStaff() ? "AND user_id=" . (int)currentUserId() . " " : "") . "
        ORDER BY category_name ASC";

$result = mysqli_query($conn, $sql);

$output = '<option value="">Select category</option>';

if ($result && mysqli_num_rows($result) > 0) {

    while ($row = mysqli_fetch_assoc($result)) {

        $output .= '<option value="' . $row['category_id'] . '">'
                 . htmlspecialchars($row['category_name'])
                 . '</option>';

    }

}

echo $output;