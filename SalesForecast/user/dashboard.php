<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/user_guard.php';

$user = getCurrentUser($conn);
if (!$user) { header('Location: ../login.php'); exit(); }
$uid = (int)$user['user_id'];
$ownerSales = " AND s.user_id = {$uid}";

// =====================================================
// Dashboard Manual Date Range
// =====================================================

// The dashboard uses the selected date range for the summary cards.
// If no range is selected, it defaults to the current month.
$defaultStart = date('Y-m-01');
$defaultEnd = date('Y-m-t');

$selectedStart = isset($_GET['start_date']) ? trim($_GET['start_date']) : $defaultStart;
$selectedEnd = isset($_GET['end_date']) ? trim($_GET['end_date']) : $defaultEnd;

// Accept only valid YYYY-MM-DD dates.
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedStart) || !strtotime($selectedStart)) {
    $selectedStart = $defaultStart;
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedEnd) || !strtotime($selectedEnd)) {
    $selectedEnd = $defaultEnd;
}

// If the user selects the dates in reverse order, automatically correct them.
if ($selectedStart > $selectedEnd) {
    [$selectedStart, $selectedEnd] = [$selectedEnd, $selectedStart];
}

$monthStart = mysqli_real_escape_string($conn, $selectedStart);
$monthEnd = mysqli_real_escape_string($conn, $selectedEnd);

// Previous comparison period with the same number of days.
$rangeDays = (int) ((strtotime($selectedEnd) - strtotime($selectedStart)) / 86400) + 1;
$prevEndTimestamp = strtotime($selectedStart . ' -1 day');
$prevStartTimestamp = strtotime('-' . ($rangeDays - 1) . ' days', $prevEndTimestamp);
$prevMonthStart = date('Y-m-d', $prevStartTimestamp);
$prevMonthEnd = date('Y-m-d', $prevEndTimestamp);

// =====================================================
// Stat Cards
// =====================================================

$currentStats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COALESCE(SUM(grand_total), 0) AS total_sales, COUNT(sale_id) AS total_orders
    FROM sales s
    WHERE sale_date BETWEEN '$monthStart' AND '$monthEnd' $ownerSales
"));

$prevStats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COALESCE(SUM(grand_total), 0) AS total_sales, COUNT(sale_id) AS total_orders
    FROM sales s
    WHERE sale_date BETWEEN '$prevMonthStart' AND '$prevMonthEnd' $ownerSales
"));

// Total customers means customers registered in the system and existing
// by the selected period end. It must not depend on whether a customer
// has made a sale. This keeps the dashboard card consistent with the
// Customers module.
$totalCustomers = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) AS c
    FROM customers
    WHERE DATE(created_at) <= '$monthEnd' AND user_id = $uid
"))['c'] ?? 0;

$prevMonthCustomers = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) AS c
    FROM customers
    WHERE DATE(created_at) <= '$prevMonthEnd' AND user_id = $uid
"))['c'] ?? 0;

$salesGrowth = percentChange($currentStats['total_sales'], $prevStats['total_sales']);
$ordersGrowth = percentChange($currentStats['total_orders'], $prevStats['total_orders']);
$customersGrowth = percentChange($totalCustomers, $prevMonthCustomers);

// =====================================================
// Sales Overview chart (selected date range, day-by-day)
// =====================================================

$dailyActual = [];
$startTimestamp = strtotime($selectedStart);
$endTimestamp = strtotime($selectedEnd);

for ($ts = $startTimestamp; $ts <= $endTimestamp; $ts += 86400) {
    $key = date('Y-m-d', $ts);
    $dailyActual[$key] = [
        'label' => date('d M', $ts),
        'total' => 0
    ];
}

$dailyStartEsc = mysqli_real_escape_string($conn, $selectedStart);
$dailyEndEsc = mysqli_real_escape_string($conn, $selectedEnd);

