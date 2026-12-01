<?php

include "../includes/db.php";
include "../includes/session.php";

$uid = (int)($_SESSION["user_id"] ?? 0);

// ---------------------------------------------------
// Default summary = current month vs previous month
// (matches the default "Monthly Report" filter state)
// ---------------------------------------------------

$curStart = date('Y-m-01');
$curEnd = date('Y-m-t');

$prevStart = date('Y-m-01', strtotime('-1 month'));
$prevEnd = date('Y-m-t', strtotime('-1 month'));

function reportStats($conn, $start, $end)
{
    $ownerId = (int)($_SESSION["user_id"] ?? 0);
    $summary = mysqli_fetch_assoc(mysqli_query($conn, "
        SELECT
            COALESCE(SUM(grand_total), 0) AS total_sales,
            COUNT(sale_id) AS total_orders,
            (SELECT COUNT(*) FROM customers c WHERE DATE(c.created_at) <= '$end' AND c.user_id=" . $ownerId . ") AS total_customers,
            COALESCE(AVG(grand_total), 0) AS avg_order_value
        FROM sales
        WHERE sale_date BETWEEN '$start' AND '$end' AND user_id=" . $ownerId . "
    "));

    $profitRow = mysqli_fetch_assoc(mysqli_query($conn, "
        SELECT COALESCE(SUM((si.unit_price - p.buying_price) * si.quantity), 0) AS total_profit
        FROM sale_items si
        LEFT JOIN products p ON si.product_id = p.product_id
        LEFT JOIN sales s ON si.sale_id = s.sale_id
        WHERE s.sale_date BETWEEN '$start' AND '$end' AND s.user_id=" . $ownerId . "
    "));

    $summary['total_profit'] = $profitRow['total_profit'] ?? 0;

    return $summary;
}

$summary = reportStats($conn, $curStart, $curEnd);
$prevSummary = reportStats($conn, $prevStart, $prevEnd);

$growth = [
    "total_sales" => percentChange($summary['total_sales'], $prevSummary['total_sales']),
    "total_orders" => percentChange($summary['total_orders'], $prevSummary['total_orders']),
    "total_customers" => percentChange($summary['total_customers'], $prevSummary['total_customers']),
    "avg_order_value" => percentChange($summary['avg_order_value'], $prevSummary['avg_order_value']),
    "total_profit" => percentChange($summary['total_profit'], $prevSummary['total_profit']),
];

$totalProfit = $summary['total_profit'];

include "../includes/header.php";
include "../includes/sidebar.php";
include "../includes/navbar.php";

?>

<main class="main-content">
  <div class="reports-container">

    <!-- Page Header -->
    <div class="page-header">
      <h2>Reports</h2>
    </div>

    <!-- Report Type Cards -->
    <div class="report-type-section">
      <h5>Select Report Type</h5>

      <div class="report-type-grid">
        <div class="report-type-card" data-type="Daily">
          <div class="report-icon daily"><i class="bi bi-calendar-day"></i></div>
          <h6>Daily Report</h6>
          <p>View daily sales report</p>
        </div>

        <div class="report-type-card" data-type="Weekly">
          <div class="report-icon weekly"><i class="bi bi-calendar-week"></i></div>
          <h6>Weekly Report</h6>
          <p>View weekly sales report</p>
        </div>

        <div class="report-type-card active" data-type="Monthly">
          <div class="report-icon monthly"><i class="bi bi-calendar-month"></i></div>
          <h6>Monthly Report</h6>
          <p>View monthly sales report</p>
        </div>

        <div class="report-type-card" data-type="Yearly">
          <div class="report-icon yearly"><i class="bi bi-calendar3"></i></div>
          <h6>Yearly Report</h6>
          <p>View yearly sales report</p>
        </div>

        <div class="report-type-card" data-type="Custom">
          <div class="report-icon custom"><i class="bi bi-sliders"></i></div>
          <h6>Custom Report</h6>
          <p>Generate custom report</p>
        </div>
      </div>
    </div>

    <!-- Filters -->
    <div class="report-filters">
      <h5>Report Filters</h5>

      <form id="reportFilterForm">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
        <div class="filter-row">
          <div class="filter-item">
            <label>Report Type</label>
            <select name="report_type" id="reportTypeSelect" class="form-select custom-input">
              <option value="Daily">Daily Report</option>
              <option value="Weekly">Weekly Report</option>
              <option value="Monthly" selected>Monthly Report</option>
              <option value="Yearly">Yearly Report</option>
              <option value="Custom">Custom Report</option>
            </select>
          </div>

          <div class="filter-item" id="monthFilterWrap">
            <label>Month</label>
            <select name="month" id="monthSelect" class="form-select custom-input">
              <?php
              $months = ["January","February","March","April","May","June","July","August","September","October","November","December"];
              $currentMonth = (int) date("n");
              foreach ($months as $i => $m) {
                  $val = $i + 1;
                  $sel = ($val == $currentMonth) ? "selected" : "";
                  echo "<option value='{$val}' {$sel}>{$m}</option>";
              }
              ?>
            </select>
          </div>

          <div class="filter-item" id="customStartWrap" style="display:none;">
            <label>Start Date</label>
            <input type="date" name="start_date" id="startDate" class="form-control custom-input">
          </div>

          <div class="filter-item" id="customEndWrap" style="display:none;">
            <label>End Date</label>
            <input type="date" name="end_date" id="endDate" class="form-control custom-input">
          </div>

          <div class="filter-item">
            <label>Year</label>
            <select name="year" id="yearSelect" class="form-select custom-input">
              <?php
              $currentYear = (int) date("Y");
              for ($y = $currentYear; $y >= $currentYear - 5; $y--) {
                  echo "<option value='{$y}'>{$y}</option>";
              }
              ?>
            </select>
          </div>

          <div class="filter-item filter-btn-wrap">
            <button type="submit" class="btn generate-report-btn">
              <i class="bi bi-file-earmark-bar-graph"></i>
              Generate Report
            </button>
          </div>
        </div>
      </form>
    </div>

    <!-- Report Summary -->
    <div class="report-summary-section">
      <h5>Report Summary</h5>

      <div class="row g-4" id="reportSummaryCards">
        <div class="col-lg col-md-6">
          <div class="summary-card">
            <p>Total Sales</p>
            <h3 id="sumTotalSales"><?php echo formatCurrency($summary['total_sales']); ?></h3>
            <small id="growTotalSales" class="<?php echo $growth['total_sales'] >= 0 ? 'positive' : 'negative'; ?>">
              <?php echo ($growth['total_sales'] >= 0 ? '+' : '') . $growth['total_sales']; ?>% from last month
            </small>
          </div>
        </div>

        <div class="col-lg col-md-6">
          <div class="summary-card">
            <p>Total Orders</p>
            <h3 id="sumTotalOrders"><?php echo number_format($summary['total_orders']); ?></h3>
            <small id="growTotalOrders" class="<?php echo $growth['total_orders'] >= 0 ? 'positive' : 'negative'; ?>">
              <?php echo ($growth['total_orders'] >= 0 ? '+' : '') . $growth['total_orders']; ?>% from last month
            </small>
          </div>
        </div>

        <div class="col-lg col-md-6">
          <div class="summary-card">
            <p>Total Customers</p>
            <h3 id="sumTotalCustomers"><?php echo number_format($summary['total_customers']); ?></h3>
            <small id="growTotalCustomers" class="<?php echo $growth['total_customers'] >= 0 ? 'positive' : 'negative'; ?>">
              <?php echo ($growth['total_customers'] >= 0 ? '+' : '') . $growth['total_customers']; ?>% from last month
            </small>
          </div>
        </div>

        <div class="col-lg col-md-6">
          <div class="summary-card">
            <p>Average Order Value</p>
            <h3 id="sumAvgOrder"><?php echo formatCurrency($summary['avg_order_value']); ?></h3>
            <small id="growAvgOrder" class="<?php echo $growth['avg_order_value'] >= 0 ? 'positive' : 'negative'; ?>">
              <?php echo ($growth['avg_order_value'] >= 0 ? '+' : '') . $growth['avg_order_value']; ?>% from last month
            </small>
          </div>
        </div>

        <div class="col-lg col-md-6">
          <div class="summary-card">
            <p>Total Profit</p>
            <h3 id="sumTotalProfit"><?php echo formatCurrency($totalProfit); ?></h3>
            <small id="growTotalProfit" class="<?php echo $growth['total_profit'] >= 0 ? 'positive' : 'negative'; ?>">
              <?php echo ($growth['total_profit'] >= 0 ? '+' : '') . $growth['total_profit']; ?>% from last month
            </small>
          </div>
        </div>
      </div>
    </div>

    <!-- Recent Reports -->
    <div class="recent-reports-section">
      <div class="section-header reports-history-header">
        <h4>Recent Reports</h4>
        <div class="report-history-search">
          <i class="bi bi-search"></i>
          <input type="text" id="reportSearch" placeholder="Search reports..." autocomplete="off">
        </div>
      </div>

      <div class="table-card">
        <table class="table reports-table">
          <thead>
            <tr>
              <th>Report Name</th>
              <th>Type</th>
              <th>Generated On</th>
              <th>Generated By</th>
              <th>Actions</th>
            </tr>
          </thead>

          <tbody id="reportsTable">
            <tr><td colspan="5" style="text-align:center; padding:24px;">Loading reports...</td></tr>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</main>

<?php include "../includes/footer.php"; ?>