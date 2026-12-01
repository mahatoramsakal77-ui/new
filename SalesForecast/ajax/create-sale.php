<?php

include "../includes/db.php";
include "../includes/session.php";

header("Content-Type: application/json");


// =====================================================
// CHECK REQUEST
// =====================================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    echo json_encode([
        "status" => "error",
        "message" => "Invalid request."
    ]);

    exit;
}


// =====================================================
// RECEIVE SALE DATA
// =====================================================

$customer_id = isset($_POST["customer_id"]) ? (int) $_POST["customer_id"] : 0;
$sale_date = isset($_POST["sale_date"]) ? trim($_POST["sale_date"]) : "";
$payment_method = isset($_POST["payment_method"]) ? trim($_POST["payment_method"]) : "";
$payment_status = isset($_POST["payment_status"]) ? trim($_POST["payment_status"]) : "Paid";
$discountRaw = isset($_POST["discount"]) ? trim((string)$_POST["discount"]) : "0";
$taxRaw = isset($_POST["tax"]) ? trim((string)$_POST["tax"]) : "0";
$discount = isValidMoney($discountRaw, true) ? (float)$discountRaw : -1;
$tax = isValidMoney($taxRaw, true) ? (float)$taxRaw : -1;

$product_ids = $_POST["product_id"] ?? [];
$quantities = $_POST["quantity"] ?? [];


// =====================================================
// STRICT VALIDATION
// =====================================================

if ($customer_id <= 0) {
    echo json_encode(["status" => "error", "field" => "customer_id", "message" => "Please select a customer."]);
    exit;
}

$customerCheck = mysqli_query($conn, "SELECT customer_id FROM customers WHERE customer_id = $customer_id AND status = 'Active' " . (isStaff() ? "AND user_id=" . (int)currentUserId() : ""));
if (!$customerCheck || mysqli_num_rows($customerCheck) == 0) {
    echo json_encode(["status" => "error", "field" => "customer_id", "message" => "The selected customer does not exist or is inactive."]);
    exit;
}

if ($sale_date === "") {
    echo json_encode(["status" => "error", "field" => "sale_date", "message" => "Sale date is required."]);
    exit;
}

$dateObj = DateTimeImmutable::createFromFormat('!Y-m-d', $sale_date, new DateTimeZone(DEFAULT_TIMEZONE));
$dateErrors = DateTimeImmutable::getLastErrors();
if ($dateObj === false || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)) || $dateObj->format('Y-m-d') !== $sale_date) {
    echo json_encode(["status" => "error", "field" => "sale_date", "message" => "Please enter a valid sale date."]);
    exit;
}

// Use the application's configured timezone, not the web-server/browser timezone.
// This prevents a valid 'today' sale from being rejected around midnight or when
// the browser and PHP server are using different timezones.
$todayAppDate = (new DateTimeImmutable('now', new DateTimeZone(DEFAULT_TIMEZONE)))->format('Y-m-d');
if ($sale_date > $todayAppDate) {
    echo json_encode(["status" => "error", "field" => "sale_date", "message" => "Sale date cannot be in the future. Please select today or an earlier date."]);
    exit;
}

if (empty($product_ids)) {
    echo json_encode(["status" => "error", "message" => "Please add at least one product to the sale."]);
    exit;
}

if (!in_array($payment_method, ["Cash", "UPI", "Card"])) {
    echo json_encode(["status" => "error", "field" => "payment_method", "message" => "Please select a valid payment method."]);
    exit;
}

if (!in_array($payment_status, ["Paid", "Pending", "Partial"])) {
    echo json_encode(["status" => "error", "field" => "payment_status", "message" => "Please select a valid payment status."]);
    exit;
}

if (count($product_ids) !== count($quantities)) {
    echo json_encode(["status" => "error", "message" => "Product and quantity data doesn't match. Please refresh and try again."]);
    exit;
}

if ($discount < 0) {
    echo json_encode(["status" => "error", "field" => "discount", "message" => "Please enter a valid discount amount."]);
    exit;
}

if ($tax < 0) {
    echo json_encode(["status" => "error", "field" => "tax", "message" => "Please enter a valid tax amount."]);
    exit;
}


// =====================================================
// VALIDATE PRODUCTS, STOCK & CALCULATE SUBTOTAL
// =====================================================

