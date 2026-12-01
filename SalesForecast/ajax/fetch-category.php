<?php

include "../includes/db.php";
include "../includes/session.php";

requireLogin();

header("Content-Type: application/json; charset=UTF-8");

$limit = 5;
$page = max(1, (int)($_GET['page'] ?? 1));
$search = trim((string)($_GET['search'] ?? ''));
$searchSafe = mysqli_real_escape_string($conn, $search);

$whereParts = [];
if ($search !== '') {
    $whereParts[] = "(category_name LIKE '%$searchSafe%' OR description LIKE '%$searchSafe%')";
}
if (isStaff()) $whereParts[] = "user_id = " . (int)currentUserId();
$where = $whereParts ? "WHERE " . implode(" AND ", $whereParts) : "";

$countResult = mysqli_query($conn, "SELECT COUNT(category_id) AS total FROM categories $where");
if (!$countResult) {
    echo json_encode(["status"=>"error","table"=>"","start"=>0,"end"=>0,"total"=>0,"totalPages"=>0,"message"=>"Unable to load categories right now."]);
    exit;
}

$totalRecords = (int)mysqli_fetch_assoc($countResult)['total'];
$totalPages = $totalRecords > 0 ? (int)ceil($totalRecords / $limit) : 0;
if ($totalPages > 0 && $page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $limit;

$sql = "SELECT category_id, category_name, description, status FROM categories $where ORDER BY category_id DESC LIMIT $offset, $limit";
$result = mysqli_query($conn, $sql);

if (!$result) {
    echo json_encode(["status"=>"error","table"=>"","start"=>0,"end"=>0,"total"=>$totalRecords,"totalPages"=>$totalPages,"message"=>"Unable to load categories right now."]);
    exit;
}

$output = '';
$count = $offset + 1;

while ($row = mysqli_fetch_assoc($result)) {
    $id = (int)$row['category_id'];
    $name = htmlspecialchars($row['category_name'] ?? '', ENT_QUOTES, 'UTF-8');
    $description = htmlspecialchars($row['description'] ?? '', ENT_QUOTES, 'UTF-8');
    $status = htmlspecialchars($row['status'] ?? 'Inactive', ENT_QUOTES, 'UTF-8');
    $statusClass = strtolower($status) === 'active' ? 'active' : 'inactive';

    $output .= "<tr>
        <td>{$count}</td>
        <td>{$name}</td>
        <td>{$description}</td>
        <td><span class='status {$statusClass}'>{$status}</span></td>
        <td><div class='action-buttons'>
            <a href='#' class='action-btn category-edit' data-id='{$id}' title='Edit'><i class='bi bi-pencil'></i></a>
            <a href='#' class='action-btn category-view' data-id='{$id}' title='View'><i class='bi bi-eye'></i></a>
            <a href='#' class='action-btn category-delete' data-id='{$id}' title='Delete'><i class='bi bi-trash'></i></a>
        </div></td>
    </tr>";
    $count++;
}

if ($output === '') {
    $output = "<tr><td colspan='5' class='text-center py-4'>No categories found.</td></tr>";
}

$start = $totalRecords > 0 ? $offset + 1 : 0;
$end = min($offset + $limit, $totalRecords);

echo json_encode([
    "status"=>"success",
    "table"=>$output,
    "start"=>$start,
    "end"=>$end,
    "total"=>$totalRecords,
    "totalPages"=>$totalPages,
    "page"=>$page
]);
?>
