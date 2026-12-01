<?php

include "../includes/db.php";
include "../includes/session.php";

$sale_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$sale = null;

if ($sale_id > 0) {
    $result = mysqli_query($conn, "
        SELECT s.*, c.customer_name, c.phone, c.email, c.address
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.customer_id
        WHERE s.sale_id = $sale_id
        LIMIT 1
    ");
    $sale = $result ? mysqli_fetch_assoc($result) : null;
}

if (!$sale) {
    echo "<h3 style='font-family:sans-serif; text-align:center; margin-top:60px;'>Invoice not found.</h3>";
    exit;
}

$items = mysqli_query($conn, "
    SELECT si.*, p.product_name, c.category_name
    FROM sale_items si
    LEFT JOIN products p ON si.product_id = p.product_id
    LEFT JOIN categories c ON p.category_id = c.category_id
    WHERE si.sale_id = $sale_id
");

$companyName = getSetting($conn, 'company_name', SITE_NAME);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Invoice - <?php echo e($sale['invoice_no']); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/invoice.css">
</head>

<body>

    <div class="invoice-page">
        <div class="invoice-toolbar no-print">
            <a href="sales.php" class="btn back-btn">
                <i class="bi bi-arrow-left"></i> Back to Sales
            </a>

            <div class="d-flex gap-2">
                <button type="button" class="btn download-pdf-btn" onclick="window.print()">
                    <i class="bi bi-download"></i> Download PDF
                </button>
                <button type="button" class="btn print-btn" onclick="window.print()">
                    <i class="bi bi-printer"></i> Print
                </button>
            </div>
        </div>

        <div class="invoice-card">

            <div class="invoice-header">
                <div class="invoice-brand">
                    <img src="../assets/images/logo-image.png" alt="Logo" onerror="this.style.display='none'">
                    <div>
                        <h4><?php echo e($companyName); ?></h4>
                        <p>Invoice</p>
                    </div>
                </div>

                <h2 class="invoice-title">INVOICE</h2>
            </div>

            <div class="invoice-meta-row">
                <div class="invoice-to">
                    <h6>Invoice To</h6>
                    <h5><?php echo e($sale['customer_name'] ?? 'Walk-in Customer'); ?></h5>
                    <?php if (!empty($sale['address'])) { ?>
                        <p><?php echo nl2br(e($sale['address'])); ?></p>
                    <?php } ?>
                    <?php if (!empty($sale['phone'])) { ?>
                        <p>Phone: <?php echo e($sale['phone']); ?></p>
                    <?php } ?>
                    <?php if (!empty($sale['email'])) { ?>
                        <p>Email: <?php echo e($sale['email']); ?></p>
                    <?php } ?>
                </div>

                <div class="invoice-details">
                    <h6>Invoice Details</h6>
                    <div class="detail-row"><span>Invoice ID</span><strong><?php echo e($sale['invoice_no']); ?></strong></div>
                    <div class="detail-row"><span>Invoice Date</span><strong><?php echo formatDate($sale['sale_date']); ?></strong></div>
                    <div class="detail-row"><span>Payment Method</span><strong><?php echo e($sale['payment_method']); ?></strong></div>
                    <div class="detail-row">
                        <span>Status</span>
                        <strong><span class="status <?php echo strtolower($sale['payment_status']); ?>"><?php echo e($sale['payment_status'] == 'Paid' ? 'Completed' : $sale['payment_status']); ?></span></strong>
                    </div>
                </div>
            </div>

            <div class="invoice-items">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Qty</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i = 1; while ($item = mysqli_fetch_assoc($items)) { ?>
                            <tr>
                                <td><?php echo $i++; ?></td>
                                <td><?php echo e($item['product_name'] ?? 'N/A'); ?></td>
                                <td><?php echo e($item['category_name'] ?? 'N/A'); ?></td>
                                <td><?php echo formatCurrency($item['unit_price']); ?></td>
                                <td><?php echo (int) $item['quantity']; ?></td>
                                <td class="text-end"><?php echo formatCurrency($item['subtotal']); ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <div class="invoice-footer-row">
                <div class="thank-you-box">
                    <i class="bi bi-bag-check"></i>
                    <div>
                        <strong>Thank you for your purchase!</strong>
                        <p>We appreciate your business.</p>
                    </div>
                </div>

                <div class="invoice-totals">
                    <div class="total-row"><span>Subtotal</span><span><?php echo formatCurrency($sale['subtotal']); ?></span></div>
                    <div class="total-row"><span>Discount</span><span><?php echo formatCurrency($sale['discount']); ?></span></div>
                    <div class="total-row"><span>Tax</span><span><?php echo formatCurrency($sale['tax']); ?></span></div>
                    <div class="total-row grand"><span>Total Amount</span><span><?php echo formatCurrency($sale['grand_total']); ?></span></div>
                </div>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>
