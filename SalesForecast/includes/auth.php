<?php
// Central authentication helpers.
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    if ($isHttps) ini_set('session.cookie_secure', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0;
}

function currentUserId(): ?int {
    return isLoggedIn() ? (int)$_SESSION['user_id'] : null;
}

function currentRole(): string {
    return (string)($_SESSION['role'] ?? 'Staff');
}

function isAdmin(): bool {
    return currentRole() === 'Admin';
}

function requireLogin(string $redirectTo = '../login.php'): void {
    if (!isLoggedIn()) {
        header('Location: ' . $redirectTo);
        exit();
    }
}

function requireAdmin(string $redirectTo = '../login.php'): void {
    requireLogin($redirectTo);
    if (!isAdmin()) {
        http_response_code(403);
        exit('Access denied. Administrator permission is required.');
    }
}


function requireStaff(string $redirectTo = '../login.php'): void {
    requireLogin($redirectTo);
    if (isAdmin()) {
        header('Location: ../admin/dashboard.php');
        exit();
    }
}


function isStaff(): bool {
    return isLoggedIn() && !isAdmin();
}

/**
 * Returns an SQL fragment that scopes an existing entity to the logged-in
 * Staff user. Admin queries remain unscoped so the Admin Panel is unchanged.
 */
function ownerWhere(string $alias, string $column = 'user_id'): string {
    if (isAdmin()) return '';
    $alias = preg_replace('/[^A-Za-z0-9_]/', '', $alias);
    $column = preg_replace('/[^A-Za-z0-9_]/', '', $column);
    return " AND {$alias}.{$column} = " . (int)currentUserId();
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token): bool {
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
