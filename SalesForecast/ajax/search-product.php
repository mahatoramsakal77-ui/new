<?php

include "../includes/db.php";
include "../includes/session.php";

requireLogin();

$limit = 5;

$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;

if ($page < 1) {
    $page = 1;
}

$search = isset($_GET['search'])
    ? trim($_GET['search'])
    : "";

$start = ($page - 1) * $limit;


// =====================================================
// Search Value
// =====================================================

$searchValue = "%" . $search . "%";


// =====================================================
// Count Search Results
// =====================================================

$countSql = "
    SELECT COUNT(p.product_id) AS total
    FROM products p
    LEFT JOIN categories c
        ON p.category_id = c.category_id
    WHERE (p.product_name LIKE ?
       OR c.category_name LIKE ?)
       " . (isStaff() ? "AND p.user_id=" . (int)currentUserId() : "") . "
";

$countStmt = mysqli_prepare($conn, $countSql);

if (!$countStmt) {
    echo json_encode([
        "success" => false,
        "message" => "Count query failed."
    ]);
    exit;
}

mysqli_stmt_bind_param(
    $countStmt,
    "ss",
    $searchValue,
    $searchValue
);

mysqli_stmt_execute($countStmt);

$countResult = mysqli_stmt_get_result($countStmt);

$countRow = mysqli_fetch_assoc($countResult);

$totalRecords = (int) $countRow['total'];

$totalPages = $totalRecords > 0 ? (int) ceil($totalRecords / $limit) : 0;

if ($totalPages > 0 && $page > $totalPages) {
    $page = $totalPages;
    $start = ($page - 1) * $limit;
}


// =====================================================
// Fetch Search Products
// =====================================================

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
    WHERE (p.product_name LIKE ?
       OR c.category_name LIKE ?)
       " . (isStaff() ? "AND p.user_id=" . (int)currentUserId() : "") . "
    ORDER BY p.product_id ASC
    LIMIT ?, ?
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    echo json_encode([
        "success" => false,
        "message" => "Product query failed."
    ]);
    exit;
}

mysqli_stmt_bind_param(
    $stmt,
    "ssii",
    $searchValue,
    $searchValue,
    $start,
    $limit
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$output = "";


// =====================================================
// Table Data
// =====================================================

if (mysqli_num_rows($result) > 0) {

    // IMPORTANT:
    // Display position number, NOT product_id
    $serialNumber = $start + 1;

    while ($row = mysqli_fetch_assoc($result)) {

        $statusClass = strtolower((string)$row['status']);
        $productName = htmlspecialchars((string)$row['product_name'], ENT_QUOTES, 'UTF-8');
        $categoryName = htmlspecialchars((string)($row['category_name'] ?? 'N/A'), ENT_QUOTES, 'UTF-8');
        $priceDisplay = htmlspecialchars((string)$row['selling_price'], ENT_QUOTES, 'UTF-8');
        $stockDisplay = htmlspecialchars((string)$row['stock'], ENT_QUOTES, 'UTF-8');
        $statusDisplay = htmlspecialchars((string)$row['status'], ENT_QUOTES, 'UTF-8');

        $categoryName = $row['category_name'] ?? 'N/A';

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
                Rs. {$priceDisplay}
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

                    <!-- View -->

                    <a href='#'
                       class='action-btn product-view'
                       data-id='{$row['product_id']}'
                       title='View'>

                        <i class='bi bi-eye'></i>

                    </a>


                    <!-- Edit -->

                    <a href='#'
                       class='action-btn product-edit'
                       data-id='{$row['product_id']}'
                       title='Edit'>

                        <i class='bi bi-pencil'></i>

                    </a>


                    <!-- Delete -->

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

        // Increase display number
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


// =====================================================
// JSON Response
// =====================================================

echo json_encode([

    "success" => true,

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