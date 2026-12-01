<?php

include "../includes/db.php";
include "../includes/session.php";

header("Content-Type: application/json");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request."]);
    exit;
}

if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    jsonError("Your session has expired. Please refresh the page and try again.");
}

$today = new DateTimeImmutable('now', new DateTimeZone(DEFAULT_TIMEZONE));
$todayYmd = $today->format('Y-m-d');

$report_type = $_POST['report_type'] ?? 'Monthly';
$month = isset($_POST['month']) ? (int) $_POST['month'] : (int) date('n');
$year  = isset($_POST['year']) ? (int) $_POST['year'] : (int) date('Y');
if (!in_array($report_type, ['Daily','Weekly','Monthly','Yearly','Custom'], true)) jsonError('Invalid report type.');
if ($month < 1 || $month > 12 || $year < 2000 || $year > (int)date('Y')) jsonError('Please select a valid report month and year.');

// =====================================================
// Determine date range based on report type
// =====================================================

switch ($report_type) {

    case 'Daily':
        // Daily always means the current application day. This avoids a
        // browser/server timezone mismatch causing the first Daily request
        // to be treated as a future date.
        $start = $todayYmd;
        $end = $todayYmd;
        $label = "Daily Sales Report - " . $today->format('d M, Y');
        break;

    case 'Weekly':
        $weekStart = $today->modify('monday this week');
        $weekEnd = $today->modify('sunday this week');
        $start = $weekStart->format('Y-m-d');
        // A current week is reported month-to-date/day-to-date, not with
        // future dates that do not exist yet.
        $end = min($weekEnd->format('Y-m-d'), $todayYmd);
        $label = "Weekly Sales Report - " . $weekStart->format('d M') . " to " . DateTimeImmutable::createFromFormat('Y-m-d', $end, new DateTimeZone(DEFAULT_TIMEZONE))->format('d M, Y');
        break;

    case 'Yearly':
        $start = sprintf('%04d-01-01', $year);
        $yearEnd = sprintf('%04d-12-31', $year);
        $end = ($year === (int)$today->format('Y')) ? $todayYmd : $yearEnd;
        $label = "Yearly Sales Report - $year";
        break;

    case 'Custom':
        $start = trim((string)($_POST['start_date'] ?? $today->format('Y-m-01')));
        $end = trim((string)($_POST['end_date'] ?? $todayYmd));
        $label = "Custom Sales Report - " . $start . " to " . $end;
        break;

    case 'Monthly':
    default:
        $start = sprintf('%04d-%02d-01', $year, $month);
        $monthEnd = DateTimeImmutable::createFromFormat('Y-m-d', $start, new DateTimeZone(DEFAULT_TIMEZONE))->modify('last day of this month');
        $end = ($year === (int)$today->format('Y') && $month === (int)$today->format('n'))
            ? $todayYmd
            : $monthEnd->format('Y-m-d');
        $label = "Monthly Sales Report - " . DateTimeImmutable::createFromFormat('Y-m-d', $start, new DateTimeZone(DEFAULT_TIMEZONE))->format('F Y');
        break;
}

if (!isValidDateYmd($start) || !isValidDateYmd($end)) {
    jsonError("Please select valid report dates.");
}
if ($start > $end) {
    jsonError("Please choose an end date that is on or after the start date.");
}
if ($start > $todayYmd || $end > $todayYmd) {
    jsonError("Reports can only be generated for dates up to today.");
}

// Rebuild the label after validation so custom dates are always formatted
// from the exact validated values.
if ($report_type === 'Custom') {
    $startDateObj = DateTimeImmutable::createFromFormat('Y-m-d', $start, new DateTimeZone(DEFAULT_TIMEZONE));
    $endDateObj = DateTimeImmutable::createFromFormat('Y-m-d', $end, new DateTimeZone(DEFAULT_TIMEZONE));
    $label = "Custom Sales Report - " . $startDateObj->format('d M, Y') . " to " . $endDateObj->format('d M, Y');
}

$saleOwnerSql = isAdmin() ? '' : ' AND s.user_id = ' . (int)($_SESSION['user_id'] ?? 0);

$start = mysqli_real_escape_string($conn, $start);
$end = mysqli_real_escape_string($conn, $end);

// =====================================================
// Aggregate Summary
// =====================================================

