<?php
include(__DIR__ . '/../config.php');

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$filter = isset($_GET['filter']) ? mysqli_real_escape_string($conn, $_GET['filter']) : '';
$lowStockThreshold = isset($_GET['low_stock']) ? intval($_GET['low_stock']) : 10;

$sql = "SELECT * FROM stock WHERE 1";

if($search) {
    $sql .= " AND product_name LIKE '%$search%'";
}

if($filter === 'low_stock') {
    $sql .= " AND quantity <= $lowStockThreshold";
} elseif($filter === 'high_stock') {
    $sql .= " AND quantity > $lowStockThreshold";
}

$sql .= " ORDER BY id DESC";
$query = mysqli_query($conn, $sql);
?>

<table class="table table-bordered align-middle">
  <thead>
    <tr>
      <th>#</th>
      <th>Product Name</th>
      <th>Quantity</th>
      <th>Price</th>
      <th>Actions</th>
    </tr>
  </thead>
  <tbody>
    <?php if(mysqli_num_rows($query) > 0): $sn=1; ?>
      <?php while($row = mysqli_fetch_assoc($query)): ?>
        <?php $lowStockClass = ($row['quantity'] <= $lowStockThreshold) ? 'table-warning fw-bold' : ''; ?>
        <tr class="<?= $lowStockClass ?>">
          <td><?= $sn++; ?></td>
          <td><?= htmlspecialchars($row['product_name']) ?></td>
          <td><?= htmlspecialchars($row['quantity']) ?></td>
          <td><?= htmlspecialchars($row['price']) ?></td>
          <td>
  <button
    class="btn-sm custom-edit"
    data-bs-toggle="modal"
    data-bs-target="#editStockModal"
    data-id="<?= $row['id']; ?>"
    data-name="<?= htmlspecialchars($row['product_name']); ?>"
    data-quantity="<?= htmlspecialchars($row['quantity']); ?>"
    data-price="<?= htmlspecialchars($row['price']); ?>">
     Edit
  </button>

  <a href="stock/delete_stock.php?id=<?= $row['id']; ?>"
     class="btn-sm custom-delete"
     onclick="return confirm('Delete this item?');">
     Delete
  </a>
</td>

        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="5" class="text-center text-muted">No stock items found.</td></tr>
    <?php endif; ?>
  </tbody>
</table>
<style>

    /* more specific so it overrides Bootstrap */
.table .custom-edit,
.table .custom-delete {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 6px;
  font-size: 0.85rem;
  font-weight: 600;
  text-decoration: none;
  line-height: 1;
  border: none;
  cursor: pointer;
}

/* Edit button (yellow) */
.table .custom-edit {
  background: #ffc107 !important;
  color: #000 !important;
}
.table .custom-edit:hover { background: #e0a800 !important; }

/* Delete button (red) */
.table .custom-delete {
  background: #dc3545 !important;
  color: #fff !important;
}
.table .custom-delete:hover { background: #bb2d3b !important; }

/* keep spacing when multiple buttons */
.table .custom-edit + .custom-delete { margin-left: 8px; }

</style>