<?php

include "../includes/db.php";
include "../includes/session.php";

$uid = (int)($_SESSION["user_id"] ?? 0);

/*
 * Forecast model
 * ----------------
 * A simple 3-month moving-average model is used throughout this module.
 * The model is intentionally transparent for a BCA project:
 * - historical months use actual sales
 * - each historical forecast uses only months before it (back-test)
 * - next-month forecast uses the latest 3 actual months
 */

$latestSaleRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MAX(sale_date) AS latest FROM sales WHERE user_id=$uid"));
$anchorDate = !empty($latestSaleRow['latest']) ? $latestSaleRow['latest'] : date('Y-m-d');
$nextForecastDate = date('Y-m-01', strtotime($anchorDate . ' +1 month'));
$nextForecastLabel = date('M Y', strtotime($nextForecastDate));

function forecastAverage(array $values, $periods = 3)
{
    $values = array_values(array_filter($values, function ($value) {
        return $value !== null;
    }));

    if (empty($values)) {
        return 0;
    }

    $values = array_slice($values, -$periods);
    return round(array_sum($values) / count($values), 2);
}

function buildMonthlySalesHistory($conn, $startDate, $endDate, $ownerId)
{
    $history = [];

    $start = new DateTime($startDate);
    $end = new DateTime($endDate);
    $cursor = clone $start;

    while ($cursor <= $end) {
        $key = $cursor->format('Y-m');
        $history[$key] = [
            'label' => $cursor->format('M Y'),
            'total' => 0.0,
            'orders' => 0
        ];
        $cursor->modify('+1 month');
    }

    $startEscaped = mysqli_real_escape_string($conn, $startDate);
    $endEscaped = mysqli_real_escape_string($conn, $endDate);

    $result = mysqli_query($conn, "
        SELECT DATE_FORMAT(sale_date, '%Y-%m') AS ym,
               COALESCE(SUM(grand_total), 0) AS total,
               COUNT(sale_id) AS orders
        FROM sales
        WHERE user_id=" . (int)$ownerId . " AND sale_date >= '$startEscaped'
          AND sale_date <= '$endEscaped'
        GROUP BY ym
        ORDER BY ym ASC
    ");

    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            if (isset($history[$row['ym']])) {
                $history[$row['ym']]['total'] = (float) $row['total'];
                $history[$row['ym']]['orders'] = (int) $row['orders'];
            }
        }
    }

    return $history;
}

$rangeStart = date('Y-m-01', strtotime($anchorDate . ' -11 months'));
$rangeEnd = date('Y-m-t', strtotime($anchorDate));
$monthlyActual = buildMonthlySalesHistory($conn, $rangeStart, $rangeEnd, $uid);

$actualValues = array_column($monthlyActual, 'total');
$orderValues = array_column($monthlyActual, 'orders');
$monthLabels = array_column($monthlyActual, 'label');

// Historical back-test forecasts. Each month only uses earlier data.
$forecastValues = [];
$accuracyValues = [];

foreach ($actualValues as $index => $actual) {
    if ($index === 0) {
        $forecastValues[] = null;
        continue;
    }

    $historyBefore = array_slice($actualValues, 0, $index);
    $forecast = forecastAverage($historyBefore, 3);
    $forecastValues[] = $forecast;

    if ($actual > 0 && $forecast >= 0 && count($historyBefore) >= 2) {
        $accuracyValues[] = max(0, 1 - (abs($actual - $forecast) / $actual));
    }
}

$recentSales = array_slice($actualValues, -3);
$recentOrders = array_slice($orderValues, -3);
$nextMonthForecast = forecastAverage($recentSales, 3);

// Append the actual forecast month so the chart always shows the upcoming forecast (e.g. Sep 2026).
$monthLabels[] = $nextForecastLabel;
$actualValues[] = null;
$forecastValues[] = $nextMonthForecast;

$expectedSalesNextMonth = $nextMonthForecast;
$expectedOrdersNextMonth = round(forecastAverage($recentOrders, 3));

$currentMonthActual = $monthlyActual[array_key_last($monthlyActual)]['total'] ?? 0;
$previousMonthActual = count($monthlyActual) >= 2 ? array_values($monthlyActual)[count($monthlyActual) - 2]['total'] : 0;
$salesGrowth = percentChange($currentMonthActual, $previousMonthActual);

