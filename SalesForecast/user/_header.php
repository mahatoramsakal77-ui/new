<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/user_guard.php';

$user = getCurrentUser($conn);
if (!$user) {
    header('Location: ../login.php');
    exit();
}
$company = getSetting($conn, 'company_name', 'Sales Forecasting System');
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="dashboard-layout">
  <?php include __DIR__ . '/_sidebar.php'; ?>

  <div class="main-content">
    <?php include __DIR__ . '/_navbar.php'; ?>

    <div class="dashboard-content">
