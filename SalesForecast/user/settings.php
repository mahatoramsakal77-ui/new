<?php

include "../includes/db.php";
include "../includes/session.php";
$isStaffUser = ((string)($_SESSION["role"] ?? "Staff") !== "Admin");

$result = mysqli_query($conn, "SELECT * FROM settings WHERE setting_id = 1 LIMIT 1");
$settings = $result && mysqli_num_rows($result) > 0 ? mysqli_fetch_assoc($result) : [];

$company_name = $settings['company_name'] ?? SITE_NAME;
$currency     = $settings['currency'] ?? 'INR (₹)';
$date_format  = $settings['date_format'] ?? 'd/m/Y';
$timezone     = $settings['timezone'] ?? 'Asia/Kolkata';
$items_per_page = $settings['items_per_page'] ?? 10;
$enable_notifications = isset($settings['enable_notifications']) ? (int) $settings['enable_notifications'] : 1;
$maintenance_mode = isset($settings['maintenance_mode']) ? (int) $settings['maintenance_mode'] : 0;
$company_phone = $settings['company_phone'] ?? '';
$company_email = $settings['company_email'] ?? '';
$company_address = $settings['company_address'] ?? '';
$tax = $settings['tax'] ?? '0.00';

include "../includes/header.php";
include "../includes/sidebar.php";
include "../includes/navbar.php";

?>

