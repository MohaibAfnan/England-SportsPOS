
<?php

session_start();

include('config.php');
include('topbar.php');



if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}


// ===== Handle Add Customer =====
if (isset($_POST['add_customer'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $contact = mysqli_real_escape_string($conn, $_POST['contact']);
    $date = date('Y-m-d');

    $sql = "INSERT INTO customers (name, contact, created_at) VALUES ('$name', '$contact', '$date')";
    if (mysqli_query($conn, $sql)) {
        // Redirect to view_customer.php for the newly added customer
        $customer_id = mysqli_insert_id($conn);
        header("Location: view_customer.php?id=" . $customer_id);
        exit;
    } else {
        $error = "Error: " . mysqli_error($conn);
    }
}

// ===== Dashboard Stats (Yearly Reset) =====
$currentYear = date('Y');

// Customers added this year
$totalCustomers = (int)mysqli_fetch_assoc(mysqli_query(
  $conn, "SELECT COUNT(*) AS total FROM customers WHERE YEAR(created_at) = $currentYear"
))['total'];

// Products currently in stock (not yearly)
$totalProducts = (int)mysqli_fetch_assoc(mysqli_query(
  $conn, "SELECT COUNT(*) AS total FROM stock"
))['total'];

// Sales data for this year
$totalMoney = (float)mysqli_fetch_assoc(mysqli_query(
  $conn, "SELECT IFNULL(SUM(total_price),0) AS total FROM customer_products WHERE YEAR(date) = $currentYear"
))['total'];

$paidMoney = (float)mysqli_fetch_assoc(mysqli_query(
  $conn, "SELECT IFNULL(SUM(paid_amount),0) AS total FROM customer_products WHERE YEAR(date) = $currentYear"
))['total'];

$remainingMoney = $totalMoney - $paidMoney;

// Total sold quantity this year
$totalSales = (int)mysqli_fetch_assoc(mysqli_query(
  $conn, "SELECT IFNULL(SUM(quantity),0) AS total FROM customer_products WHERE YEAR(date) = $currentYear"
))['total'];

// Current stock remaining (not yearly)
$stockRemaining = (int)mysqli_fetch_assoc(mysqli_query(
  $conn, "SELECT IFNULL(SUM(quantity),0) AS total FROM stock"
))['total'];

// ===== Recent Entries =====
$limit = 5;
$entriesQuery = mysqli_query($conn, "
    SELECT cp.id, c.name, c.contact, cp.product_name, cp.quantity, cp.total_price, cp.paid_amount, cp.status, cp.date
    FROM customer_products cp
    JOIN customers c ON cp.customer_id = c.id
    ORDER BY cp.id DESC
    LIMIT $limit
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Modern Dashboard</title>
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f5f7fa; font-family: 'Poppins', sans-serif; }
        .dashboard-card { border-radius: 15px; color: #fff; padding: 25px 20px; transition: transform 0.3s, box-shadow 0.3s; cursor: pointer; position: relative; overflow: hidden; }
        .dashboard-card:hover { transform: translateY(-8px); box-shadow: 0 15px 30px rgba(0,0,0,0.15); }
        .card h5 { font-weight: 600; font-size: 18px; }
        .card h3 { font-size: 28px; font-weight: 700; }
        .card-img { position: absolute; top: 10px; right: 10px; width: 40px; height: 40px; opacity: 0.5; }

        .bg-gradient-blue { background: linear-gradient(135deg, #1e3c72, #2a5298); }
        .bg-gradient-green { background: linear-gradient(135deg, #28a745, #1e7e34); }
        .bg-gradient-orange { background: linear-gradient(135deg, #ff7f00, #e56e00); }
        .bg-gradient-purple { background: linear-gradient(135deg, #6f42c1, #4b0d90); }
        .bg-gradient-red { background: linear-gradient(135deg, #dc3545, #a71d2a); }

        .table thead { background-color: #343a40; color: white; }
        .badge-paid { background-color: #28a745; }
        .badge-partial { background-color: #ffc107; color: #212529; }
        .badge-pending { background-color: #dc3545; }


    </style>
</head>
<body>


<style>
   
        .btn-orange {
            background-color: #ff7f00;
            color: #fff;
            border: none;
        }
        .btn-orange:hover {
            background-color: #e56e00;
        }
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .card h5 {
            font-weight: 600;
        }
        .dashboard-card {
            transition: transform 0.2s ease;
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
        }
        .table thead {
            background-color: #ff7f00;
            color: white;
        }
        .modal-header {
            background-color: #000;
            color: white;
        }
</style>

<div class="container mt-5">
  <div class="row g-4 text-center">

    <div class="col-md-3">
      <div class="dashboard-card bg-gradient-blue">
        <img src="bootstrap\font\customer-care.png" class="card-img" alt="Customers">
        <h5>Total Customers</h5>
        <h3><?= $totalCustomers; ?></h3>
      </div>
    </div>

    <div class="col-md-3">
      <div class="dashboard-card bg-gradient-green">
        <img src="bootstrap\font\new-product.png" class="card-img" alt="Products">
        <h5>Total Products</h5>
        <h3><?= $totalProducts; ?></h3>
      </div>
    </div>

    <div class="col-md-3">
      <div class="dashboard-card bg-gradient-orange">
        <img src="bootstrap\font\money (1).png" class="card-img" alt="Total Money">
        <h5>Total Money</h5>
        <h3>Rs <?= number_format($totalMoney, 2); ?></h3>
      </div>
    </div>

    <div class="col-md-3">
      <div class="dashboard-card bg-gradient-purple">
        <img src="bootstrap/font/money (2).png" class="card-img" alt="Paid Money">
        <h5>Paid Money</h5>
        <h3>Rs <?= number_format($paidMoney, 2); ?></h3>
      </div>
    </div>

    <div class="col-md-3">
      <div class="dashboard-card bg-gradient-red">
        <img src="bootstrap/font/money (2).png" class="card-img" alt="Remaining">
        <h5>Remaining</h5>
        <h3>Rs <?= number_format($remainingMoney, 2); ?></h3>
      </div>
    </div>

    <div class="col-md-3">
      <div class="dashboard-card bg-gradient-green">
        <img src="bootstrap/font/new-product.png" class="card-img" alt="Total Sales">
        <h5>Total Sales</h5>
        <h3><?= $totalSales; ?></h3>
      </div>
    </div>

    <div class="col-md-3">
      <div class="dashboard-card bg-gradient-blue">
        <img src="bootstrap/font/packages.png" class="card-img" alt="Stock Remaining">
        <h5>Stock Remaining</h5>
        <h3><?= $stockRemaining; ?></h3>
      </div>
    </div>

  </div>

  <!-- Recent Entries Table -->
  <div class="card mt-5 shadow-sm">
    <div class="card-header bg-dark text-white">
      <h5 class="mb-0">Recent Sales / Entries</h5>
    </div>
    <div class="card-body p-0">
      <table class="table table-hover text-center mb-0">
        <thead>
          <tr>
            <th>Customer</th>
            <th>Contact</th>
            <th>Product</th>
            <th>Quantity</th>
            <th>Total Price</th>
            <th>Paid Amount</th>
            <th>Status</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php if (mysqli_num_rows($entriesQuery) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($entriesQuery)): ?>
              <tr>
                <td><?= htmlspecialchars($row['name']); ?></td>
                <td><?= htmlspecialchars($row['contact']); ?></td>
                <td><?= htmlspecialchars($row['product_name']); ?></td>
                <td><?= $row['quantity']; ?></td>
                <td>Rs <?= number_format($row['total_price'], 2); ?></td>
                <td>Rs <?= number_format($row['paid_amount'], 2); ?></td>
                <td>
                  <?php
                  $statusClass = $row['status'] == 'paid' ? 'badge-paid' : ($row['status'] == 'partial' ? 'badge-partial' : 'badge-pending');
                  ?>
                  <span class="badge <?= $statusClass; ?>"><?= ucfirst($row['status']); ?></span>
                </td>
                <td><?= $row['date']; ?></td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="8" class="text-muted">No entries found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>


<!-- Add Customer Modal -->
<div class="modal fade" id="addCustomerModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add New Customer</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <div class="modal-body">
          <?php if (isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
          <div class="mb-3">
            <label class="form-label">Customer Name</label>
            <input type="text" name="name" class="form-control" placeholder="Enter customer name" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Contact Number</label>
            <input type="text" name="contact" class="form-control" placeholder="Enter contact number">
          </div>
          <div class="mb-3">
            <label class="form-label">Entry Date</label>
            <input type="text" class="form-control" value="<?= date('Y-m-d'); ?>" readonly>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="add_customer" class="btn btn-orange">Add Customer</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script src="bootstrap/js/bootstrap.bundle.min.js"></script>


<!-- Fixed Footer -->
<div class="footer-brand">
  © 2025 <strong>Dev: Mohaib Afnan</strong> | Contact: 03188358361
</div>
<style>

  .footer-brand {
  position: fixed;
  bottom: 10px;
  right: 20px;
  background: rgba(92, 85, 85, 0.61);
  color: #f1f1f1;
  font-size: 11px;
  padding: 6px 14px;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
  z-index: 1000;
  backdrop-filter: blur(5px);
  transition: all 0.3s ease;
}

.footer-brand:hover {
  background: rgba(255, 140, 0, 0.85);
  color: #fff;
  transform: scale(1.03);
}

</style>

</body>
</html>
