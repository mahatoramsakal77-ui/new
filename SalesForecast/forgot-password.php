<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/includes/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . (((string)($_SESSION['role'] ?? 'Staff') === 'Admin') ? 'admin/dashboard.php' : 'user/dashboard.php'));
    exit();
}

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$error = '';
$success = '';
$resetDir = __DIR__ . '/storage/password_resets';
if (!is_dir($resetDir)) @mkdir($resetDir, 0700, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        $error = 'Your session has expired. Please refresh the page and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT user_id, full_name, email FROM users WHERE LOWER(email)=LOWER(?) LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);
            $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
        } else {
            $user = null;
        }

        // Always show the same public response so account existence is not disclosed.
        $success = 'If an account exists for this email, password reset instructions have been sent to the registered email address.';

        if ($user && !empty($user['email'])) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expires = time() + 1800; // 30 minutes
            $record = [
                'user_id' => (int)$user['user_id'],
                'token_hash' => $tokenHash,
                'expires_at' => $expires,
                'created_at' => time()
            ];
            // Remove old reset files before writing the new one.
            foreach (glob($resetDir . '/*.json') ?: [] as $old) {
                @unlink($old);
            }
            $file = $resetDir . '/' . $tokenHash . '.json';
            @file_put_contents($file, json_encode($record, JSON_UNESCAPED_SLASHES), LOCK_EX);

            $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\');
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $resetUrl = $scheme . '://' . $host . $base . '/reset-password.php?token=' . urlencode($token);
            $subject = 'Sales Forecasting System - Password Reset';
            $message = "Hello " . ($user['full_name'] ?: 'User') . ",\n\nUse this link to reset your password:\n" . $resetUrl . "\n\nThis link expires in 30 minutes. If you did not request this, you can ignore this email.\n";
            $headers = "From: noreply@localhost\r\nContent-Type: text/plain; charset=UTF-8\r\n";
            $mailSent = @mail($user['email'], $subject, $message, $headers);

            // XAMPP/local development needs a usable reset flow even when SMTP/mail is
            // unavailable. Open the generated one-time reset URL directly on
            // localhost. The token is never printed on this page. On a real
            // server, reset links are delivered by email only.
            $hostName = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
            $isLocalHost = in_array(preg_replace('/:\d+$/', '', $hostName), ['localhost', '127.0.0.1', '::1'], true);

            if ($isLocalHost && is_file($file)) {
                header('Location: ' . $resetUrl);
                exit();
            }

            if (!$mailSent) {
                // Remove the unused token when the mail transport is unavailable
                // outside localhost, where a direct reset link must not be exposed.
                @unlink($file);
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password | Sales Forecasting System</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="assets/css/login.css">
</head>
<body>
<div class="container-fluid p-0"><div class="row g-0 vh-100">
<div class="left-panel col-lg-5">
<h2 class="welcome-title">Forgot Your Password?</h2><p class="sub-tiltle">Reset your password and get back to your account</p>
<img src="assets/images/login-banner.png" class="img-fluid login-image" alt="Dashboard Illustration">
<p class="quote">"Good decisions come from good data. Better data comes from a better system."</p>
</div>
<div class="right-panel col-lg-7"><div class="login-container">
<div class="logo-box"><img src="assets/images/logo.png" alt="logo" class="logo"><div class="logo-text"><h4>Sales Forecasting</h4><p>Management System</p></div></div>
<div class="login-heading"><p>Reset your password</p></div>
<?php if ($error): ?><p class="error-message"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
<?php if ($success): ?><p class="success-message"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
<form method="post" autocomplete="email">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
<div class="form-group"><label for="email">Email Address</label><div class="input-group"><span class="input-group-text"><i class="bi bi-envelope"></i></span><input type="email" id="email" name="email" class="form-control" placeholder="Enter your registered email" maxlength="100" required autocomplete="email" value="<?php echo htmlspecialchars((string)($_POST['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"></div></div>

<button type="submit" class="btn login-btn">Send Reset Link</button>
</form>
<div class="singup-link"><a href="login.php">Back to Login</a></div>
</div></div>
</div></div>
</body></html>
