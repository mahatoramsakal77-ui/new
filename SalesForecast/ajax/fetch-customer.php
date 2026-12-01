<?php

include "../includes/db.php";
include "../includes/session.php";

requireLogin();

header("Content-Type: application/json; charset=UTF-8");


// =========================================
// Pagination Settings
// =========================================

$limit = 5;

$page = isset($_GET["page"])
    ? (int) $_GET["page"]
    : 1;

if ($page < 1) {
    $page = 1;
}


// =========================================
// Get Total Customers
// =========================================

$countSql = "
    SELECT COUNT(*) AS total
    FROM customers
    " . (isStaff() ? "WHERE user_id=" . (int)currentUserId() : "") . "
";

$countResult = mysqli_query(
    $conn,
    $countSql
);

if (!$countResult) {

    echo json_encode([
        "success" => false,
        "message" => "Failed to count customers."
    ]);

    exit;
}

$countRow = mysqli_fetch_assoc($countResult);

$total = (int) $countRow["total"];


// =========================================
// Calculate Pagination
// =========================================

$totalPages = max(1, (int) ceil($total / $limit));

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $limit;


// =========================================
// Fetch Customers
// =========================================

$sql = "
    SELECT
        customer_id,
        customer_name,
        phone,
        email,
        status
    FROM customers
    " . (isStaff() ? "WHERE user_id=" . (int)currentUserId() : "") . "
    ORDER BY customer_id DESC
    LIMIT ? OFFSET ?
";

$stmt = mysqli_prepare(
    $conn,
    $sql
);

if (!$stmt) {

    echo json_encode([
        "success" => false,
        "message" => "Database error."
    ]);

    exit;
}


mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $limit,
    $offset
);


mysqli_stmt_execute($stmt);


$result = mysqli_stmt_get_result($stmt);


// =========================================
// Build Table
// =========================================

$table = "";

$serial = $offset + 1;


while ($row = mysqli_fetch_assoc($result)) {

    $customerId = (int) $row["customer_id"];


    $customerName = htmlspecialchars(
        $row["customer_name"] ?? "",
        ENT_QUOTES,
        "UTF-8"
    );


    $email = htmlspecialchars(
        $row["email"] ?? "",
        ENT_QUOTES,
        "UTF-8"
    );


    $phone = htmlspecialchars(
        $row["phone"] ?? "",
        ENT_QUOTES,
        "UTF-8"
    );


    $status = htmlspecialchars(
        $row["status"] ?? "",
        ENT_QUOTES,
        "UTF-8"
    );


    // Status class

    $statusClass = ($status === "Active")
        ? "active"
        : "inactive";


    $table .= "

        <tr>

            <td>
                {$serial}
            </td>

            <td>
                {$customerName}
            </td>

            <td>
                " . ($email !== "" ? $email : "N/A") . "
            </td>

            <td>
                " . ($phone !== "" ? $phone : "N/A") . "
            </td>

            <td>

                <span class=\"status-badge {$statusClass}\">
                    {$status}
                </span>

            </td>

            <td>

                <div class=\"customer-actions\">

                    <button
                        type=\"button\"
                        class=\"customer-action-btn customer-view\"
                        data-id=\"{$customerId}\"
                        title=\"View\"
                    >
                        <i class=\"bi bi-eye\"></i>
                    </button>


                    <button
                        type=\"button\"
                        class=\"customer-action-btn customer-edit\"
                        data-id=\"{$customerId}\"
                        title=\"Edit\"
                    >
                        <i class=\"bi bi-pencil\"></i>
                    </button>


                    <button
                        type=\"button\"
                        class=\"customer-action-btn customer-delete\"
                        data-id=\"{$customerId}\"
                        title=\"Delete\"
                    >
                        <i class=\"bi bi-trash\"></i>
                    </button>

                </div>

            </td>

        </tr>

    ";


    $serial++;
}


// =========================================
// Empty Table
// =========================================

if ($table === "") {

    $table = "

        <tr>

            <td
                colspan=\"6\"
                class=\"text-center\"
            >
                No customers found.
            </td>

        </tr>

    ";
}


// =========================================
// Showing Entries
// =========================================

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


// =========================================
// JSON Response
// =========================================

echo json_encode([

    "success" => true,

    "table" => $table,

    "start" => $start,

    "end" => $end,

    "total" => $total,

    "totalPages" => $totalPages,

    "currentPage" => $page

]);


mysqli_stmt_close($stmt);

?>