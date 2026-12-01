<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$isForecastPage = in_array($currentPage, ['forecast.php', 'forecast_details.php']);
function activeIf($page, $current) {
    return $page === $current ? 'active' : '';
}
?>
<div class="sidebar">

    <!-- Logo / Home link -->
    <a href="../home.php" class="logo home-logo-link" aria-label="Go to Home Page" style="text-decoration:none;">
        <img src="../assets/images/logo-image.png" alt="Sales Forecasting logo">
        <div class="logo-text">
            <h5>Sales Forecasting</h5>
            <p>System</p>
        </div>
    </a>

    <!-- Navigation Menu -->
    <ul class="menu">
        <li class="<?php echo activeIf('dashboard.php', $currentPage); ?>">
            <a href="dashboard.php">
                <i class="bi bi-house-door"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <li class="<?php echo activeIf('products.php', $currentPage); ?>">
            <a href="products.php">
                <i class="bi bi-box-seam"></i>
                <span>Products</span>
            </a>
        </li>

        <li class="<?php echo activeIf('categories.php', $currentPage); ?>">
            <a href="categories.php">
                <i class="bi bi-grid"></i>
                <span>Categories</span>
            </a>
        </li>

        <li class="<?php echo activeIf('customers.php', $currentPage); ?>">
            <a href="customers.php">
                <i class="bi bi-people"></i>
                <span>Customers</span>
            </a>
        </li>

        <li class="<?php echo activeIf('sales.php', $currentPage); ?>">
            <a href="sales.php">
                <i class="bi bi-cart"></i>
                <span>Sales</span>
            </a>
        </li>

        <li class="has-submenu <?php echo $isForecastPage ? 'active open' : ''; ?>">
            <a href="#" class="submenu-toggle">
                <i class="bi bi-graph-up-arrow"></i>
                <span>Forecasting</span>
                <i class="bi bi-chevron-down submenu-arrow"></i>
            </a>

            <ul class="submenu">
                <li class="<?php echo activeIf('forecast.php', $currentPage); ?>">
                    <a href="forecast.php" title="Forecast Dashboard">
                        <i class="bi bi-circle-fill submenu-dot" aria-hidden="true"></i>
                        <i class="bi bi-speedometer2 submenu-item-icon" aria-hidden="true"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="<?php echo activeIf('forecast_details.php', $currentPage); ?>">
                    <a href="forecast_details.php" title="Forecast Details">
                        <i class="bi bi-circle-fill submenu-dot" aria-hidden="true"></i>
                        <i class="bi bi-bar-chart-line submenu-item-icon" aria-hidden="true"></i>
                        <span>Forecast Details</span>
                    </a>
                </li>
            </ul>
        </li>

        <li class="<?php echo activeIf('reports.php', $currentPage); ?>">
            <a href="reports.php">
                <i class="bi bi-file-earmark-text"></i>
                <span>Reports</span>
            </a>
        </li>

        <li class="<?php echo activeIf('profile.php', $currentPage); ?>">
            <a href="profile.php">
                <i class="bi bi-person"></i>
                <span>Profile</span>
            </a>
        </li>

        <li class="<?php echo activeIf('settings.php', $currentPage); ?>">
            <a href="settings.php">
                <i class="bi bi-gear"></i>
                <span>Settings</span>
            </a>
        </li>

        <li>
            <a href="../logout.php">
                <i class="bi bi-box-arrow-right"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>
    <!-- Logout -->

</div>
