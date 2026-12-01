<?php
include "../includes/db.php";
include "../includes/session.php";

requireLogin();
header("Content-Type: application/json; charset=utf-8");

$notifications = [];
$messages = [];
$notificationsEnabled = (int)getSetting($conn, 'enable_notifications', 1) === 1;

// Low-stock products
if ($notificationsEnabled) {
$low = mysqli_query($conn, "SELECT product_id, product_name, stock FROM products WHERE status='Active' AND stock <= 5" . (isStaff() ? " AND user_id=" . (int)currentUserId() : "") . " ORDER BY stock ASC, product_name ASC LIMIT 8");
if ($low) {
    while ($r = mysqli_fetch_assoc($low)) {
        $notifications[] = [
            'title' => 'Low Stock',
            'text' => $r['product_name'] . ' has only ' . (int)$r['stock'] . ' unit(s) left.',
            'icon' => 'bi-box-seam',
            'url' => 'products.php'
        ];
    }
}
}

// Pending/partial payments
$pending = mysqli_query($conn, "SELECT invoice_no, grand_total, payment_status FROM sales s WHERE payment_status IN ('Pending','Partial') " . (isStaff() ? "AND s.user_id=" . (int)currentUserId() . " " : "") . "ORDER BY sale_date DESC, sale_id DESC LIMIT 8");
if ($pending) {
    while ($r = mysqli_fetch_assoc($pending)) {
        $messages[] = [
            'title' => $r['payment_status'] . ' Payment',
            'text' => $r['invoice_no'] . ' has an outstanding amount of Rs. ' . number_format((float)$r['grand_total'], 2) . '.',
            'icon' => 'bi-credit-card',
            'url' => 'sales.php'
        ];
    }
}

// Inactive products are informational notifications.
if ($notificationsEnabled) {
$inactive = mysqli_query($conn, "SELECT COUNT(*) AS total FROM products WHERE status='Inactive' " . (isStaff() ? "AND user_id=" . (int)currentUserId() : "") . "");
if ($inactive) {
    $n = (int)(mysqli_fetch_assoc($inactive)['total'] ?? 0);
    if ($n > 0) {
        $notifications[] = [
            'title' => 'Inactive Products',
            'text' => $n . ' product(s) are currently inactive.',
            'icon' => 'bi-slash-circle',
            'url' => 'products.php'
        ];
    }
}
}

$searchResults = [];
$search = trim($_GET['search'] ?? '');

