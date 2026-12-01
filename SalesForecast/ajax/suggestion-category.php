<?php

include "../includes/db.php";
include "../includes/session.php";

requireLogin();

header("Content-Type: application/json");

$term = isset($_GET['term']) ? mysqli_real_escape_string($conn, trim($_GET['term'])) : "";

$sql = "SELECT category_id, category_name FROM categories WHERE status = 'Active'" . (isStaff() ? " AND user_id=" . (int)currentUserId() : "");

if ($term !== "") {
    $sql .= " AND category_name LIKE '%$term%'";
}

$sql .= " ORDER BY category_name ASC LIMIT 10";

$result = mysqli_query($conn, $sql);

$suggestions = [];

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $suggestions[] = [
            "id"   => (int) $row['category_id'],
            "name" => $row['category_name']
        ];
    }
}

echo json_encode($suggestions);

?>