$summaryResult = mysqli_query($conn, "
    SELECT
        COALESCE(SUM(grand_total), 0) AS total_sales,
        COUNT(sale_id) AS total_orders,
        COUNT(DISTINCT s.customer_id) AS total_customers,
        COALESCE(AVG(grand_total), 0) AS avg_order_value
    FROM sales s
    WHERE s.sale_date BETWEEN '$start' AND '$end' $saleOwnerSql
");

if (!$summaryResult) {
    jsonError("Unable to calculate the report summary. Please try again.");
}
$summary = mysqli_fetch_assoc($summaryResult) ?: [
    'total_sales' => 0,
    'total_orders' => 0,
    'total_customers' => 0,
    'avg_order_value' => 0
];

$profitResult = mysqli_query($conn, "
    SELECT COALESCE(SUM((si.unit_price - COALESCE(p.buying_price, 0)) * si.quantity), 0) AS total_profit
    FROM sale_items si
    LEFT JOIN products p ON si.product_id = p.product_id
    LEFT JOIN sales s ON si.sale_id = s.sale_id
    WHERE s.sale_date BETWEEN '$start' AND '$end' $saleOwnerSql
");

if (!$profitResult) {
    jsonError("Unable to calculate the report profit. Please try again.");
}

$profitRow = mysqli_fetch_assoc($profitResult) ?: ['total_profit' => 0];
$totalProfit = (float)($profitRow['total_profit'] ?? 0);

// =====================================================
// Previous equivalent period (for growth % comparison)
// =====================================================

$periodDays = (strtotime($end) - strtotime($start)) / 86400 + 1;
$prevEnd = date('Y-m-d', strtotime($start . ' -1 day'));
$prevStart = date('Y-m-d', strtotime($prevEnd . ' -' . ($periodDays - 1) . ' days'));

$prevSummaryResult = mysqli_query($conn, "
    SELECT
        COALESCE(SUM(grand_total), 0) AS total_sales,
        COUNT(sale_id) AS total_orders,
        COUNT(DISTINCT s.customer_id) AS total_customers,
        COALESCE(AVG(grand_total), 0) AS avg_order_value
    FROM sales s
    WHERE s.sale_date BETWEEN '$prevStart' AND '$prevEnd' $saleOwnerSql
");

if (!$prevSummaryResult) {
    jsonError("Unable to calculate the comparison period. Please try again.");
}
$prevSummary = mysqli_fetch_assoc($prevSummaryResult) ?: [
    'total_sales' => 0,
    'total_orders' => 0,
    'total_customers' => 0,
    'avg_order_value' => 0
];

$prevProfitResult = mysqli_query($conn, "
    SELECT COALESCE(SUM((si.unit_price - COALESCE(p.buying_price, 0)) * si.quantity), 0) AS total_profit
    FROM sale_items si
    LEFT JOIN products p ON si.product_id = p.product_id
    LEFT JOIN sales s ON si.sale_id = s.sale_id
    WHERE s.sale_date BETWEEN '$prevStart' AND '$prevEnd' $saleOwnerSql
");

if (!$prevProfitResult) {
    jsonError("Unable to calculate the comparison profit. Please try again.");
}

$prevProfitRow = mysqli_fetch_assoc($prevProfitResult) ?: ['total_profit' => 0];

$growth = [
    "total_sales" => percentChange($summary['total_sales'], $prevSummary['total_sales']),
    "total_orders" => percentChange($summary['total_orders'], $prevSummary['total_orders']),
    "total_customers" => percentChange($summary['total_customers'], $prevSummary['total_customers']),
    "avg_order_value" => percentChange($summary['avg_order_value'], $prevSummary['avg_order_value']),
    "total_profit" => percentChange($totalProfit, $prevProfitRow['total_profit'] ?? 0),
];

// =====================================================
// CSV safety helper
// =====================================================
function csvSafe($value)
{
    $value = (string)$value;
    if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
        return "'" . $value;
    }
    return $value;
}

// =====================================================
// Build CSV file
// =====================================================

$uploadDir = "../assets/uploads/reports/";

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$fileSlug = strtolower($report_type) . "-report-" . date('Ymd-His') . "-" . bin2hex(random_bytes(4)) . ".csv";
$filePath = $uploadDir . $fileSlug;

$fp = fopen($filePath, 'w');

fputcsv($fp, [$label]);
fputcsv($fp, ["Period", $start . " to " . $end]);
fputcsv($fp, []);
fputcsv($fp, ["Total Sales", "Total Orders", "Total Customers", "Average Order Value", "Total Profit"]);
fputcsv($fp, [
    number_format((float) $summary['total_sales'], 2),
    $summary['total_orders'],
    $summary['total_customers'],
    number_format((float) $summary['avg_order_value'], 2),
    number_format((float) $totalProfit, 2)
]);
fputcsv($fp, []);
fputcsv($fp, ["Invoice No", "Customer", "Date", "Payment Method", "Status", "Amount"]);

$rowsResult = mysqli_query($conn, "
    SELECT s.invoice_no, c.customer_name, s.sale_date, s.payment_method, s.payment_status, s.grand_total
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.customer_id
    WHERE s.sale_date BETWEEN '$start' AND '$end' $saleOwnerSql
    ORDER BY s.sale_date ASC
");

if (!$rowsResult) {
    fclose($fp);
    @unlink($filePath);
    jsonError("Unable to build the report records. Please try again.");
}

if ($rowsResult) {
    while ($row = mysqli_fetch_assoc($rowsResult)) {
        fputcsv($fp, [
            csvSafe($row['invoice_no'] ?? ''),
            csvSafe($row['customer_name'] ?? 'N/A'),
            csvSafe($row['sale_date'] ?? ''),
            csvSafe($row['payment_method'] ?? ''),
            csvSafe($row['payment_status'] ?? ''),
            number_format((float) $row['grand_total'], 2)
        ]);
    }
}

fclose($fp);

// =====================================================
// Save report record
// =====================================================

$historySaved = false;


$stmt = mysqli_prepare($conn, "INSERT INTO reports (report_name, report_type, file_path, generated_by) VALUES (?, ?, ?, ?)");
if (!$stmt) {
    @unlink($filePath);
    jsonError("The report could not be saved. Please try again.");
}

$safeFilePath = "assets/uploads/reports/" . $fileSlug;
$generatedBy = (int) ($_SESSION['user_id'] ?? 0);
mysqli_stmt_bind_param($stmt, "sssi", $label, $report_type, $safeFilePath, $generatedBy);
$historySaved = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if (!$historySaved) {
    @unlink($filePath);
    jsonError("The report could not be saved. Please try again.");
}

$reportId = (int) mysqli_insert_id($conn);

echo json_encode([
    "status" => "success",
    "message" => "Report generated successfully.",
    "summary" => [
        "total_sales" => (float) $summary['total_sales'],
        "total_orders" => (int) $summary['total_orders'],
        "total_customers" => (int) $summary['total_customers'],
        "avg_order_value" => (float) $summary['avg_order_value'],
        "total_profit" => (float) $totalProfit
    ],
    "growth" => $growth,
    "report_id" => $reportId,
    "file" => "assets/uploads/reports/" . $fileSlug,
    "history_saved" => $historySaved
]);

?>
