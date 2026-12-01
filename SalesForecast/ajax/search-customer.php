<?php

include "../includes/db.php";
include "../includes/session.php";

requireLogin();
header("Content-Type: application/json; charset=UTF-8");

/*
=====================================================
Search Customer
=====================================================
*/

$search = isset($_GET['search'])
    ? trim($_GET['search'])
    : '';

$page = isset($_GET['page'])
    ? (int) $_GET['page']
    : 1;


/*
=====================================================
Pagination Settings
=====================================================
*/

$limit = 5;

if ($page < 1) {
    $page = 1;
}


/*
=====================================================
Search Condition
=====================================================
*/

$searchTerm = "%" . $search . "%";


/*
=====================================================
Count Customers
=====================================================
*/

$countSql = "
    SELECT COUNT(*) AS total
    FROM customers
    WHERE
        (customer_name LIKE ?
        OR email LIKE ?
        OR phone LIKE ?
        OR status LIKE ?)
        " . (isStaff() ? "AND user_id=" . (int)currentUserId() : "") . "
";

$countStmt = mysqli_prepare($conn, $countSql);

if (!$countStmt) {
    echo json_encode([
        "success" => false,
        "message" => "Failed to prepare count query"
    ]);

    exit;
}

mysqli_stmt_bind_param(
    $countStmt,
    "ssss",
    $searchTerm,
    $searchTerm,
    $searchTerm,
    $searchTerm
);

mysqli_stmt_execute($countStmt);

$countResult = mysqli_stmt_get_result($countStmt);

$countRow = mysqli_fetch_assoc($countResult);

$total = (int) $countRow['total'];

mysqli_stmt_close($countStmt);


/*
=====================================================
Total Pages
=====================================================
*/

$totalPages = max(1, (int) ceil($total / $limit));


/*
=====================================================
Check Requested Page
=====================================================
*/

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $limit;


/*
=====================================================
Fetch Customers
=====================================================
*/

$sql = "
    SELECT
        customer_id,
        customer_name,
        email,
        phone,
        status,
        created_at
    FROM customers
    WHERE
        (customer_name LIKE ?
        OR email LIKE ?
        OR phone LIKE ?
        OR status LIKE ?)
        " . (isStaff() ? "AND user_id=" . (int)currentUserId() : "") . "
    ORDER BY customer_id DESC
    LIMIT ? OFFSET ?
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    echo json_encode([
        "success" => false,
        "message" => "Failed to prepare customer query"
    ]);

    exit;
}

mysqli_stmt_bind_param(
    $stmt,
    "ssssii",
    $searchTerm,
    $searchTerm,
    $searchTerm,
    $searchTerm,
    $limit,
    $offset
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);


/*
=====================================================
Generate Table HTML
=====================================================
*/

$table = '';

$serial = $offset + 1;

while ($row = mysqli_fetch_assoc($result)) {

    $customerId = (int) $row['customer_id'];

    $customerName = htmlspecialchars(
        $row['customer_name'],
        ENT_QUOTES,
        'UTF-8'
    );

    $email = htmlspecialchars(
        $row['email'] ?? '',
        ENT_QUOTES,
        'UTF-8'
    );

    $phone = htmlspecialchars(
        $row['phone'] ?? '',
        ENT_QUOTES,
        'UTF-8'
    );

    $status = htmlspecialchars(
        $row['status'],
        ENT_QUOTES,
        'UTF-8'
    );


    /*
    =================================================
    Status Class
    =================================================
    */

    $statusClass = strtolower($row['status']) === 'active'
        ? 'active'
        : 'inactive';


    /*
    =================================================
    Table Row
    =================================================
    */

    $table .= '
        <tr>

            <td>' . $serial . '</td>

            <td>' . $customerName . '</td>

            <td>' . $email . '</td>

            <td>' . $phone . '</td>

            <td>
                <span class="status ' . $statusClass . '">
                    ' . $status . '
                </span>
            </td>

            <td>

                <div class="action-buttons">

                    <a
                        href="#"
                        class="action-btn customer-view"
                        data-id="' . $customerId . '"
                        title="View"
                    >
                        <i class="bi bi-eye"></i>
                    </a>

                    <a
                        href="#"
                        class="action-btn customer-edit"
                        data-id="' . $customerId . '"
                        title="Edit"
                    >
                        <i class="bi bi-pencil-square"></i>
                    </a>

                    <a
                        href="#"
                        class="action-btn customer-delete"
                        data-id="' . $customerId . '"
                        title="Delete"
                    >
                        <i class="bi bi-trash"></i>
                    </a>

                </div>

            </td>

        </tr>
    ';

    $serial++;
}

mysqli_stmt_close($stmt);


/*
=====================================================
Start / End Entries
=====================================================
*/

if ($total > 0) {

    $start = $offset + 1;

    $end = min(
        $offset + $limit,
        $total
    );

} else {

    $start = 0;
    $end = 0;
}


/*
=====================================================
JSON Response
=====================================================
*/

echo json_encode([

    "success" => true,

    "table" => $table,

    "start" => $start,

    "end" => $end,

    "total" => $total,

    "totalPages" => $totalPages,

    "currentPage" => $page

]);

?>