$currentOrders = $orderValues[count($orderValues) - 1] ?? 0;
$previousOrders = $orderValues[count($orderValues) - 2] ?? 0;
$orderGrowth = percentChange($currentOrders, $previousOrders);

$forecastAccuracy = !empty($accuracyValues)
    ? round((array_sum($accuracyValues) / count($accuracyValues)) * 100)
    : null;

// Top category is based on the same 12-month window shown in this module.
$rangeStartEscaped = mysqli_real_escape_string($conn, $rangeStart);
$rangeEndEscaped = mysqli_real_escape_string($conn, $rangeEnd);

$topCategoryRow = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT c.category_name, COALESCE(SUM(si.subtotal), 0) AS revenue
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.sale_id
    JOIN products p ON si.product_id = p.product_id
    JOIN categories c ON p.category_id = c.category_id
    WHERE s.user_id = $uid
      AND s.sale_date >= '$rangeStartEscaped'
      AND s.sale_date <= '$rangeEndEscaped'
    GROUP BY c.category_id
    ORDER BY revenue DESC
    LIMIT 1
"));

$topCategoryName = $topCategoryRow['category_name'] ?? 'N/A';

$totalRevenueWindowRow = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COALESCE(SUM(si.subtotal), 0) AS total
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.sale_id
    WHERE s.user_id = $uid
      AND s.sale_date >= '$rangeStartEscaped'
      AND s.sale_date <= '$rangeEndEscaped'
"));
$totalRevenueWindow = (float) ($totalRevenueWindowRow['total'] ?? 0);
$topCategoryShare = $totalRevenueWindow > 0
    ? round(((float) ($topCategoryRow['revenue'] ?? 0) / $totalRevenueWindow) * 100, 1)
    : 0;

