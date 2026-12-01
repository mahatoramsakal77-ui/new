<?php

include "../includes/db.php";
include "../includes/session.php";

$uid = (int)($_SESSION["user_id"] ?? 0);

$year = isset($_GET['year']) ? (int) $_GET['year'] : (int) date('Y');
$currentYear = (int) date('Y');

if ($year < $currentYear - 5 || $year > $currentYear + 2) {
    $year = $currentYear;
}

function detailForecastAverage(array $values, $periods = 3)
{
    $values = array_values(array_filter($values, function ($value) {
        return $value !== null;
    }));

    if (empty($values)) return 0;

    $values = array_slice($values, -$periods);
    return round(array_sum($values) / count($values), 2);
}

$monthNames = ["January","February","March","April","May","June","July","August","September","October","November","December"];
$actualByMonth = array_fill(1, 12, null);
$ordersByMonth = array_fill(1, 12, null);

// Pull actuals for the selected year.
$result = mysqli_query($conn, "
    SELECT MONTH(sale_date) AS m,
           COALESCE(SUM(grand_total), 0) AS total,
           COUNT(sale_id) AS orders
    FROM sales
    WHERE user_id=$uid AND YEAR(sale_date) = $year
    GROUP BY m
");

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $m = (int) $row['m'];
        $actualByMonth[$m] = (float) $row['total'];
        $ordersByMonth[$m] = (int) $row['orders'];
    }
}

