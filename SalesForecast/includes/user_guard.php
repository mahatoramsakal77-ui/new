<?php
// User/Staff area guard. Admins are kept in the existing Admin Panel.
require_once __DIR__ . '/auth.php';
requireLogin('../login.php');
if (isAdmin()) {
    header('Location: ../admin/dashboard.php');
    exit();
}
