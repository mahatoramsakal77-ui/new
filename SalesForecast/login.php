<?php

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    if ($isHttps) ini_set('session.cookie_secure', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

include "includes/db.php";

$error = "";
$success = trim((string)($_GET['registered'] ?? ''));

if (isset($_SESSION['user_id'])) {
    header("Location: " . (((string)($_SESSION['role'] ?? 'Staff') === 'Admin') ? 'admin/dashboard.php' : 'user/dashboard.php'));
    exit();
}

if(isset($_POST['login']))
{

    $login = trim((string)($_POST['login_input'] ?? ''));
    $loginEmail = strtolower($login);
    $password = (string)($_POST['password'] ?? '');

    if (!isset($_POST['csrf_token']) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)$_POST['csrf_token'])) {
        $error = 'Your session has expired. Please refresh the page and try again.';
    } elseif (empty($login) || $password === "") {
        $error = "Username/email and password are required.";
    }

    if ($error === "") {
    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE LOWER(COALESCE(email, '')) = ? OR LOWER(username) = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "ss", $loginEmail, $loginEmail);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if($result && mysqli_num_rows($result) == 1)
    {
        $user = mysqli_fetch_assoc($result);
        $validPassword = password_verify($password, $user['password']);
        // Backward compatibility for the original plaintext demo account; migrate it immediately.
        if (!$validPassword && hash_equals((string)$user['password'], (string)$password)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $up = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE user_id = ?");
            mysqli_stmt_bind_param($up, "si", $newHash, $user['user_id']);
            mysqli_stmt_execute($up);
            $validPassword = true;
        }

        if ($validPassword)
        {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            $destination = ((string)$user['role'] === 'Admin') ? 'admin/dashboard.php' : 'user/dashboard.php';
            header("Location: " . $destination);
            exit();
        } else 
        {
            $error = "Invalid username/email or password.";
        }
    }
    else
    {
        $error = "Invalid username/email or password.";
    }
    }

}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

?>


<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Sales Forecasting System</title>

    <!-- Font-Family -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/login.css">

</head>

<body>
    <div class="container-fluid p-0">

        <div class="row g-0 vh-100">

            <div class="left-panel col-lg-5">
                <!-- Left Side -->
                <h2 class="welcome-title">Welcome Back!</h2>
                <p class="sub-tiltle">Login to your account and continue</p>
                <img src="assets/images/login-banner.png" class="img-fluid login-image" alt="Dashboard Illustration">
                <p class="quote">"Good decisions come from good data. Better data comes from a better system."</p>
            </div>

            <div class="right-panel col-lg-7">
                <div class="login-container">
                    <div class="logo-box">
                        <img src="./assets/images/logo.png" alt="logo" class="logo">
                        <div class="logo-text">
                            <h4>Sales Forecasting</h4>
                            <p>Management System</p>
                        </div>
                    </div>
                    <div class="login-heading">
                        <p>Login to your account</p>
                    </div>
                    <form action="" method="POST" autocomplete="on">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                        <!-- Email label -->
                        <div class="form-group">
                            <label for="login_input">Username or Email</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-envelope"></i>
                                </span>
                                <input type="text" name="login_input" id="login_input" class="form-control"
                                    placeholder="Enter your Username or Email" maxlength="150" autocomplete="username" required>
                            </div>
                        </div>
                        <!-- password label -->
                        <div class="form-group mt-4">
                            <label for="password">Password</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-lock"></i>
                                </span>
                                <input type="password" name="password" class="form-control" id="password"
                                    placeholder="Enter your password" maxlength="255" autocomplete="current-password" required>
                                <button type="button" class="input-group-text password-toggle" id="togglePassword"
                                    aria-label="Show password" aria-pressed="false" title="Show password">
                                    <i class="bi bi-eye-slash" id="togglePasswordIcon"></i>
                                </button>
                            </div>
                        </div>
                        <!-- Remember and forgot  -->
                        <div class="login-options">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="remember">
                                <label for="remember me" class="form-check-label">Remember me</label>
                            </div>
                            <a href="forgot-password.php">
                                Forgot Password?
                            </a>
                        </div>
                        <!-- Login Button -->
                        <?php if(!empty($error)){ ?>
                        <p class="error-message"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                        <?php } ?>
                        <?php if(!empty($success)){ ?>
                        <p class="success-message"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
                        <?php } ?>
                        <button type="submit" name="login" class="btn login-btn">Login</button>

                    </form>
                    <!-- Sing-up -->
                    <div class="singup-link">
                        Don't have an account?
                        <a href="register.php">Sign Up</a>
                    </div>
                </div>

            </div>
        </div>
    </div>
    <script>
        // Password visibility toggle
        (function () {
            const password = document.getElementById('password');
            const toggle = document.getElementById('togglePassword');
            const icon = document.getElementById('togglePasswordIcon');

            if (!password || !toggle || !icon) return;

            toggle.addEventListener('click', function () {
                const isHidden = password.type === 'password';

                password.type = isHidden ? 'text' : 'password';
                icon.classList.toggle('bi-eye', isHidden);
                icon.classList.toggle('bi-eye-slash', !isHidden);

                const label = isHidden ? 'Hide password' : 'Show password';
                toggle.setAttribute('aria-label', label);
                toggle.setAttribute('title', label);
                toggle.setAttribute('aria-pressed', String(isHidden));
            });
        })();
    </script>
</body>

</html>