$subtotal = 0;
$sale_items = [];
$mergedQuantities = []; // aggregate quantity per product in case of duplicates

$productStmt = mysqli_prepare($conn, "SELECT product_name, selling_price, stock, status FROM products WHERE product_id = ? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : "") . " LIMIT 1");

if (!$productStmt) {
    error_log("SalesForecast product verification prepare failed: " . mysqli_error($conn));
    echo json_encode(["status" => "error", "message" => "Unable to verify products right now. Please try again."]);
    exit;
}

// Bind result variables BEFORE execute. Some PHP/XAMPP builds are strict about
// result binding order; binding after execute can cause the sale request to fail.
$productName = $sellingPrice = $stock = $productStatus = null;
if (!mysqli_stmt_bind_result($productStmt, $productName, $sellingPrice, $stock, $productStatus)) {
    error_log("SalesForecast product result binding failed: " . mysqli_stmt_error($productStmt));
    mysqli_stmt_close($productStmt);
    echo json_encode(["status" => "error", "message" => "Unable to verify products right now. Please try again."]);
    exit;
}

foreach ($product_ids as $index => $product_id) {

    $product_id = (int) $product_id;
    $quantityRaw = trim((string)($quantities[$index] ?? ""));
    if (!preg_match("/^\d+$/", $quantityRaw)) {
        echo json_encode(["status" => "error", "message" => "Please enter a whole-number quantity for every product."]);
        exit;
    }
    $quantity = (int) $quantityRaw;

    if ($product_id <= 0) {
        echo json_encode(["status" => "error", "message" => "One of the selected products is invalid. Please remove and re-add it."]);
        exit;
    }

    if ($quantity < 1) {
        echo json_encode(["status" => "error", "message" => "Please enter a valid quantity for every product."]);
        exit;
    }

    $mergedQuantities[$product_id] = ($mergedQuantities[$product_id] ?? 0) + $quantity;
}

foreach ($mergedQuantities as $product_id => $quantity) {

    if (!mysqli_stmt_bind_param($productStmt, "i", $product_id)) {
        echo json_encode(["status" => "error", "message" => "Unable to verify the selected product. Please try again."]);
        exit;
    }

    if (!mysqli_stmt_execute($productStmt)) {
        $dbError = mysqli_stmt_error($productStmt);
        error_log("SalesForecast product availability error: " . $dbError);
        echo json_encode(["status" => "error", "message" => "Unable to check product availability. Please try again."]);
        exit;
    }

    // Avoid mysqli_stmt_get_result() so this works on XAMPP builds without mysqlnd.
    if (!mysqli_stmt_store_result($productStmt)) {
        echo json_encode(["status" => "error", "message" => "Unable to read product availability. Please try again."]);
        exit;
    }

    if (mysqli_stmt_num_rows($productStmt) === 0) {
        mysqli_stmt_free_result($productStmt);
        echo json_encode(["status" => "error", "message" => "One of the selected products could not be found. It may have been removed."]);
        exit;
    }

    mysqli_stmt_fetch($productStmt);

    $product = [
        "product_name" => $productName,
        "selling_price" => $sellingPrice,
        "stock" => $stock,
        "status" => $productStatus
    ];
    mysqli_stmt_free_result($productStmt);
    // Reset bound values so a failed/empty next execution can never reuse stale data.
    $productName = $sellingPrice = $stock = $productStatus = null;

    if ($product["status"] !== "Active") {
        echo json_encode(["status" => "error", "message" => "\"{$product['product_name']}\" is currently inactive and can't be sold."]);
        exit;
    }

    if ((int) $product["stock"] < $quantity) {
        echo json_encode([
            "status" => "error",
            "message" => "Not enough stock for \"{$product['product_name']}\". Only {$product['stock']} unit(s) available, but {$quantity} requested."
        ]);
        exit;
    }

    $unit_price = (float) $product["selling_price"];
    $item_subtotal = $unit_price * $quantity;
    $subtotal += $item_subtotal;

    $sale_items[] = [
        "product_id" => $product_id,
        "quantity" => $quantity,
        "unit_price" => $unit_price,
        "subtotal" => $item_subtotal
    ];
}

if ($discount > $subtotal) {
    echo json_encode(["status" => "error", "field" => "discount", "message" => "Discount cannot be greater than the subtotal."]);
    exit;
}


// =====================================================
// GRAND TOTAL
// =====================================================

$grand_total = $subtotal - $discount + $tax;

if ($grand_total < 0) {
    $grand_total = 0;
}


// =====================================================
// START DATABASE TRANSACTION
// =====================================================

mysqli_begin_transaction($conn);

try {

    // =================================================
    // GENERATE UNIQUE INVOICE ID
    // =================================================

    $invoice_id = generateInvoiceNo($conn);

    // =================================================
    // INSERT SALE
    // =================================================

    $saleSql = "
        INSERT INTO sales
        (invoice_no, user_id, customer_id, sale_date, subtotal, discount, tax, grand_total, payment_method, payment_status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

    $saleStmt = mysqli_prepare($conn, $saleSql);

    if (!$saleStmt) {
        throw new Exception("Unable to prepare sale query.");
    }

    $user_id = (int)($_SESSION['user_id'] ?? 0);
    if ($user_id <= 0) {
        throw new Exception("Your session has expired. Please log in again.");
    }

    mysqli_stmt_bind_param(
        $saleStmt,
        "siisddddss",
        $invoice_id,
        $user_id,
        $customer_id,
        $sale_date,
        $subtotal,
        $discount,
        $tax,
        $grand_total,
        $payment_method,
        $payment_status
    );

    if (!mysqli_stmt_execute($saleStmt)) {
        $dbError = mysqli_stmt_error($saleStmt);
        throw new Exception($dbError !== "" ? "Sale could not be created: " . $dbError : "Sale could not be created. Please check the selected customer, products, and payment details.");
    }

    $sale_id = mysqli_insert_id($conn);

    if ($sale_id <= 0) {
        throw new Exception("Sale ID could not be generated.");
    }

    // =================================================
    // INSERT SALE ITEMS + DEDUCT STOCK
    // =================================================

    $itemSql = "INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)";
    $itemStmt = mysqli_prepare($conn, $itemSql);

    $stockSql = "UPDATE products SET stock = stock - ? WHERE product_id = ? AND stock >= ?";
    $stockStmt = mysqli_prepare($conn, $stockSql);

    if (!$itemStmt || !$stockStmt) {
        throw new Exception("Unable to prepare sale item query.");
    }

    foreach ($sale_items as $item) {

        $item_product_id = $item["product_id"];
        $item_quantity = $item["quantity"];
        $item_unit_price = $item["unit_price"];
        $item_subtotal = $item["subtotal"];

        mysqli_stmt_bind_param($itemStmt, "iiidd", $sale_id, $item_product_id, $item_quantity, $item_unit_price, $item_subtotal);

        if (!mysqli_stmt_execute($itemStmt)) {
            $dbError = mysqli_stmt_error($itemStmt);
            throw new Exception($dbError !== "" ? "Sale item could not be saved: " . $dbError : "One of the sale items could not be saved.");
        }

        // Deduct stock (guarded by stock >= quantity to avoid negative stock in a race condition)
        mysqli_stmt_bind_param($stockStmt, "iii", $item_quantity, $item_product_id, $item_quantity);

        if (!mysqli_stmt_execute($stockStmt)) {
            $dbError = mysqli_stmt_error($stockStmt);
            throw new Exception($dbError !== "" ? "Stock could not be updated: " . $dbError : "Stock could not be updated. Please try again.");
        }

        if (mysqli_stmt_affected_rows($stockStmt) === 0) {
            throw new Exception("Stock changed while processing this sale. Please refresh the page and try again.");
        }
    }

    // =================================================
    // COMMIT TRANSACTION
    // =================================================

    mysqli_commit($conn);

    echo json_encode([
        "status" => "success",
        "message" => "Sale \"$invoice_id\" was created successfully.",
        "invoice_id" => $invoice_id,
        "sale_id" => $sale_id
    ]);

} catch (Throwable $e) {

    mysqli_rollback($conn);
    error_log("SalesForecast create-sale error: " . $e->getMessage());

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage() !== ""
            ? $e->getMessage()
            : "Sale could not be created. Please try again."
    ], JSON_UNESCAPED_UNICODE);
}

?>
