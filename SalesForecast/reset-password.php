<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/includes/db.php';
if (isset($_SESSION['user_id'])) {
    header('Location: ' . (((string)($_SESSION['role'] ?? 'Staff') === 'Admin') ? 'admin/dashboard.php' : 'user/dashboard.php'));
    exit();
}
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$resetDir = __DIR__ . '/storage/password_resets';
$token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$error = '';
$success = '';
$record = null;

if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    $error = 'This password reset link is invalid or incomplete.';
} else {
    $tokenHash = hash('sha256', $token);
    $file = $resetDir . '/' . $tokenHash . '.json';
    if (is_file($file)) {
        $decoded = json_decode((string)@file_get_contents($file), true);
        if (is_array($decoded) && (int)($decoded['expires_at'] ?? 0) >= time()) {
            $record = $decoded;
        } else {
            @unlink($file);
            $error = 'This password reset link has expired. Please request a new one.';
        }
    } else {
        $error = 'This password reset link is invalid or has already been used.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $record) {
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        $error = 'Your session has expired. Please refresh the page and try again.';
    } elseif (strlen($password) < 6 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $error = 'Password must be at least 6 characters and contain letters and numbers.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, 'UPDATE users SET password = ? WHERE user_id = ? LIMIT 1');
        if ($stmt) {
            $uid = (int)$record['user_id'];
            mysqli_stmt_bind_param($stmt, 'si', $hash, $uid);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        } else $ok = false;
        if ($ok) {
            @unlink($file); // one-time token
            $success = 'Password reset successfully. You can now login with your new password.';
            $record = null;
        } else {
            $error = 'Unable to reset the password right now. Please try again.';
        }
    }
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password | Sales Forecasting System</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"><link rel="stylesheet" href="assets/css/login.css">
<style>.reset-status{font-size:14px;margin-bottom:15px}.password-help{font-size:12px;color:#6b7280;margin-top:7px}.password-toggle{cursor:pointer}.success-message{color:#059669;font-size:14px;margin-bottom:15px}.reset-login{margin-top:25px;text-align:center;font-size:15px}.reset-login a{text-decoration:none;color:#4338CA;font-weight:600}.back-login{margin-top:18px;text-align:center;font-size:15px}.back-login a{text-decoration:none;color:#4338CA;font-weight:600}</style>
</head><body><div class="container-fluid p-0"><div class="row g-0 vh-100">
<div class="left-panel col-lg-5"><h2 class="welcome-title">Create a New Password</h2><p class="sub-tiltle">Choose a secure password for your account</p><img src="assets/images/login-banner.png" class="img-fluid login-image" alt="Dashboard Illustration"><p class="quote">"Good decisions come from good data. Better data comes from a better system."</p></div>
<div class="right-panel col-lg-7"><div class="login-container"><div class="logo-box"><img src="assets/images/logo.png" alt="logo" class="logo"><div class="logo-text"><h4>Sales Forecasting</h4><p>Management System</p></div></div><div class="login-heading"><p>Set a new password</p></div>
<?php if ($error): ?><p class="error-message"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
<?php if ($success): ?><p class="success-message"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p><div class="reset-login"><a href="login.php">Go to Login</a></div><?php endif; ?>
<?php if ($record): ?><form method="post" id="resetForm"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
<div class="form-group"><label for="password">New Password</label><div class="input-group"><span class="input-group-text"><i class="bi bi-lock"></i></span><input type="password" class="form-control" id="password" name="password" minlength="6" maxlength="255" required autocomplete="new-password" placeholder="Enter your new password"><button type="button" class="input-group-text password-toggle" data-target="password"><i class="bi bi-eye-slash"></i></button></div><div class="password-help">Minimum 6 characters, including at least 1 letter and 1 number.</div></div>
<div class="form-group mt-4"><label for="confirm_password">Confirm Password</label><div class="input-group"><span class="input-group-text"><i class="bi bi-shield-lock"></i></span><input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="6" maxlength="255" required autocomplete="new-password" placeholder="Re-enter your new password"><button type="button" class="input-group-text password-toggle" data-target="confirm_password"><i class="bi bi-eye-slash"></i></button></div></div>
<button type="submit" class="btn login-btn">Reset Password</button><div class="back-login"><a href="login.php"><i class="bi bi-arrow-left"></i> Back to Login</a></div></form><?php elseif (!$success): ?><div class="reset-login"><a href="forgot-password.php">Request a new reset link</a></div><?php endif; ?>
</div></div></div></div>
<script>document.querySelectorAll('.password-toggle').forEach(function(btn){btn.addEventListener('click',function(){const input=document.getElementById(btn.dataset.target),icon=btn.querySelector('i');const show=input.type==='password';input.type=show?'text':'password';icon.classList.toggle('bi-eye',show);icon.classList.toggle('bi-eye-slash',!show);});});</script>
</body></html>
