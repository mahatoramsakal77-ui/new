<?php
include "../includes/db.php";
include "../includes/session.php";

requireLogin();
header("Content-Type: application/json; charset=utf-8");

$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 5;
$offset = ($page - 1) * $limit;
$like = '%' . $search . '%';

$countStmt = mysqli_prepare($conn, "SELECT COUNT(*) total FROM sales s LEFT JOIN customers c ON s.customer_id=c.customer_id WHERE (s.invoice_no LIKE ? OR c.customer_name LIKE ? OR s.payment_method LIKE ? OR s.payment_status LIKE ?) " . (isStaff() ? "AND s.user_id=" . (int)currentUserId() : "") . "");
mysqli_stmt_bind_param($countStmt, 'ssss', $like, $like, $like, $like);
mysqli_stmt_execute($countStmt);
$total = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt))['total'] ?? 0);
$totalPages = max(1, (int)ceil($total / $limit));
$page = min($page, $totalPages);
$offset = ($page - 1) * $limit;

$stmt = mysqli_prepare($conn, "SELECT s.sale_id,s.invoice_no,s.sale_date,s.grand_total,s.payment_method,s.payment_status,c.customer_name FROM sales s LEFT JOIN customers c ON s.customer_id=c.customer_id WHERE (s.invoice_no LIKE ? OR c.customer_name LIKE ? OR s.payment_method LIKE ? OR s.payment_status LIKE ?) " . (isStaff() ? "AND s.user_id=" . (int)currentUserId() : "") . " ORDER BY s.sale_id DESC LIMIT ? OFFSET ?");
mysqli_stmt_bind_param($stmt, 'ssssii', $like, $like, $like, $like, $limit, $offset);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$table='';
while($row=mysqli_fetch_assoc($result)){
  $invoice=htmlspecialchars($row['invoice_no'] ?? 'N/A',ENT_QUOTES,'UTF-8');
  $customer=htmlspecialchars($row['customer_name'] ?? 'N/A',ENT_QUOTES,'UTF-8');
  $date=!empty($row['sale_date'])?date('d M, Y',strtotime($row['sale_date'])):'N/A';
  $amount=number_format((float)$row['grand_total'],2);
  $method=htmlspecialchars($row['payment_method'] ?? 'N/A',ENT_QUOTES,'UTF-8');
  $status=htmlspecialchars($row['payment_status'] ?? 'N/A',ENT_QUOTES,'UTF-8');
  $sid=(int)$row['sale_id'];
  $class=strtolower(str_replace(' ','-',$row['payment_status'] ?? ''));
  $table.="<tr><td>{$invoice}</td><td>{$customer}</td><td>{$date}</td><td>Rs. {$amount}</td><td>{$method}</td><td><span class='status {$class}'>{$status}</span></td><td><button class='action-btn sale-view' data-id='{$sid}' title='View'><i class='bi bi-eye'></i></button><button class='action-btn sale-delete' data-id='{$sid}' title='Delete'><i class='bi bi-trash'></i></button></td></tr>";
}

if($table==='') $table="<tr><td colspan='7' class='text-center py-4'>No sales found.</td></tr>";

$start=$total?($offset+1):0; $end=min($offset+$limit,$total);
echo json_encode(['status'=>'success','table'=>$table,'total'=>$total,'start'=>$start,'end'=>$end,'totalPages'=>$totalPages,'page'=>$page]);
