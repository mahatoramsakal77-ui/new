<?php
include "../includes/db.php";
include "../includes/session.php";

requireLogin();
header("Content-Type: application/json; charset=utf-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request."]);
    exit;
}

$sale_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
if (!$sale_id) {
    echo json_encode(["status" => "error", "message" => "Please select a valid sale."]);
    exit;
}

mysqli_begin_transaction($conn);
try {
    $stmt = mysqli_prepare($conn, "SELECT sale_id, invoice_no FROM sales WHERE sale_id = ? " . (isStaff() ? "AND user_id=" . (int)currentUserId() : "") . " FOR UPDATE");
    if (!$stmt) throw new Exception("Unable to verify the sale right now. Please try again.");
    mysqli_stmt_bind_param($stmt, "i", $sale_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $sale = $result ? mysqli_fetch_assoc($result) : null;
    if (!$sale) throw new Exception("This sale could not be found. It may have already been deleted.");

    $itemStmt = mysqli_prepare($conn, "SELECT product_id, quantity FROM sale_items WHERE sale_id = ?");
    if (!$itemStmt) throw new Exception("Unable to read sale items.");
    mysqli_stmt_bind_param($itemStmt, "i", $sale_id);
    mysqli_stmt_execute($itemStmt);
    $items = mysqli_stmt_get_result($itemStmt);

    $stockStmt = mysqli_prepare($conn, "UPDATE products SET stock = stock + ? WHERE product_id = ?");
    if (!$stockStmt) throw new Exception("Unable to restore product stock.");
    while ($item = mysqli_fetch_assoc($items)) {
        $qty = (int)$item['quantity'];
        $pid = (int)$item['product_id'];
        if ($qty < 1 || $pid < 1) throw new Exception("Invalid sale item data was found.");
        mysqli_stmt_bind_param($stockStmt, "ii", $qty, $pid);
        if (!mysqli_stmt_execute($stockStmt)) throw new Exception("Unable to restore product stock.");
    }

    $delItems = mysqli_prepare($conn, "DELETE FROM sale_items WHERE sale_id = ?");
    if (!$delItems) throw new Exception("Unable to remove sale items.");
    mysqli_stmt_bind_param($delItems, "i", $sale_id);
    if (!mysqli_stmt_execute($delItems)) throw new Exception("Unable to remove sale items.");

    $delSale = mysqli_prepare($conn, "DELETE FROM sales WHERE sale_id = ?");
    if (!$delSale) throw new Exception("Unable to remove the sale.");
    mysqli_stmt_bind_param($delSale, "i", $sale_id);
    if (!mysqli_stmt_execute($delSale) || mysqli_stmt_affected_rows($delSale) !== 1) throw new Exception("The sale could not be deleted.");

    mysqli_commit($conn);
    echo json_encode(["status" => "success", "message" => 'Sale "' . $sale['invoice_no'] . '" was deleted and the product stock was restored.']);
} catch (Throwable $e) {
    mysqli_rollback($conn);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
