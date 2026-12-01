<?php

include "../includes/db.php";
include "../includes/session.php";

requireLogin();

$search = mysqli_real_escape_string($conn, $_GET['search']);

$sql = "SELECT * FROM categories
        WHERE category_name LIKE '%$search%' " . (isStaff() ? "AND user_id = " . (int)currentUserId() . " " : "") . "ORDER BY category_id DESC";

$result = mysqli_query($conn, $sql);

$output = "";

if (mysqli_num_rows($result) > 0) {

    $count = 1;

    while ($row = mysqli_fetch_assoc($result)) {

        $statusClass = ($row['status'] == "Active") ? "active" : "inactive";

        $output .= "

        <tr>

            <td>{$count}</td>

            <td>{$row['category_name']}</td>

            <td>{$row['description']}</td>

            <td>
                <span class='status {$statusClass}'>
                    {$row['status']}
                </span>
            </td>

            <td>

                <div class='action-buttons'>

                    <a href='#'
                       class='action-btn edit'
                       data-id='{$row['category_id']}'>
                        <i class='bi bi-pencil'></i>
                    </a>

                    <a href='#'
                       class='action-btn view'
                       data-id='{$row['category_id']}'>
                        <i class='bi bi-eye'></i>
                    </a>

                    <a href='#'
                       class='action-btn delete'
                       data-id='{$row['category_id']}'>
                        <i class='bi bi-trash'></i>
                    </a>

                </div>

            </td>

        </tr>";

        $count++;
    }
} else {

    $output = "

    <tr>

        <td colspan='5' class='text-center py-4'>
            No Categories Found
        </td>

    </tr>

    ";
}

echo $output;