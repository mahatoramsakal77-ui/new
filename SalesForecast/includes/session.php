<?php
// Secure session bootstrap + authentication guard.
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    if ($isHttps) {
        ini_set('session.cookie_secure', '1');
    }
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Server-side protection for the existing Admin URL space.
// This does not alter Admin functionality; it only prevents Staff users
// from bypassing the UI by typing /admin/ URLs directly.
$requestUri = (string)($_SERVER['REQUEST_URI'] ?? '');
$scriptName = (string)($_SERVER['SCRIPT_NAME'] ?? '');
if ((strpos($requestUri, '/admin/') !== false || strpos($scriptName, '/admin/') !== false)
    && (string)($_SESSION['role'] ?? 'Staff') !== 'Admin') {
    http_response_code(403);
    exit('Access denied. Administrator permission is required.');
}

// Refresh the session cookie after a long idle period without changing the login state.
if (!isset($_SESSION['last_activity'])) {
    $_SESSION['last_activity'] = time();
} elseif (time() - (int)$_SESSION['last_activity'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['last_activity'] = time();
} else {
    $_SESSION['last_activity'] = time();
}
