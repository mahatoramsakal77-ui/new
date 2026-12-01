<?php

include "../includes/db.php";
include "../includes/session.php";

requireLogin();

$limit = 5;

$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;

if ($page < 1) {
    $page = 1;
}

$start = ($page - 1) * $limit;


// ================================
// Total Products
// ================================

$countSql = "
    SELECT COUNT(product_id) AS total
    FROM products
    " . (isStaff() ? "WHERE user_id=" . (int)currentUserId() : "") . "
";

$countResult = mysqli_query($conn, $countSql);

$countRow = mysqli_fetch_assoc($countResult);

$totalRecords = (int) $countRow['total'];

$totalPages = $totalRecords > 0 ? (int) ceil($totalRecords / $limit) : 0;

if ($totalPages > 0 && $page > $totalPages) {
    $page = $totalPages;
    $start = ($page - 1) * $limit;
}


// ================================
// Fetch Products
// ================================

$sql = "
    SELECT
        p.product_id,
        p.product_name,
        p.selling_price,
        p.stock,
        p.status,
        c.category_name
    FROM products p
    LEFT JOIN categories c
        ON p.category_id = c.category_id
    " . (isStaff() ? "WHERE p.user_id=" . (int)currentUserId() : "") . "
    ORDER BY p.product_id ASC
    LIMIT $start, $limit
";

$result = mysqli_query($conn, $sql);

$output = "";


// ================================
// Table Data
// ================================

if (mysqli_num_rows($result) > 0) {

    // Display serial number
    $serialNumber = $start + 1;

    while ($row = mysqli_fetch_assoc($result)) {

        $statusClass = strtolower((string)$row['status']);
        $productName = htmlspecialchars((string)$row['product_name'], ENT_QUOTES, 'UTF-8');
        $categoryName = htmlspecialchars((string)($row['category_name'] ?? 'N/A'), ENT_QUOTES, 'UTF-8');
        $priceDisplay = htmlspecialchars(formatCurrency((float)$row['selling_price']), ENT_QUOTES, 'UTF-8');
        $stockDisplay = htmlspecialchars((string)$row['stock'], ENT_QUOTES, 'UTF-8');
        $statusDisplay = htmlspecialchars((string)$row['status'], ENT_QUOTES, 'UTF-8');

        $output .= "

        <tr>

            <td>
                {$serialNumber}
            </td>

            <td>
                {$productName}
            </td>

            <td>
                {$categoryName}
            </td>

            <td>
                {$priceDisplay}
            </td>

            <td>
                {$stockDisplay}
            </td>

            <td>

                <span class='status {$statusClass}'>
                    {$statusDisplay}
                </span>

            </td>

            <td>

                <div class='action-buttons'>

                    <a href='#'
                       class='action-btn product-view'
                       data-id='{$row['product_id']}'
                       title='View'>

                        <i class='bi bi-eye'></i>

                    </a>


                    <a href='#'
                       class='action-btn product-edit'
                       data-id='{$row['product_id']}'
                       title='Edit'>

                        <i class='bi bi-pencil'></i>

                    </a>


                    <a href='#'
                       class='action-btn product-delete'
                       data-id='{$row['product_id']}'
                       title='Delete'>

                        <i class='bi bi-trash'></i>

                    </a>

                </div>

            </td>

        </tr>

        ";

        // Increase display number only
        $serialNumber++;
    }

} else {

    $output = "

    <tr>

        <td colspan='7'
            style='text-align:center; padding:30px;'>

            No products found.

        </td>

    </tr>

    ";
}


// ================================
// JSON Response
// ================================

echo json_encode([

    "table" => $output,

    "start" => $totalRecords > 0
        ? $start + 1
        : 0,

    "end" => min(
        $start + $limit,
        $totalRecords
    ),

    "total" => $totalRecords,

    "totalPages" => $totalPages

]);

?>