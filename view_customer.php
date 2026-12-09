<?php
// view_customer.php
include('config.php');
if (!isset($_GET['id'])) {
    header("Location: customers.php");
    exit;
}
$customer_id = (int)$_GET['id'];

// basic customer existence check
$cq = mysqli_query($conn, "SELECT * FROM customers WHERE id = $customer_id");
if (mysqli_num_rows($cq) == 0) {
    die("Customer not found.");
}
$customer = mysqli_fetch_assoc($cq);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>View Customer - <?= htmlspecialchars($customer['name']); ?></title>
  <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">

  
</head>
<body>
<?php include('topbar.php');?>

<div class="container my-4">

  <!-- Page Header -->
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold"><i class="bi bi-person-circle me-2"></i><?= htmlspecialchars($customer['name']); ?></h3>
    <div>

      <button class="btn btn-orange" data-bs-toggle="modal" data-bs-target="#addProductModal"><i class="bi bi-plus-circle me-1"></i>Add Product</button>
    </div>
  </div>

  <!-- Customer Info -->
  <div class="card mb-4">
    <div class="card-body">
      <?php include('customer/customer_info.php'); ?>
    </div>
  </div>

  <!-- Active Products -->
<div id="active">
  <?php include('customer/products_list.php'); ?>
</div>

  <!-- Products History -->
  <div class="card mb-4">
    <div class="card-header">Products History</div>
    <div class="card-body">
      <?php include('customer/products_history.php'); ?>
    </div>
  </div>

</div>

<!-- Add Product Modal -->
<?php include('customer/add_product_modal.php'); ?>

<script src="bootstrap/js/bootstrap.bundle.min.js"></script>
<script>
  const customerId = <?= (int)$customer_id ?>;
</script>

<script>

  
</script>
</body>
</html>
