<?php

include "../includes/db.php";
include "../includes/session.php";

requireLogin();

$sql = "
    SELECT
        product_id,
        product_name,
        selling_price,
        stock
    FROM products
    WHERE status = 'Active' " . (isStaff() ? "AND user_id=" . (int)currentUserId() . " " : "") . "
    ORDER BY product_id ASC
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    echo "error";
    exit;
}

$output = "";

while ($row = mysqli_fetch_assoc($result)) {

    $productId = (int) $row['product_id'];
    $productName = htmlspecialchars(
        $row['product_name'],
        ENT_QUOTES,
        'UTF-8'
    );

    $output .= "
        <option
            value='{$productId}'
            data-price='{$row['selling_price']}'
            data-stock='{$row['stock']}'
        >
            {$productName}
        </option>
    ";
}

echo $output;

?>