$salesRows = mysqli_query($conn, "
    SELECT sale_date AS sale_day, SUM(grand_total) AS total
    FROM sales s
    WHERE sale_date BETWEEN '$dailyStartEsc' AND '$dailyEndEsc' $ownerSales
    GROUP BY sale_date
    ORDER BY sale_date ASC
");

if ($salesRows) {
    while ($row = mysqli_fetch_assoc($salesRows)) {
        if (isset($dailyActual[$row['sale_day']])) {
            $dailyActual[$row['sale_day']]['total'] = (float) $row['total'];
        }
    }
}

$dayLabels = array_column($dailyActual, 'label');
$actualValues = array_values(array_column($dailyActual, 'total'));

// A lightweight 3-day moving-average trend line is shown beside actual sales.
$trendValues = [];
foreach ($actualValues as $idx => $value) {
    $history = array_slice($actualValues, max(0, $idx - 2), 3);
    $trendValues[] = count($history) > 0 ? round(array_sum($history) / count($history), 2) : 0;
}

$rangeTotal = array_sum($actualValues);
$previousRangeTotal = (float) ($prevStats['total_sales'] ?? 0);
// Revenue Forecast comes from the Forecasts module. Because forecasts are
// stored monthly, a partial-month dashboard range uses the proportional
// number of selected days in that month instead of showing the whole month.
function dashboardForecastRevenueForRange($conn, $rangeStart = null, $rangeEnd = null)
{
    try {
        $tz = new DateTimeZone(DEFAULT_TIMEZONE);

        // Revenue Forecast is a forward-looking KPI, so it should not become
        // Rs. 0 merely because the selected dashboard date range contains
        // current/actual sales. Use the same 3-month moving-average model as
        // the Forecasting module and always calculate the next month.
        $latestResult = mysqli_query($conn, "SELECT MAX(sale_date) AS latest FROM sales WHERE user_id=" . (int)($_SESSION['user_id'] ?? 0));
        $latestRow = $latestResult ? mysqli_fetch_assoc($latestResult) : null;
        $latestSale = $latestRow['latest'] ?? null;
        if (!$latestSale) {
            return 0.0;
        }

        $latestDate = new DateTimeImmutable($latestSale, $tz);
        $historyStart = $latestDate->modify('first day of this month')->modify('-3 months')->format('Y-m-d');
        $historyEnd = $latestDate->modify('last day of this month')->format('Y-m-d');

        $stmt = mysqli_prepare($conn, "
            SELECT DATE_FORMAT(sale_date, '%Y-%m') AS ym, COALESCE(SUM(grand_total), 0) AS total
            FROM sales
            WHERE sale_date BETWEEN ? AND ? AND user_id = ?
            GROUP BY ym
            ORDER BY ym ASC
        ");
        if (!$stmt) {
            return 0.0;
        }

        $helperUid = (int)($_SESSION['user_id'] ?? 0);
        mysqli_stmt_bind_param($stmt, 'ssi', $historyStart, $historyEnd, $helperUid);
        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            return 0.0;
        }

        $result = mysqli_stmt_get_result($stmt);
        $values = [];
        while ($result && ($row = mysqli_fetch_assoc($result))) {
            $values[] = (float)$row['total'];
        }
        mysqli_stmt_close($stmt);

        if (empty($values)) {
            return 0.0;
        }

        $values = array_slice($values, -3);
        return round(array_sum($values) / count($values), 2);
    } catch (Throwable $e) {
        error_log('SalesForecast dashboard forecast calculation failed: ' . $e->getMessage());
        return 0.0;
    }
}

$revenueForecast = dashboardForecastRevenueForRange($conn, $selectedStart, $selectedEnd);
$previousForecastRevenue = dashboardForecastRevenueForRange($conn, $prevMonthStart, $prevMonthEnd);

$revenueForecastGrowth = percentChange(
    $revenueForecast,
    $previousForecastRevenue
);

// =====================================================
// Sales by Category (selected date range only)
// =====================================================

$categoryBreakdown = [];
$catColors = ["#4F46E5", "#3B82F6", "#8B5CF6", "#F59E0B", "#14B8A6", "#EC4899"];

$totalRevenueAll = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COALESCE(SUM(si.subtotal),0) AS t
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.sale_id
    WHERE s.sale_date BETWEEN '$monthStart' AND '$monthEnd' $ownerSales
"))['t'] ?? 0;

$catResult = mysqli_query($conn, "
    SELECT c.category_name, SUM(si.subtotal) AS revenue
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.sale_id
    JOIN products p ON si.product_id = p.product_id
    JOIN categories c ON p.category_id = c.category_id
    WHERE s.sale_date BETWEEN '$monthStart' AND '$monthEnd' $ownerSales
    GROUP BY c.category_id, c.category_name
    ORDER BY revenue DESC
");

if ($catResult) {
    $categoryRows = [];
    while ($row = mysqli_fetch_assoc($catResult)) {
        $categoryRows[] = $row;
    }

    $visibleRows = array_slice($categoryRows, 0, 5);
    $otherRevenue = 0.0;

    foreach (array_slice($categoryRows, 5) as $row) {
        $otherRevenue += (float) $row['revenue'];
    }

    foreach ($visibleRows as $row) {
        $share = $totalRevenueAll > 0 ? round(((float) $row['revenue'] / $totalRevenueAll) * 100, 1) : 0;
        $categoryBreakdown[] = ["name" => $row['category_name'], "share" => $share];
    }

    if ($otherRevenue > 0) {
        $share = $totalRevenueAll > 0 ? round(($otherRevenue / $totalRevenueAll) * 100, 1) : 0;
        $categoryBreakdown[] = ["name" => "Others", "share" => $share];
    }
}

// =====================================================
// Recent Sales (selected date range)
// =====================================================

$recentSales = mysqli_query($conn, "
    SELECT s.invoice_no, s.sale_id, s.grand_total, s.sale_date, s.payment_status, c.customer_name
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.customer_id
    WHERE s.sale_date BETWEEN '$monthStart' AND '$monthEnd' $ownerSales
    ORDER BY s.sale_id DESC
    LIMIT 5
");

// =====================================================
// Top Selling Products (selected date range)
// =====================================================

$topProducts = mysqli_query($conn, "
    SELECT p.product_name, SUM(si.quantity) AS sold, SUM(si.subtotal) AS revenue
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.sale_id
    JOIN products p ON si.product_id = p.product_id
    WHERE s.sale_date BETWEEN '$monthStart' AND '$monthEnd' $ownerSales
    GROUP BY p.product_id
    ORDER BY sold DESC
    LIMIT 5
");

require_once __DIR__ . '/_header.php';
$uid = (int)$user['user_id'];
$ownerSales = " AND s.user_id = {$uid}";

?>

<!-- Dashboard Content -->
      <!-- Dashboard-header -->
      <div class="dashboard-header">
        <h2>Dashboard Overview</h2>

        <form class="date-filter" method="GET" action="dashboard.php">
          <div class="date-filter-field">
            <label for="dashboardStartDate">From</label>
            <input
              type="date"
              id="dashboardStartDate"
              name="start_date"
              value="<?php echo htmlspecialchars($selectedStart, ENT_QUOTES, 'UTF-8'); ?>"
              aria-label="Start date"
            >
          </div>

          <span class="date-range-separator">-</span>

          <div class="date-filter-field">
            <label for="dashboardEndDate">To</label>
            <input
              type="date"
              id="dashboardEndDate"
              name="end_date"
              value="<?php echo htmlspecialchars($selectedEnd, ENT_QUOTES, 'UTF-8'); ?>"
              aria-label="End date"
            >
          </div>

          <button type="submit" class="date-filter-btn" title="Apply date range" aria-label="Apply date range">
            <i class="bi bi-calendar3"></i>
          </button>
        </form>
      </div>

      <!-- Statistics Cards -->
      <div class="row g-4">
        <div class="col-lg-3">
          <a href="sales.php" class="stats-card-link" aria-label="Open Sales">
          <div class="stats-card">
            <div class="card-header">
              <div>
                <p>Total Sales</p>
                <h3><?php echo formatCurrency($currentStats['total_sales']); ?></h3>
              </div>
              <div class="icon sales">
                <i class="bi bi-currency-rupee"></i>
              </div>
            </div>
            <small class="<?php echo $salesGrowth >= 0 ? 'positive' : 'negative'; ?>">
              <?php echo ($salesGrowth >= 0 ? '+' : '') . $salesGrowth; ?>% vs previous period
            </small>
          </div>
        </a>
        </div>

        <div class="col-lg-3">
          <a href="sales.php" class="stats-card-link" aria-label="Open Orders">
          <div class="stats-card">
            <div class="card-header">
              <div>
                <p>Total Orders</p>
                <h3><?php echo number_format($currentStats['total_orders']); ?></h3>
              </div>
              <div class="icon orders">
                <i class="bi bi-box"></i>
              </div>
            </div>
            <small class="<?php echo $ordersGrowth >= 0 ? 'positive' : 'negative'; ?>">
              <?php echo ($ordersGrowth >= 0 ? '+' : '') . $ordersGrowth; ?>% vs previous period
            </small>
          </div>
          </a>
        </div>

        <div class="col-lg-3">
          <a href="customers.php" class="stats-card-link" aria-label="Open Customers">
          <div class="stats-card">
            <div class="card-header">
              <div>
                <p>Total Customers</p>
                <h3><?php echo number_format($totalCustomers); ?></h3>
              </div>
              <div class="icon customers">
                <i class="bi bi-people"></i>
              </div>
            </div>
            <small class="<?php echo $customersGrowth >= 0 ? 'positive' : 'negative'; ?>">
              <?php echo ($customersGrowth >= 0 ? '+' : '') . $customersGrowth; ?>% vs previous period
            </small>
          </div>
          </a>
        </div>

        <div class="col-lg-3">
          <a href="forecast.php" class="stats-card-link" aria-label="Open Revenue Forecast">
          <div class="stats-card">
            <div class="card-header">
              <div>
                <p>Revenue Forecast</p>
                <h3><?php echo formatCurrency($revenueForecast); ?></h3>
              </div>
              <div class="icon forecast">
                <i class="bi bi-graph-up-arrow"></i>
              </div>
            </div>
            <small class="<?php echo $revenueForecastGrowth >= 0 ? 'positive' : 'negative'; ?>">
              <?php echo ($revenueForecastGrowth >= 0 ? '+' : '') . $revenueForecastGrowth; ?>% vs previous period
            </small>
          </div>
          </a>
        </div>
      </div>

      <!--Charts Section -->
      <div class="dashboard-chart-wrapper">
        <!-- Sales Overview -->
        <div class="sales-overview">
          <div class="section-header">
            <h4>Sales Overview</h4>
          </div>
          <div class="chart-area">
            <canvas id="salesChart"></canvas>
          </div>
        </div>

        <!-- Sales by Category -->
        <div class="sales-category">
          <div class="section-header">
            <h4>Sales by Category</h4>
          </div>

          <div class="category-wrapper">
            <div class="chart-area">
              <canvas id="categoryChart"></canvas>
            </div>

            <div class="category-legend">
              <?php if (empty($categoryBreakdown)) { ?>
                <p class="text-muted" style="font-size:13px;">No category sales data yet.</p>
              <?php } ?>
              <?php foreach ($categoryBreakdown as $idx => $cat) { ?>
                <div class="legend-item">
                  <div class="legend-left">
                    <span class="legend-color" style="background:<?php echo $catColors[$idx % count($catColors)]; ?>"></span>
                    <span><?php echo e($cat['name']); ?></span>
                  </div>
                  <span class="legend-value"><?php echo $cat['share']; ?>%</span>
                </div>
              <?php } ?>
            </div>
          </div>
        </div>
      </div>

      <div class="dashboard-bottom">
        <!-- Recent Sales -->
        <div class="recent-sales">
          <div class="section-header">
            <h4>Recent Sales</h4>
            <a href="sales.php">View All</a>
          </div>

          <div class="table-responsive">
            <table class="table recent-sales-table align-middle">
              <thead>
                <tr>
                  <th>Invoice ID</th>
                  <th>Customer</th>
                  <th>Amount</th>
                  <th>Date</th>
                  <th>Status</th>
                </tr>
              </thead>

              <tbody>
                <?php if ($recentSales && mysqli_num_rows($recentSales) > 0) { ?>
                  <?php while ($sale = mysqli_fetch_assoc($recentSales)) { ?>
                    <tr>
                      <td><?php echo e($sale['invoice_no']); ?></td>
                      <td><?php echo e($sale['customer_name'] ?? 'Walk-in Customer'); ?></td>
                      <td><?php echo formatCurrency($sale['grand_total']); ?></td>
                      <td><?php echo formatDate($sale['sale_date']); ?></td>
                      <td>
                        <span class="status <?php echo strtolower($sale['payment_status']); ?>">
                          <?php echo e($sale['payment_status'] == 'Paid' ? 'Completed' : $sale['payment_status']); ?>
                        </span>
                      </td>
                    </tr>
                  <?php } ?>
                <?php } else { ?>
                  <tr><td colspan="5" style="text-align:center; padding:18px;">No sales recorded yet.</td></tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Top Selling Products -->
        <div class="top-products">
          <div class="section-header">
            <h4>Top Selling Products</h4>
            <a href="products.php">View All</a>
          </div>

          <div class="table-responsive">
            <table class="table top-products-table align-middle">
              <thead>
                <tr>
                  <th>Product</th>
                  <th>Sold</th>
                  <th>Revenue</th>
                </tr>
              </thead>

              <tbody>
                <?php if ($topProducts && mysqli_num_rows($topProducts) > 0) { ?>
                  <?php while ($p = mysqli_fetch_assoc($topProducts)) { ?>
                    <tr>
                      <td><?php echo e($p['product_name']); ?></td>
                      <td><?php echo (int) $p['sold']; ?></td>
                      <td><?php echo formatCurrency($p['revenue']); ?></td>
                    </tr>
                  <?php } ?>
                <?php } else { ?>
                  <tr><td colspan="3" style="text-align:center; padding:18px;">No product sales yet.</td></tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
        </div>
<script>
  const dashboardMonthLabels = <?php echo json_encode($dayLabels); ?>;
  const dashboardActualData = <?php echo json_encode($actualValues); ?>;
  const dashboardTrendData = <?php echo json_encode($trendValues); ?>;
  const dashboardCategoryLabels = <?php echo json_encode(array_column($categoryBreakdown, 'name')); ?>;
  const dashboardCategoryData = <?php echo json_encode(array_column($categoryBreakdown, 'share')); ?>;
  const dashboardCategoryTotal = <?php echo json_encode(formatCurrency($totalRevenueAll)); ?>;
</script>

<?php require __DIR__ . '/_footer.php'; ?>