<main class="main-content">
  <div class="settings-container">

    <!-- Page Header -->
    <div class="page-header">
      <h2>Settings</h2>
    </div>

    <div class="settings-layout">

      <!-- Tabs -->
      <div class="settings-tabs">
        <button type="button" class="tab-item active" data-tab="general">General Settings</button>
        <button type="button" class="tab-item" data-tab="company">Company Settings</button>
        <button type="button" class="tab-item" data-tab="email">Email Settings</button>
        <button type="button" class="tab-item" data-tab="payment">Payment Settings</button>
        <button type="button" class="tab-item" data-tab="notification">Notification</button>
        <button type="button" class="tab-item" data-tab="backup">Backup Settings</button>
      </div>

      <!-- Panels -->
      <div class="settings-panel">

        <!-- General Settings -->
        <div class="tab-pane active" id="tab-general">
          <h5>General Settings</h5>

          <form id="settingsForm">

            <div class="mb-3">
              <label class="form-label">System Name</label>
              <input type="text" name="company_name" class="form-control custom-input" value="<?php echo e($company_name); ?>">
            </div>

            <div class="mb-3">
              <label class="form-label">Currency</label>
              <select name="currency" class="form-select custom-input">
                <?php foreach (["INR (₹)", "USD ($)", "NPR (Rs.)", "EUR (€)", "GBP (£)"] as $cur) { ?>
                  <option value="<?php echo e($cur); ?>" <?php echo ($currency == $cur) ? "selected" : ""; ?>><?php echo e($cur); ?></option>
                <?php } ?>
              </select>
            </div>

            <div class="mb-3">
              <label class="form-label">Date Format</label>
              <select name="date_format" class="form-select custom-input">
                <?php foreach (["d/m/Y", "m/d/Y", "Y-m-d", "d M, Y"] as $fmt) { ?>
                  <option value="<?php echo e($fmt); ?>" <?php echo ($date_format == $fmt) ? "selected" : ""; ?>><?php echo e($fmt); ?></option>
                <?php } ?>
              </select>
            </div>

            <div class="mb-3">
              <label class="form-label">Time Zone</label>
              <select name="timezone" class="form-select custom-input">
                <?php foreach (["Asia/Kolkata", "Asia/Kathmandu", "Asia/Dubai", "UTC", "Asia/Singapore"] as $tz) { ?>
                  <option value="<?php echo e($tz); ?>" <?php echo ($timezone == $tz) ? "selected" : ""; ?>><?php echo e($tz); ?></option>
                <?php } ?>
              </select>
            </div>

            <div class="mb-4">
              <label class="form-label">Items Per Page</label>
              <select name="items_per_page" class="form-select custom-input">
                <?php foreach ([5, 10, 20, 50, 100] as $n) { ?>
                  <option value="<?php echo $n; ?>" <?php echo ($items_per_page == $n) ? "selected" : ""; ?>><?php echo $n; ?></option>
                <?php } ?>
              </select>
            </div>

            <div class="toggle-row">
              <div>
                <h6>Enable Notifications</h6>
                <p>Receive alerts for new orders, low stock and more.</p>
              </div>
              <label class="switch">
                <input type="checkbox" name="enable_notifications" value="1" <?php echo $enable_notifications ? "checked" : ""; ?>>
                <span class="slider"></span>
              </label>
            </div>

            <div class="toggle-row">
              <div>
                <h6>Maintenance Mode</h6>
                <p>Temporarily disable access for non-admin users.</p>
              </div>
              <label class="switch">
                <input type="checkbox" name="maintenance_mode" value="1" <?php echo $maintenance_mode ? "checked" : ""; ?>>
                <span class="slider"></span>
              </label>
            </div>

            <button type="submit" class="btn save-settings-btn">Save Changes</button>
          </form>
        </div>

        <div class="tab-pane" id="tab-company">
          <h5>Company Settings</h5>
          <p class="settings-help">These details are used across invoices, reports and company information.</p>
          <form id="settingsFormCompany">
            <div class="mb-3"><label class="form-label">Company Phone</label><input type="text" name="company_phone" class="form-control custom-input" value="<?php echo e($company_phone); ?>" placeholder="e.g. 9812345678" maxlength="14"></div>
            <div class="mb-3"><label class="form-label">Company Email</label><input type="email" name="company_email" class="form-control custom-input" value="<?php echo e($company_email); ?>" placeholder="e.g. name@example.com" maxlength="100"></div>
            <div class="mb-4"><label class="form-label">Company Address</label><textarea name="company_address" class="form-control custom-input" rows="4" maxlength="500" placeholder="Enter your company address"><?php echo e($company_address); ?></textarea></div>
            <button type="submit" class="btn save-settings-btn">Save Company Details</button>
          </form>
        </div>

        <div class="tab-pane" id="tab-email">
          <h5>Email Settings</h5>
          <p class="settings-help">Email delivery requires SMTP credentials. Your current database schema does not contain secure SMTP credential fields, so no fake save option is provided.</p>
          <div class="alert alert-info">Configure SMTP credentials only after adding dedicated encrypted SMTP settings to the database.</div>
        </div>

        <div class="tab-pane" id="tab-payment">
          <h5>Payment Settings</h5>
          <p class="settings-help">Set the default tax rate used by the system.</p>
          <form id="settingsFormPayment">
            <div class="mb-4"><label class="form-label">Default Tax Rate (%)</label><input type="number" name="tax" class="form-control custom-input" value="<?php echo e($tax); ?>" min="0" max="100" step="0.01" placeholder="e.g. 13"></div>
            <button type="submit" class="btn save-settings-btn">Save Payment Settings</button>
          </form>
        </div>

        <div class="tab-pane" id="tab-notification">
          <h5>Notification Preferences</h5>
          <p class="settings-help">Control whether system notifications are enabled.</p>
          <div class="toggle-row"><div><h6>System Notifications</h6><p>Receive alerts for new orders, low stock and other system events.</p></div><label class="switch"><input type="checkbox" id="notificationToggle" <?php echo $enable_notifications ? 'checked' : ''; ?>><span class="slider"></span></label></div>
          <button type="button" id="saveNotificationSettings" class="btn save-settings-btn">Save Notification Settings</button>
        </div>

        <div class="tab-pane" id="tab-backup">
          <h5>Backup Settings</h5>
          <p class="settings-help">Database backup and restore requires server-level database credentials and a verified backup location. It is intentionally not exposed as a fake one-click feature.</p>
          <div class="alert alert-warning">Before enabling automated backups, configure a secure server-side backup destination.</div>
        </div>

      </div>
    </div>
  </div>
</main>

<?php if ($isStaffUser): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.settings-container input, .settings-container select, .settings-container textarea').forEach(function (el) {
        el.disabled = true;
    });
    document.querySelectorAll('.settings-container form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
        });
    });
    document.querySelectorAll('.save-settings-btn').forEach(function (btn) {
        btn.disabled = true;
        btn.title = 'Only the Administrator can change system settings.';
    });
});
</script>
<?php endif; ?>
<?php include "../includes/footer.php"; ?>
