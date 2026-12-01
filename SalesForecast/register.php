<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/includes/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . (((string)($_SESSION['role'] ?? 'Staff') === 'Admin') ? 'admin/dashboard.php' : 'user/dashboard.php'));
    exit();
}

$error = '';
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        $error = 'Your session has expired. Please refresh and try again.';
    } elseif (!preg_match('/^[A-Za-z][A-Za-z .\'-]{1,99}$/', $fullName)) {
        $error = 'Please enter a valid full name.';
    } elseif (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
        $error = 'Username must be 3–50 characters and use letters, numbers or underscore.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $error = 'Password must be at least 6 characters and contain letters and numbers.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $check = mysqli_prepare($conn, 'SELECT user_id FROM users WHERE LOWER(username)=LOWER(?) OR LOWER(email)=LOWER(?) LIMIT 1');
        mysqli_stmt_bind_param($check, 'ss', $username, $email);
        mysqli_stmt_execute($check);
        $exists = mysqli_fetch_assoc(mysqli_stmt_get_result($check));
        mysqli_stmt_close($check);
        if ($exists) {
            $error = 'Username or email is already registered. Please choose another one.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, username, email, password, role) VALUES (?, ?, ?, ?, 'Staff')");
            if (!$stmt) {
                $error = 'Unable to create the account right now. Please try again.';
            } else {
                mysqli_stmt_bind_param($stmt, 'ssss', $fullName, $username, $email, $hash);
                if (mysqli_stmt_execute($stmt)) {
                    $newId = mysqli_insert_id($conn);
                    mysqli_stmt_close($stmt);
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $newId;
                    $_SESSION['username'] = $username;
                    $_SESSION['role'] = 'Staff';
                    header('Location: user/dashboard.php');
                    exit();
                }
                mysqli_stmt_close($stmt);
                $error = 'Account could not be created. Please try again.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | Sales Forecasting System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/register.css">
</head>
<body>
<div class="container-fluid p-0">
    <div class="row g-0 register-page">
        <div class="register-left col-lg-5">
            <h2 class="welcome-title">Create Your Account!</h2>
            <p class="sub-title">Join the system and manage your work easily</p>
            <img src="assets/images/login-banner.png" class="img-fluid register-image" alt="Dashboard Illustration">
            <p class="quote">"Good decisions come from good data. Better data comes from a better system."</p>
        </div>

        <div class="register-right col-lg-7">
            <div class="register-container">
                <div class="register-logo-box">
                    <img src="assets/images/logo.png" alt="Sales Forecasting logo" class="register-logo">
                    <div class="register-logo-text">
                        <h4>Sales Forecasting</h4>
                        <p>Management System</p>
                    </div>
                </div>

                <div class="register-heading">
                    <h3>Create Staff Account</h3>
                    <p>Create your account and access your own panel</p>
                </div>

                <?php if($error): ?>
                    <div class="alert alert-danger py-2 register-error" role="alert"><?=htmlspecialchars($error,ENT_QUOTES,'UTF-8')?></div>
                <?php endif; ?>

                <form method="post" novalidate autocomplete="on" id="registerForm">
                    <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['csrf_token'],ENT_QUOTES,'UTF-8')?>">

                    <div class="register-form-group">
                        <label for="full_name">Full Name</label>
                        <div class="register-input-group">
                            <span class="input-icon"><i class="bi bi-person"></i></span>
                            <input class="register-input" id="full_name" name="full_name" type="text" maxlength="100" required autocomplete="name" placeholder="Enter your full name" value="<?=htmlspecialchars($_POST['full_name']??'',ENT_QUOTES,'UTF-8')?>">
                        </div>
                    </div>

                    <div class="register-form-group">
                        <label for="username">Username</label>
                        <div class="register-input-group">
                            <span class="input-icon"><i class="bi bi-person-badge"></i></span>
                            <input class="register-input" id="username" name="username" type="text" maxlength="50" required autocomplete="username" placeholder="Choose a username" value="<?=htmlspecialchars($_POST['username']??'',ENT_QUOTES,'UTF-8')?>">
                        </div>
                    </div>

                    <div class="register-form-group">
                        <label for="email">Email Address</label>
                        <div class="register-input-group">
                            <span class="input-icon"><i class="bi bi-envelope"></i></span>
                            <input class="register-input" id="email" name="email" type="email" maxlength="100" required autocomplete="email" placeholder="Enter your email address" value="<?=htmlspecialchars($_POST['email']??'',ENT_QUOTES,'UTF-8')?>">
                        </div>
                    </div>

                    <div class="register-form-group">
                        <label for="password">Password</label>
                        <div class="register-input-group">
                            <span class="input-icon"><i class="bi bi-lock"></i></span>
                            <input class="register-input" id="password" type="password" name="password" minlength="6" maxlength="255" required autocomplete="new-password" placeholder="Create a password" aria-describedby="passwordHelp passwordStatus">
                            <button type="button" class="input-icon password-toggle" id="togglePassword" aria-label="Show password" aria-pressed="false" title="Show password"><i class="bi bi-eye-slash" id="togglePasswordIcon"></i></button>
                        </div>
                        <div id="passwordHelp" class="password-help">Minimum 6 characters, including at least 1 letter and 1 number.</div>
                        <div id="passwordStatus" class="validation-status" aria-live="polite"></div>
                    </div>

                    <div class="register-form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <div class="register-input-group">
                            <span class="input-icon"><i class="bi bi-shield-lock"></i></span>
                            <input class="register-input" id="confirm_password" type="password" name="confirm_password" minlength="6" maxlength="255" required autocomplete="new-password" placeholder="Re-enter your password" aria-describedby="confirmStatus">
                            <button type="button" class="input-icon password-toggle" id="toggleConfirmPassword" aria-label="Show password" aria-pressed="false" title="Show password"><i class="bi bi-eye-slash" id="toggleConfirmIcon"></i></button>
                        </div>
                        <div id="confirmStatus" class="validation-status" aria-live="polite"></div>
                    </div>

                    <button class="register-submit" type="submit">Create Account</button>
                </form>

                <div class="register-footer">Already have an account? <a href="login.php">Login</a></div>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    const form = document.getElementById('registerForm');
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    const status = document.getElementById('passwordStatus');
    const confirmStatus = document.getElementById('confirmStatus');

    function setToggle(buttonId, inputId, iconId) {
        const button = document.getElementById(buttonId);
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        if (!button || !input || !icon) return;
        button.addEventListener('click', function () {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            icon.classList.toggle('bi-eye', show);
            icon.classList.toggle('bi-eye-slash', !show);
            const label = show ? 'Hide password' : 'Show password';
            button.setAttribute('aria-label', label);
            button.setAttribute('title', label);
            button.setAttribute('aria-pressed', String(show));
        });
    }

    function checkPassword(showEmpty) {
        const value = password.value;
        if (!value && !showEmpty) { status.textContent = ''; status.className = 'validation-status'; return true; }
        if (value.length < 6) { status.textContent = '✖ Password must be at least 6 characters.'; status.className = 'validation-status text-danger'; return false; }
        if (!/[A-Za-z]/.test(value)) { status.textContent = '✖ Add at least 1 letter.'; status.className = 'validation-status text-danger'; return false; }
        if (!/\d/.test(value)) { status.textContent = '✖ Add at least 1 number.'; status.className = 'validation-status text-danger'; return false; }
        status.textContent = '✓ Password meets the requirements.'; status.className = 'validation-status text-success';
        return true;
    }

    function checkConfirm(showEmpty) {
        const value = confirmPassword.value;
        if (!value && !showEmpty) { confirmStatus.textContent = ''; confirmStatus.className = 'validation-status'; return true; }
        if (value !== password.value) { confirmStatus.textContent = '✖ Passwords do not match.'; confirmStatus.className = 'validation-status text-danger'; return false; }
        confirmStatus.textContent = '✓ Passwords match.'; confirmStatus.className = 'validation-status text-success';
        return true;
    }

    setToggle('togglePassword', 'password', 'togglePasswordIcon');
    setToggle('toggleConfirmPassword', 'confirm_password', 'toggleConfirmIcon');
    password.addEventListener('input', function () { checkPassword(false); checkConfirm(false); });
    confirmPassword.addEventListener('input', function () { checkConfirm(false); });
    form.addEventListener('submit', function (e) {
        const passwordOK = checkPassword(true);
        const confirmOK = checkConfirm(true);
        if (!passwordOK || !confirmOK) {
            e.preventDefault();
            if (!passwordOK) password.focus(); else confirmPassword.focus();
        }
    });
})();
</script>
</body>
</html>
