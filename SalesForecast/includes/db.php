<?php

// Keep database failures controllable so PHP 8+ mysqli does not throw an uncaught exception.
mysqli_report(MYSQLI_REPORT_OFF);

$host = "127.0.0.1";
$username = "root";
$password = "";
$database = "sales_forecasting_system";
$port = 3307;

$conn = mysqli_connect($host, $username, $password, $database, $port);

if (!$conn) {
    error_log("SalesForecast DB connection failed: " . mysqli_connect_error());
    http_response_code(503);
    $accept = $_SERVER["HTTP_ACCEPT"] ?? "";
    if (stripos($accept, "application/json") !== false || basename($_SERVER["SCRIPT_NAME"] ?? "") === "" || stripos($_SERVER["REQUEST_URI"] ?? "", "/ajax/") !== false) {
        header("Content-Type: application/json; charset=UTF-8");
        echo json_encode(["status" => "error", "message" => "The database is temporarily unavailable. Please try again in a moment."], JSON_UNESCAPED_UNICODE);
    } else {
        echo "<div style=\"font-family:Arial,sans-serif;max-width:680px;margin:80px auto;padding:28px;border:1px solid #e5e7eb;border-radius:14px;background:#fff;box-shadow:0 8px 30px rgba(0,0,0,.06)\"><h2 style=\"margin:0 0 10px;color:#111827\">Temporarily unavailable</h2><p style=\"margin:0;color:#4b5563\">We could not connect to the database right now. Please start MySQL in XAMPP and try again.</p></div>";
    }
    exit;
}

mysqli_set_charset($conn, "utf8");

// Add per-user ownership to existing sales data. This is a COLUMN on the
// existing sales entity, not a new table/entity. Existing sales are assigned
// to the first Admin so nothing disappears from the Admin Panel.
$ownershipCheck = mysqli_query($conn, "SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sales' AND COLUMN_NAME = 'user_id'");
if ($ownershipCheck) {
    $hasSalesOwner = (int)(mysqli_fetch_assoc($ownershipCheck)['c'] ?? 0) > 0;
    if (!$hasSalesOwner) {
        @mysqli_query($conn, "ALTER TABLE sales ADD COLUMN user_id INT(11) NULL AFTER sale_id");
        @mysqli_query($conn, "ALTER TABLE sales ADD INDEX idx_sales_user_id (user_id)");
    }
    // Keep legacy sales visible to Admin, but do not expose them to new Staff
    // accounts. If an Admin exists, legacy rows belong to that Admin.
    $hasSalesOwner = $hasSalesOwner || (bool)mysqli_query($conn, "SELECT user_id FROM sales LIMIT 1");
    if ($hasSalesOwner) {
        @mysqli_query($conn, "UPDATE sales SET user_id = (SELECT MIN(user_id) FROM users WHERE role = 'Admin') WHERE user_id IS NULL AND EXISTS (SELECT 1 FROM users WHERE role = 'Admin')");
    }
}


// Ensure ownership columns exist on the EXISTING business entities. No new
// tables/entities are created. This lets each Staff account own its own
// categories, products, customers and forecasts while Admin retains full
// visibility. Existing legacy rows remain unowned (NULL) and therefore
// remain Admin-only.
$ownershipEntities = [
    ['categories', 'user_id', 'category_id'],
    ['products', 'user_id', 'product_id'],
    ['customers', 'user_id', 'customer_id'],
    ['forecasts', 'user_id', 'forecast_id'],
];
foreach ($ownershipEntities as [$table, $column, $after]) {
    $check = mysqli_query($conn, "SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . mysqli_real_escape_string($conn, $table) . "' AND COLUMN_NAME = '" . mysqli_real_escape_string($conn, $column) . "'");
    if ($check && (int)(mysqli_fetch_assoc($check)['c'] ?? 0) === 0) {
        @mysqli_query($conn, "ALTER TABLE `$table` ADD COLUMN `$column` INT(11) NULL AFTER `$after`");
        @mysqli_query($conn, "ALTER TABLE `$table` ADD INDEX `idx_{$table}_user_id` (`$column`)");
    }
}

// Load shared config + helper functions
require_once __DIR__ . "/config.php";
require_once __DIR__ . "/functions.php";
require_once __DIR__ . "/helpers.php";
require_once __DIR__ . "/auth.php";
?>