if ($search !== '' && strlen($search) >= 2) {
    $like = '%' . $search . '%';

    // Products: name, SKU, category
    $stmt = mysqli_prepare($conn, "
        SELECT p.product_id, p.product_name, p.sku, c.category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE (p.product_name LIKE ?
           OR p.sku LIKE ?
           OR c.category_name LIKE ?)
           " . (isStaff() ? "AND p.user_id=" . (int)currentUserId() : "") . "
        ORDER BY p.product_name ASC
        LIMIT 5
    ");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'sss', $like, $like, $like);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($r = mysqli_fetch_assoc($res)) {
            $subtitle = 'Product';
            if (!empty($r['sku'])) {
                $subtitle .= ' • SKU: ' . $r['sku'];
            }
            if (!empty($r['category_name'])) {
                $subtitle .= ' • ' . $r['category_name'];
            }
            $searchResults[] = [
                'title' => $r['product_name'],
                'subtitle' => $subtitle,
                'icon' => 'bi-box-seam',
                'url' => 'products.php?global_search=' . rawurlencode($search)
            ];
        }
        mysqli_stmt_close($stmt);
    }

    // Customers: name, email, phone
    $stmt = mysqli_prepare($conn, "
        SELECT customer_id, customer_name, email, phone
        FROM customers
        WHERE (customer_name LIKE ?
           OR email LIKE ?
           OR phone LIKE ?)
           " . (isStaff() ? "AND user_id=" . (int)currentUserId() : "") . "
        ORDER BY customer_name ASC
        LIMIT 5
    ");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'sss', $like, $like, $like);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($r = mysqli_fetch_assoc($res)) {
            $subtitle = 'Customer';
            if (!empty($r['phone'])) {
                $subtitle .= ' • ' . $r['phone'];
            } elseif (!empty($r['email'])) {
                $subtitle .= ' • ' . $r['email'];
            }
            $searchResults[] = [
                'title' => $r['customer_name'],
                'subtitle' => $subtitle,
                'icon' => 'bi-people',
                'url' => 'customers.php?global_search=' . rawurlencode($search)
            ];
        }
        mysqli_stmt_close($stmt);
    }

    // Sales / invoices: invoice number or customer name
    $stmt = mysqli_prepare($conn, "
        SELECT s.sale_id, s.invoice_no, c.customer_name
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.customer_id
        WHERE (s.invoice_no LIKE ?
           OR c.customer_name LIKE ?)
           " . (isStaff() ? "AND s.user_id=" . (int)currentUserId() : "") . "
        ORDER BY s.sale_id DESC
        LIMIT 5
    ");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ss', $like, $like);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($r = mysqli_fetch_assoc($res)) {
            $subtitle = 'Sale / Invoice';
            if (!empty($r['customer_name'])) {
                $subtitle .= ' • ' . $r['customer_name'];
            }
            $searchResults[] = [
                'title' => $r['invoice_no'],
                'subtitle' => $subtitle,
                'icon' => 'bi-receipt',
                'url' => 'sales.php?global_search=' . rawurlencode($search)
            ];
        }
        mysqli_stmt_close($stmt);
    }

    // Categories: name or description
    $stmt = mysqli_prepare($conn, "
        SELECT category_id, category_name
        FROM categories
        WHERE (category_name LIKE ?
           OR description LIKE ?)
           " . (isStaff() ? "AND user_id=" . (int)currentUserId() : "") . "
        ORDER BY category_name ASC
        LIMIT 4
    ");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ss', $like, $like);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($r = mysqli_fetch_assoc($res)) {
            $searchResults[] = [
                'title' => $r['category_name'],
                'subtitle' => 'Category',
                'icon' => 'bi-tags',
                'url' => 'categories.php?global_search=' . rawurlencode($search)
            ];
        }
        mysqli_stmt_close($stmt);
    }

    // Forecasts: product name, month and year
    $stmt = mysqli_prepare($conn, "
        SELECT f.forecast_id, f.forecast_month, f.forecast_year, p.product_name
        FROM forecasts f
        LEFT JOIN products p ON f.product_id = p.product_id
        WHERE (p.product_name LIKE ?
           OR CAST(f.forecast_month AS CHAR) LIKE ?
           OR CAST(f.forecast_year AS CHAR) LIKE ?)
           " . (isStaff() ? "AND f.user_id=" . (int)currentUserId() : "") . "
        ORDER BY f.forecast_year DESC, f.forecast_month DESC, f.forecast_id DESC
        LIMIT 4
    ");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'sss', $like, $like, $like);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($r = mysqli_fetch_assoc($res)) {
            $month = (int)($r['forecast_month'] ?? 0);
            $year = (int)($r['forecast_year'] ?? 0);
            $period = ($month >= 1 && $month <= 12) ? date('M', mktime(0, 0, 0, $month, 1)) : '';
            if ($year > 0) {
                $period .= ($period !== '' ? ' ' : '') . $year;
            }
            $searchResults[] = [
                'title' => $r['product_name'] ?: 'Forecast #' . (int)$r['forecast_id'],
                'subtitle' => 'Forecast' . ($period !== '' ? ' • ' . $period : ''),
                'icon' => 'bi-graph-up-arrow',
                'url' => 'forecast.php?global_search=' . rawurlencode($search)
            ];
        }
        mysqli_stmt_close($stmt);
    }
}

echo json_encode([
    'status' => 'success',
    'notifications' => array_slice($notifications, 0, 8),
    'messages' => array_slice($messages, 0, 8),
    'search' => array_slice($searchResults, 0, 12)
], JSON_UNESCAPED_UNICODE);