// Category forecast: project next-month revenue using each category's 3-month average.
$categoryBreakdown = [];
$catResult = mysqli_query($conn, "
    SELECT c.category_id, c.category_name,
           COALESCE(SUM(si.subtotal), 0) AS revenue
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.sale_id
    JOIN products p ON si.product_id = p.product_id
    JOIN categories c ON p.category_id = c.category_id
    WHERE s.user_id = $uid
      AND s.sale_date >= '$rangeStartEscaped'
      AND s.sale_date <= '$rangeEndEscaped'
    GROUP BY c.category_id
    ORDER BY revenue DESC
    LIMIT 10
");

$categoryForecastTotal = 0;
$rawCategoryForecasts = [];

if ($catResult) {
    while ($row = mysqli_fetch_assoc($catResult)) {
        $categoryId = (int) $row['category_id'];
        $monthlyCategory = mysqli_query($conn, "
            SELECT DATE_FORMAT(s.sale_date, '%Y-%m') AS ym,
                   COALESCE(SUM(si.subtotal), 0) AS revenue
            FROM sale_items si
            JOIN sales s ON si.sale_id = s.sale_id
            WHERE si.product_id IN (
                SELECT product_id FROM products WHERE category_id = $categoryId AND user_id = $uid
            )
              AND s.user_id = $uid
              AND s.sale_date >= '$rangeStartEscaped'
              AND s.sale_date <= '$rangeEndEscaped'
            GROUP BY ym
            ORDER BY ym ASC
        ");

        $history = [];
        if ($monthlyCategory) {
            while ($m = mysqli_fetch_assoc($monthlyCategory)) {
                $history[] = (float) $m['revenue'];
            }
        }

        $forecast = forecastAverage($history ?: [(float) $row['revenue']], 3);
        $rawCategoryForecasts[] = [
            'name' => $row['category_name'],
            'forecast' => $forecast
        ];
        $categoryForecastTotal += $forecast;
    }
}

foreach ($rawCategoryForecasts as $category) {
    $share = $categoryForecastTotal > 0
        ? round(($category['forecast'] / $categoryForecastTotal) * 100, 1)
        : 0;

    $categoryBreakdown[] = [
        'name' => $category['name'],
        'share' => $share
    ];
}

// Top forecasted products: forecast quantity, then convert it to revenue.
$topProducts = [];
$prodResult = mysqli_query($conn, "
    SELECT p.product_id, p.product_name, p.selling_price,
           COALESCE(SUM(si.quantity), 0) AS total_quantity
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.sale_id
    JOIN products p ON si.product_id = p.product_id
    WHERE s.user_id = $uid
      AND s.sale_date >= '$rangeStartEscaped'
      AND s.sale_date <= '$rangeEndEscaped'
    GROUP BY p.product_id
    ORDER BY total_quantity DESC
    LIMIT 5
");

if ($prodResult) {
    while ($row = mysqli_fetch_assoc($prodResult)) {
        $pid = (int) $row['product_id'];
        $monthly = mysqli_query($conn, "
            SELECT DATE_FORMAT(s.sale_date, '%Y-%m') AS ym,
                   COALESCE(SUM(si.quantity), 0) AS quantity
            FROM sale_items si
            JOIN sales s ON si.sale_id = s.sale_id
            WHERE si.product_id = $pid
              AND s.user_id = $uid
              AND s.sale_date >= '$rangeStartEscaped'
              AND s.sale_date <= '$rangeEndEscaped'
            GROUP BY ym
            ORDER BY ym ASC
        ");

        $history = [];
        if ($monthly) {
            while ($m = mysqli_fetch_assoc($monthly)) {
                $history[] = (float) $m['quantity'];
            }
        }

        $forecastQuantity = forecastAverage($history ?: [(float) $row['total_quantity']], 3);
        $forecastRevenue = round($forecastQuantity * (float) $row['selling_price'], 2);
        $growth = 0;

        if (count($history) >= 2) {
            $growth = percentChange(
                $history[count($history) - 1],
                $history[count($history) - 2]
            );
        }

        $topProducts[] = [
            'name' => $row['product_name'],
            'forecast' => $forecastRevenue,
            'growth' => $growth
        ];
    }
}

include "../includes/header.php";
include "../includes/sidebar.php";
include "../includes/navbar.php";

?>

<main class="main-content">
  <div class="forecast-container">

    <div class="page-header">
      <div>
        <h2>Forecast Dashboard</h2>
        <small class="text-muted">Using a simple 3-month moving-average model</small>
      </div>

      <div class="forecast-filter-group">
        <select class="form-select custom-input" id="forecastPeriodSelect" aria-label="Forecast period">
          <option value="<?php echo e($nextForecastDate); ?>"><?php echo e($nextForecastLabel); ?> forecast</option>
        </select>
        <select class="form-select custom-input" id="forecastViewSelect" aria-label="Forecast view">
          <option value="monthly" selected>Monthly</option>
          <option value="quarterly">Quarterly</option>
        </select>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-lg-3 col-md-6">
        <div class="stats-card">
          <div class="card-header">
            <div><p>Expected Sales</p><h3><?php echo formatCurrency($expectedSalesNextMonth); ?></h3></div>
            <div class="icon sales"><i class="bi bi-currency-rupee"></i></div>
          </div>
          <small class="<?php echo $salesGrowth >= 0 ? 'positive' : 'negative'; ?>">
            <?php echo ($salesGrowth >= 0 ? '+' : '') . $salesGrowth; ?>% vs previous month
          </small>
        </div>
      </div>

      <div class="col-lg-3 col-md-6">
        <div class="stats-card">
          <div class="card-header">
            <div><p>Predicted Orders</p><h3><?php echo number_format($expectedOrdersNextMonth); ?></h3></div>
            <div class="icon orders"><i class="bi bi-box"></i></div>
          </div>
          <small class="<?php echo $orderGrowth >= 0 ? 'positive' : 'negative'; ?>">
            <?php echo ($orderGrowth >= 0 ? '+' : '') . $orderGrowth; ?>% vs previous month
          </small>
        </div>
      </div>

      <div class="col-lg-3 col-md-6">
        <div class="stats-card">
          <div class="card-header">
            <div><p>Top Category</p><h3 class="top-category-text"><?php echo e($topCategoryName); ?></h3></div>
            <div class="icon top-cat"><i class="bi bi-star"></i></div>
          </div>
          <small class="positive"><?php echo $topCategoryShare; ?>% of recent sales</small>
        </div>
      </div>

      <div class="col-lg-3 col-md-6">
        <div class="stats-card">
          <div class="card-header">
            <div><p>Forecast Accuracy</p><h3><?php echo $forecastAccuracy !== null ? $forecastAccuracy . '%' : 'N/A'; ?></h3></div>
            <div class="icon accuracy"><i class="bi bi-bullseye"></i></div>
          </div>
          <small class="positive">Back-tested on available history</small>
        </div>
      </div>
    </div>

    <div class="dashboard-chart-wrapper">
      <div class="sales-overview">
        <div class="section-header"><h4>Sales Forecast (Monthly)</h4></div>
        <div class="chart-area"><canvas id="forecastMonthlyChart"></canvas></div>
      </div>

      <div class="sales-category">
        <div class="section-header"><h4>Next-Month Category Forecast</h4></div>
        <div class="category-wrapper">
          <div class="chart-area"><canvas id="forecastCategoryChart"></canvas></div>
          <div class="category-legend">
            <?php
            $colors = ["#4F46E5", "#3B82F6", "#8B5CF6", "#F59E0B", "#14B8A6", "#EC4899"];
            foreach ($categoryBreakdown as $idx => $cat) { ?>
              <div class="legend-item">
                <div class="legend-left">
                  <span class="legend-color" style="background:<?php echo $colors[$idx % count($colors)]; ?>"></span>
                  <span><?php echo e($cat['name']); ?></span>
                </div>
                <span class="legend-value"><?php echo $cat['share']; ?>%</span>
              </div>
            <?php } ?>
            <?php if (empty($categoryBreakdown)) { ?><p class="text-muted">No sales data available for forecasting yet.</p><?php } ?>
          </div>
        </div>
      </div>
    </div>

    <div class="dashboard-bottom">
      <div class="recent-sales">
        <div class="section-header"><h4>Top Forecasted Products</h4></div>
        <div class="table-responsive">
          <table class="table top-products-table align-middle">
            <thead><tr><th>Product</th><th>Forecasted Sales</th><th>Growth</th></tr></thead>
            <tbody>
              <?php if (empty($topProducts)) { ?>
                <tr><td colspan="3" style="text-align:center;padding:20px;">No sales data available for forecasting yet.</td></tr>
              <?php } ?>
              <?php foreach ($topProducts as $p) { ?>
                <tr>
                  <td><?php echo e($p['name']); ?></td>
                  <td><?php echo formatCurrency($p['forecast']); ?></td>
                  <td class="<?php echo $p['growth'] >= 0 ? 'positive' : 'negative'; ?>">
                    <?php echo ($p['growth'] >= 0 ? '+' : '') . $p['growth']; ?>%
                  </td>
                </tr>
              <?php } ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="top-products">
        <div class="section-header"><h4>Forecast Summary</h4></div>
        <div class="forecast-summary-list">
          <div class="forecast-summary-item"><span>Expected Sales</span><strong><?php echo formatCurrency($expectedSalesNextMonth); ?></strong></div>
          <div class="forecast-summary-item"><span>Predicted Orders</span><strong><?php echo number_format($expectedOrdersNextMonth); ?></strong></div>
          <div class="forecast-summary-item"><span>Average Order Value</span><strong><?php echo formatCurrency($expectedOrdersNextMonth > 0 ? $expectedSalesNextMonth / $expectedOrdersNextMonth : 0); ?></strong></div>
          <div class="forecast-summary-item"><span>Forecast Accuracy</span><strong><?php echo $forecastAccuracy !== null ? $forecastAccuracy . '%' : 'N/A'; ?></strong></div>
        </div>
        <a href="forecast_details.php" class="btn view-details-btn">View Forecast Details</a>
      </div>
    </div>

  </div>
</main>

<script>
  const forecastMonthLabels = <?php echo json_encode($monthLabels); ?>;
  const forecastActualData = <?php echo json_encode(array_values($actualValues)); ?>;
  const forecastPredictedData = <?php echo json_encode($forecastValues); ?>;
  const forecastCategoryLabels = <?php echo json_encode(array_column($categoryBreakdown, 'name')); ?>;
  const forecastCategoryData = <?php echo json_encode(array_column($categoryBreakdown, 'share')); ?>;
  const forecastCategoryTotal = <?php echo json_encode(formatCurrency($categoryForecastTotal)); ?>;
</script>

<?php include "../includes/footer.php"; ?>