// Build history before selected year so January has a real baseline.
$historyBefore = [];
$historyResult = mysqli_query($conn, "
    SELECT DATE_FORMAT(sale_date, '%Y-%m') AS ym,
           COALESCE(SUM(grand_total), 0) AS total
    FROM sales
    WHERE user_id=$uid AND sale_date < '$year-01-01'
    GROUP BY ym
    ORDER BY ym ASC
");

if ($historyResult) {
    while ($row = mysqli_fetch_assoc($historyResult)) {
        $historyBefore[] = (float) $row['total'];
    }
}

$rows = [];
$runningHistory = $historyBefore;
$accuracyValues = [];
$growthValues = [];
$totalExpected = 0;
$totalActual = 0;
$totalPredictedOrders = 0;

for ($m = 1; $m <= 12; $m++) {
    $actual = $actualByMonth[$m];
    $orders = $ordersByMonth[$m];
    $isFuture = $year > $currentYear || ($year === $currentYear && $m > (int) date('n'));

    // Forecast is generated from history before the target month.
    $forecast = detailForecastAverage($runningHistory, 3);
    $best = round($forecast * 1.10, 2);
    $worst = round($forecast * 0.90, 2);

    $growth = null;
    if ($actual !== null && !empty($runningHistory)) {
        $previous = end($runningHistory);
        if ($previous > 0) {
            $growth = percentChange($actual, $previous);
            $growthValues[] = $growth;
        }
    }

    $accuracy = null;
    if ($actual !== null && $actual > 0 && !empty($runningHistory) && $forecast > 0) {
        $accuracy = round(max(0, 1 - (abs($actual - $forecast) / $actual)) * 100, 1);
        $accuracyValues[] = $accuracy;
    }

    // Actual months become the history for later months.
    if ($actual !== null) {
        $runningHistory[] = $actual;
        $totalActual += $actual;
        $totalExpected += $actual;
        $totalPredictedOrders += (int) ($orders ?? 0);
    } else {
        // Future months use the forecast recursively.
        $runningHistory[] = $forecast;
        $totalExpected += $forecast;

        $orderHistory = array_values(array_filter($ordersByMonth, function ($v) {
            return $v !== null;
        }));
        $predictedOrders = (int) round(detailForecastAverage($orderHistory, 3));
        $totalPredictedOrders += $predictedOrders;
    }

    $rows[] = [
        'month' => $monthNames[$m - 1],
        'actual' => $actual,
        'forecast' => $forecast,
        'best' => $best,
        'worst' => $worst,
        'growth' => $growth,
        'accuracy' => $accuracy,
        'isFuture' => $isFuture
    ];
}

$avgGrowth = !empty($growthValues) ? round(array_sum($growthValues) / count($growthValues), 1) : null;
$avgAccuracy = !empty($accuracyValues) ? round(array_sum($accuracyValues) / count($accuracyValues), 1) : null;
$bestCaseTotal = array_sum(array_column($rows, 'best'));
$worstCaseTotal = array_sum(array_column($rows, 'worst'));

include "../includes/header.php";
include "../includes/sidebar.php";
include "../includes/navbar.php";

?>

<main class="main-content">
  <div class="forecast-container">

    <div class="page-header">
      <div>
        <h2>Forecast Details</h2>
        <small class="text-muted">Monthly forecast using a 3-month moving average</small>
      </div>

      <div class="forecast-filter-group">
        <form method="GET" id="yearFilterForm" class="d-flex gap-2">
          <select class="form-select custom-input" name="year" onchange="document.getElementById('yearFilterForm').submit()">
            <?php for ($y = $currentYear + 2; $y >= $currentYear - 5; $y--) { ?>
              <option value="<?php echo $y; ?>" <?php echo ($y === $year) ? 'selected' : ''; ?>><?php echo $y; ?></option>
            <?php } ?>
          </select>
        </form>
        <select class="form-select custom-input"><option>Monthly</option></select>
        <button type="button" class="btn export-btn" id="exportForecastBtn">
          <i class="bi bi-download"></i> Export
        </button>
      </div>
    </div>

    <div class="forecast-details-layout">
      <div class="monthly-forecast-chart">
        <div class="section-header"><h4>Monthly Sales Forecast — <?php echo $year; ?></h4></div>
        <div class="chart-area"><canvas id="forecastDetailsChart"></canvas></div>
      </div>

      <div class="forecast-summary-box">
        <div class="section-header"><h4>Forecast Summary</h4></div>
        <div class="forecast-summary-list">
          <div class="forecast-summary-item"><span>Total Expected Sales</span><strong><?php echo formatCurrency($totalExpected); ?></strong></div>
          <div class="forecast-summary-item"><span>Total Predicted Orders</span><strong><?php echo number_format($totalPredictedOrders); ?></strong></div>
          <div class="forecast-summary-item"><span>Best Case</span><strong class="positive"><?php echo formatCurrency($bestCaseTotal); ?></strong></div>
          <div class="forecast-summary-item"><span>Worst Case</span><strong class="negative"><?php echo formatCurrency($worstCaseTotal); ?></strong></div>
          <div class="forecast-summary-item"><span>Average Monthly Growth</span><strong class="<?php echo ($avgGrowth ?? 0) >= 0 ? 'positive' : 'negative'; ?>"><?php echo $avgGrowth !== null ? (($avgGrowth >= 0 ? '+' : '') . $avgGrowth . '%') : 'N/A'; ?></strong></div>
          <div class="forecast-summary-item"><span>Back-test Accuracy</span><strong><?php echo $avgAccuracy !== null ? $avgAccuracy . '%' : 'N/A'; ?></strong></div>
        </div>
      </div>
    </div>

    <div class="monthly-forecast-table-card">
      <div class="section-header"><h4>Monthly Forecast Table</h4></div>
      <div class="table-responsive">
        <table class="table forecast-table align-middle" id="forecastDetailsTable">
          <thead>
            <tr>
              <th>Month</th><th>Actual Sales</th><th>Forecast Sales</th><th>Best Case</th><th>Worst Case</th><th>Growth</th><th>Accuracy</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r) { ?>
              <tr>
                <td><?php echo e($r['month']); ?></td>
                <td><?php echo $r['actual'] !== null ? formatCurrency($r['actual']) : '-'; ?></td>
                <td><?php echo formatCurrency($r['forecast']); ?></td>
                <td><?php echo formatCurrency($r['best']); ?></td>
                <td><?php echo formatCurrency($r['worst']); ?></td>
                <td class="<?php echo ($r['growth'] !== null && $r['growth'] < 0) ? 'negative' : 'positive'; ?>">
                  <?php echo $r['growth'] !== null ? (($r['growth'] >= 0 ? '+' : '') . $r['growth'] . '%') : '-'; ?>
                </td>
                <td><?php echo $r['accuracy'] !== null ? $r['accuracy'] . '%' : '-'; ?></td>
              </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</main>

<script>
  const detailsMonthLabels = <?php echo json_encode(array_map(function ($m) { return substr($m, 0, 3); }, $monthNames)); ?>;
  const detailsActualData = <?php echo json_encode(array_column($rows, 'actual')); ?>;
  const detailsForecastData = <?php echo json_encode(array_column($rows, 'forecast')); ?>;
</script>

<?php include "../includes/footer.php"; ?>

<script>
  const exportButton = document.getElementById('exportForecastBtn');
  if (exportButton) {
    exportButton.addEventListener('click', function () {
      let csv = "Month,Actual Sales,Forecast Sales,Best Case,Worst Case,Growth (%),Accuracy\n";
      const table = document.getElementById('forecastDetailsTable');
      table.querySelectorAll('tbody tr').forEach(function (tr) {
        const cells = Array.from(tr.children).map(function (td) {
          return '"' + td.textContent.trim().replace(/"/g, '""') + '"';
        });
        csv += cells.join(',') + "\n";
      });

      const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
      const link = document.createElement('a');
      link.href = URL.createObjectURL(blob);
      link.download = 'forecast-details-<?php echo $year; ?>.csv';
      document.body.appendChild(link);
      link.click();
      link.remove();
      URL.revokeObjectURL(link.href);
    });
  }
</script>
