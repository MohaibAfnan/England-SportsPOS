<?php
include(__DIR__ . '/../config.php');

$threshold = isset($_GET['low_stock']) ? intval($_GET['low_stock']) : 10;
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$filter = isset($_GET['filter']) ? mysqli_real_escape_string($conn, $_GET['filter']) : '';

$sql = "SELECT * FROM stock WHERE 1";
if($search) $sql .= " AND product_name LIKE '%$search%'";
if($filter === 'low_stock') $sql .= " AND quantity <= $threshold";
if($filter === 'high_stock') $sql .= " AND quantity > $threshold";
$sql .= " ORDER BY id DESC";

$q = mysqli_query($conn, $sql);
?>

<table class="table table-bordered table-striped">
  <thead class="table-dark">
    <tr>
      <th>#</th>
      <th>Product Name</th>
      <th>Quantity</th>
      <th>Price</th>
      <th>Total</th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody>
    <?php
    $i = 1;
    while ($r = mysqli_fetch_assoc($q)) {
        $lowStockClass = $r['quantity'] <= $threshold ? 'table-warning fw-bold' : '';
        echo "<tr class='{$lowStockClass}'>
            <td>{$i}</td>
            <td>".htmlspecialchars($r['product_name'])."</td>
            <td>".htmlspecialchars($r['quantity'])."</td>
            <td>Rs ".htmlspecialchars($r['price'])."</td>
            <td>Rs ".number_format($r['quantity'] * $r['price'],2)."</td>
            <td><button class='btn btn-sm btn-warning editStockBtn' data-id='{$r['id']}'>Edit</button></td>
        </tr>";
        $i++;
    }
    ?>
  </tbody>
</table>
