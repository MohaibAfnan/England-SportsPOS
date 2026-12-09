<?php
include('config.php');
include('topbar.php');

// ===== Pagination =====
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Optional: filter by customer
$customer_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;
$filter = $customer_id ? "WHERE c.id='$customer_id'" : "";

// ===== Fetch activity history =====
$historyQuery = mysqli_query($conn, "
    SELECT 
        c.id AS customer_id,
        c.name AS customer_name,
        c.contact AS contact,
        cp.product_name AS product,
        cp.quantity AS quantity,
        cp.total_price AS total_price,
        cp.paid_amount AS paid_amount,
        cp.status AS product_status,
        cp.date AS activity_date,
        'Purchase' AS activity_type
    FROM customer_products cp
    JOIN customers c ON cp.customer_id = c.id
    " . ($customer_id ? "WHERE c.id='$customer_id'" : "") . "
    
    UNION ALL
    
    SELECT 
        c.id AS customer_id,
        c.name AS customer_name,
        c.contact AS contact,
        NULL AS product,
        l.amount AS quantity,
        l.amount AS total_price,
        l.paid AS paid_amount,
        NULL AS product_status,
        l.entry_date AS activity_date,
        'Ledger Payment' AS activity_type
    FROM ledger l
    JOIN customers c ON l.customer_id = c.id
    " . ($customer_id ? "WHERE c.id='$customer_id'" : "") . "
    
    ORDER BY activity_date DESC
    LIMIT $start, $limit
");

// ===== Total entries for pagination =====
$totalEntriesQuery = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) AS total FROM (
        SELECT cp.id FROM customer_products cp JOIN customers c ON cp.customer_id=c.id " . ($customer_id ? "WHERE c.id='$customer_id'" : "") . "
        UNION ALL
        SELECT l.id FROM ledger l JOIN customers c ON l.customer_id=c.id " . ($customer_id ? "WHERE c.id='$customer_id'" : "") . "
    ) AS all_activities
"));
$totalEntries = $totalEntriesQuery['total'] ?? 0;
$totalPages = ceil($totalEntries / $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Full History - England Dashboard</title>
<link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background:#f5f7fa; font-family:'Poppins',sans-serif; }
.card { border-radius:15px; }
.table thead { background:#343a40; color:white; }
.badge-pending { background-color:#dc3545; }
.badge-partial { background-color:#ffc107; color:#212529; }
.badge-paid { background-color:#28a745; }
</style>
</head>
<body>

<div class="container mt-5">

    <h3 class="mb-4">Customer Activity History</h3>

    <!-- Filter by Customer -->
    <form method="GET" class="row g-3 mb-4">
        <div class="col-md-6">
            <select name="customer_id" class="form-select" onchange="this.form.submit()">
                <option value="0">-- Filter by Customer --</option>
                <?php
                $customers = mysqli_query($conn, "SELECT id,name FROM customers ORDER BY name ASC");
                while($c = mysqli_fetch_assoc($customers)) {
                    $selected = $customer_id == $c['id'] ? 'selected' : '';
                    echo "<option value='{$c['id']}' $selected>{$c['name']}</option>";
                }
                ?>
            </select>
        </div>
    </form>

    <!-- Activity Table -->
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table class="table table-hover text-center mb-0">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Contact</th>
                        <th>Activity Type</th>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Total Price</th>
                        <th>Paid Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($historyQuery) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($historyQuery)): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['customer_name']); ?></td>
                            <td><?= htmlspecialchars($row['contact']); ?></td>
                            <td><?= $row['activity_type']; ?></td>
                            <td><?= htmlspecialchars($row['product'] ?? '-'); ?></td>
                            <td><?= $row['quantity'] ?? '-'; ?></td>
                            <td>Rs <?= number_format($row['total_price'] ?? 0,2); ?></td>
                            <td>Rs <?= number_format($row['paid_amount'] ?? 0,2); ?></td>
                            <td>
                                <?php 
                                if($row['product_status']=='paid') echo '<span class="badge badge-paid">Paid</span>';
                                elseif($row['product_status']=='partial') echo '<span class="badge badge-partial">Partial</span>';
                                elseif($row['product_status']=='pending') echo '<span class="badge badge-pending">Pending</span>';
                                else echo '-';
                                ?>
                            </td>
                            <td><?= $row['activity_date']; ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="9" class="text-muted">No activity found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="card-footer">
            <nav>
                <ul class="pagination justify-content-center mb-0">
                    <?php for($i=1;$i<=$totalPages;$i++): ?>
                    <li class="page-item <?= $page==$i ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i; ?><?= $customer_id ? '&customer_id='.$customer_id : '' ?>"><?= $i; ?></a>
                    </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    </div>

</div>

<script src="bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>
