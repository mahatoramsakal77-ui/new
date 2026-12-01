<?php

// =====================================================
// Application Configuration
// =====================================================

// Show errors while developing. Set to 0 on a live server.
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Site Info
define('SITE_NAME', 'Sales Forecasting & Management System');
define('SITE_SHORT_NAME', 'Sales Forecasting');
define('APP_CURRENCY_SYMBOL', 'Rs.');
define('DEFAULT_TIMEZONE', 'Asia/Kathmandu');

date_default_timezone_set(DEFAULT_TIMEZONE);

// Base Paths (relative, used from files inside /admin, /ajax, root)
define('BASE_URL', '/SalesForecast/');
define('UPLOADS_PATH', __DIR__ . '/../assets/uploads/');

?>
