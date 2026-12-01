<?php
include "../includes/db.php";
include "../includes/session.php";

requireLogin();

$limit = 5;
$page = max(1, (int)($_GET['page'] ?? 1));
$search = trim((string)($_GET['search'] ?? ''));
$searchSafe = mysqli_real_escape_string($conn, $search);
$whereParts = [];
if ($search !== '') $whereParts[] = "(category_name LIKE '%$searchSafe%' OR description LIKE '%$searchSafe%')";
if (isStaff()) $whereParts[] = "user_id = " . (int)currentUserId();
$where = $whereParts ? "WHERE " . implode(" AND ", $whereParts) : '';

$result = mysqli_query($conn, "SELECT COUNT(category_id) AS total FROM categories $where");
if (!$result) { echo ''; exit; }
$total = (int)mysqli_fetch_assoc($result)['total'];
$totalPages = $total > 0 ? (int)ceil($total / $limit) : 0;
if ($totalPages <= 1) { echo ''; exit; }
if ($page > $totalPages) $page = $totalPages;

$output = '';
if ($page > 1) {
    $prev = $page - 1;
    $output .= "<a href='#' class='page-arrow' data-page='{$prev}'><i class='bi bi-chevron-left'></i></a>";
}

$start = $page === $totalPages ? max(1, $totalPages - 1) : $page;
$end = min($start + 1, $totalPages);
for ($i=$start; $i<=$end; $i++) {
    $active = $i === $page ? 'active' : '';
    $output .= "<a href='#' class='page-number {$active}' data-page='{$i}'>{$i}</a>";
}

if ($page < $totalPages) {
    $next = $page + 1;
    $output .= "<a href='#' class='page-arrow' data-page='{$next}'><i class='bi bi-chevron-right'></i></a>";
}

echo $output;
?>
