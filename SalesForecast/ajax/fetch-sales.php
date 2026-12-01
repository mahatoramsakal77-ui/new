<?php

include "../includes/db.php";
include "../includes/session.php";

requireLogin();

header("Content-Type: application/json");


// =====================================================
// Pagination
// =====================================================

$limit = 5;

$page = isset($_GET["page"])
    ? (int) $_GET["page"]
    : 1;

if ($page < 1) {
    $page = 1;
}

$start = ($page - 1) * $limit;


// =====================================================
// Total Sales
// =====================================================

$countSql = "
    SELECT COUNT(s.sale_id) AS total
    FROM sales s
    " . (isStaff() ? "WHERE s.user_id=" . (int)currentUserId() : "") . "
";

$countResult = mysqli_query($conn, $countSql);

if (!$countResult) {

    echo json_encode([
        "table" => "",
        "start" => 0,
        "end" => 0,
        "total" => 0,
        "totalPages" => 0,
        "error" => mysqli_error($conn)
    ]);

    exit;
}

$countRow = mysqli_fetch_assoc($countResult);

$totalRecords = (int) $countRow["total"];

$totalPages = $totalRecords > 0
    ? (int) ceil($totalRecords / $limit)
    : 0;


// =====================================================
// Fetch Sales
// =====================================================

$sql = "
    SELECT
        s.sale_id,
        s.invoice_no,
        s.customer_id,
        s.grand_total,
        s.payment_method,
        s.payment_status,
        s.sale_date,
        c.customer_name

    FROM sales s

    LEFT JOIN customers c
        ON s.customer_id = c.customer_id
    " . (isStaff() ? "WHERE s.user_id=" . (int)currentUserId() : "") . "
    ORDER BY s.sale_id DESC

    LIMIT $start, $limit
";

$result = mysqli_query($conn, $sql);

if (!$result) {

    echo json_encode([
        "table" => "",
        "start" => 0,
        "end" => 0,
        "total" => $totalRecords,
        "totalPages" => $totalPages,
        "error" => mysqli_error($conn)
    ]);

    exit;
}


$output = "";


// =====================================================
// Sales Table
// =====================================================

if (mysqli_num_rows($result) > 0) {

    while ($row = mysqli_fetch_assoc($result)) {

        // ---------------------------------------------
        // Invoice
        // ---------------------------------------------

        $invoiceNo = htmlspecialchars(
            $row["invoice_no"] ?? "N/A",
            ENT_QUOTES,
            "UTF-8"
        );


        // ---------------------------------------------
        // Customer
        // ---------------------------------------------

        $customerName = htmlspecialchars(
            $row["customer_name"] ?? "N/A",
            ENT_QUOTES,
            "UTF-8"
        );


        // ---------------------------------------------
        // Payment Method
        // ---------------------------------------------

        $paymentMethod = htmlspecialchars(
            $row["payment_method"] ?? "N/A",
            ENT_QUOTES,
            "UTF-8"
        );


        // ---------------------------------------------
        // Payment Status
        // ---------------------------------------------

        $paymentStatus = htmlspecialchars(
            $row["payment_status"] ?? "N/A",
            ENT_QUOTES,
            "UTF-8"
        );


        // ---------------------------------------------
        // Grand Total
        // ---------------------------------------------

        $grandTotal = number_format(
            (float) $row["grand_total"],
            2
        );


        // ---------------------------------------------
        // Sale Date
        // ---------------------------------------------

        $saleDate = !empty($row["sale_date"])
            ? date(
                "d M, Y",
                strtotime($row["sale_date"])
            )
            : "N/A";


        // ---------------------------------------------
        // Status Class
        // ---------------------------------------------

        $statusClass = strtolower(
            str_replace(
                " ",
                "-",
                $row["payment_status"] ?? ""
            )
        );


        // ---------------------------------------------
        // Sale ID
        // ---------------------------------------------

        $saleId = (int) $row["sale_id"];


        // ---------------------------------------------
        // Table Row
        // ---------------------------------------------

        $output .= "

        <tr>

            <td style='white-space: nowrap;'>
                {$invoiceNo}
            </td>

            <td>
                {$customerName}
            </td>

            <td style='white-space: nowrap;'>
                {$saleDate}
            </td>

            <td>
                Rs. {$grandTotal}
            </td>

            <td>
                {$paymentMethod}
            </td>

            <td>

                <span class='status {$statusClass}'>
                    {$paymentStatus}
                </span>

            </td>

            <td>

                <div class='action-buttons'>

                    <a
                        href='#'
                        class='action-btn sale-view'
                        data-id='{$saleId}'
                        title='View'
                    >
                        <i class='bi bi-eye'></i>
                    </a>


                    <a
                        href='#'
                        class='action-btn sale-delete'
                        data-id='{$saleId}'
                        title='Delete'
                    >
                        <i class='bi bi-trash'></i>
                    </a>

                </div>

            </td>

        </tr>

        ";
    }

} else {

    $output = "

    <tr>

        <td
            colspan='7'
            style='text-align:center; padding:30px;'
        >
            No sales found.
        </td>

    </tr>

    ";
}


// =====================================================
// JSON Response
// =====================================================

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