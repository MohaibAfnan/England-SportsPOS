<?php
// customer/products_history.php
// expects $customer_id from view_customer.php
$cid = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : $customer_id;
$limit = 10;
$page = isset($_GET['page']) ? max(1,intval($_GET['page'])) : 1;
$start = ($page-1)*$limit;

// Fetch total records (paid + partial)
$totalQ = mysqli_query($conn, "
  SELECT COUNT(*) AS total 
  FROM customer_products 
  WHERE customer_id = $cid 
  AND (LOWER(status) = 'paid' OR LOWER(status) = 'partial')
");
$total = intval(mysqli_fetch_assoc($totalQ)['total']);
$pages = ceil($total/$limit);

// Fetch products sorted: partial first, then paid
$query = "
  SELECT * FROM customer_products 
  WHERE customer_id = $cid 
  AND (LOWER(status) = 'paid' OR LOWER(status) = 'partial')
  ORDER BY 
    CASE 
      WHEN LOWER(status) = 'partial' THEN 1
      WHEN LOWER(status) = 'paid' THEN 2
      ELSE 3
    END, 
    id DESC 
  LIMIT $start,$limit
";
$res = mysqli_query($conn, $query);
?>

<div class="card">
  <div class="card-body p-0">
    <table class="table table-striped mb-0">
      <thead>
        <tr>
          <th>Product Name</th>
          <th>Quantity</th>
          <th>Unit Price</th>
          <th>Total Price</th>
          <th>Paid Amount</th>
          <th>Purchase Date</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if(mysqli_num_rows($res) > 0): while($r = mysqli_fetch_assoc($res)): ?>
        <tr>
          <td><?= htmlspecialchars($r['product_name']); ?></td>
          <td><?= $r['quantity']; ?></td>
          <td>Rs <?= number_format($r['price'],2); ?></td>
          <td>Rs <?= number_format($r['total_price'],2); ?></td>
          <td>Rs <?= number_format($r['paid_amount'],2); ?></td>
          <td><?= htmlspecialchars($r['date']); ?></td>
          <td>
            <?php 
              $status = strtolower(trim($r['status']));
              if ($status === 'partial'): ?>
                <span class="badge bg-warning text-dark">Half Paid</span>
              <?php elseif ($status === 'paid'): ?>
                <span class="badge bg-success">Paid</span>
              <?php else: ?>
                <span class="badge bg-secondary"><?= ucfirst($r['status']); ?></span>
              <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; else: ?>
        <tr>
          <td colspan="7" class="text-center text-muted p-3">No payment history yet.</td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>

    <!-- Pagination -->
    <?php if($pages > 1): ?>
    <div class="p-3">
      <nav>
        <ul class="pagination mb-0">
          <?php for($i = 1; $i <= $pages; $i++): ?>
          <li class="page-item <?php if($i == $page) echo 'active'; ?>">
            <a class="page-link" href="view_customer.php?id=<?= $cid; ?>&page=<?= $i; ?>"><?= $i; ?></a>
          </li>
          <?php endfor; ?>
        </ul>
      </nav>
    </div>
    <?php endif; ?>
  </div>
</div>
