<?php
require_once(__DIR__ . '/../config.php'); // Safe single include

if (!isset($_GET['id'])) {
    die("<div class='alert alert-danger'>❌ Customer ID missing.</div>");
}

$customer_id = intval($_GET['id']);
$query = "SELECT * FROM customers WHERE id = '$customer_id'";
$result = mysqli_query($conn, $query);

if (!$result || mysqli_num_rows($result) == 0) {
    die("<div class='alert alert-warning'>⚠️ Customer not found.</div>");
}

$customer = mysqli_fetch_assoc($result);

// ===== Fetch Financial Summary =====
$summaryQ = mysqli_query($conn, "
  SELECT 
    COALESCE(SUM(total_price),0) AS total_amount,
    COALESCE(SUM(paid_amount),0) AS paid_amount
  FROM customer_products
  WHERE customer_id = $customer_id
");
$summary = mysqli_fetch_assoc($summaryQ);

$total_amount = $summary['total_amount'];
$paid_amount = $summary['paid_amount'];
$remaining = $total_amount - $paid_amount;

// Determine Status Badge
if ($total_amount == 0) {
    $status_badge = "<span class='badge bg-secondary'>No Purchases</span>";
} elseif ($paid_amount >= $total_amount) {
    $status_badge = "<span class='badge bg-success'>Paid</span>";
} elseif ($paid_amount > 0) {
    $status_badge = "<span class='badge bg-warning text-dark'>Half Paid</span>";
} else {
    $status_badge = "<span class='badge bg-danger'>Unpaid</span>";
}
?>

<div class="card shadow-sm border-0 mb-4">
  <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
    <h5 class="mb-0"><i class="bi bi-person-fill me-2"></i>Customer Information</h5>
    <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editCustomerModal">
      <i class="bi bi-pencil-square"></i> Edit
    </button>
  </div>
  <div class="card-body bg-light">
    <div class="row mb-2">
      <div class="col-md-6">
        <p class="mb-1"><strong>Name:</strong> <?= htmlspecialchars($customer['name']); ?></p>
      </div>
      <div class="col-md-6">
        <p class="mb-1"><strong>Contact:</strong> <?= htmlspecialchars($customer['contact']); ?></p>
      </div>
    </div>
    <div class="row mb-2">
      <div class="col-md-6">
        <p class="mb-1"><strong>Date of Entry:</strong> <?= htmlspecialchars($customer['created_at'] ?? ''); ?></p>
      </div>
      <div class="col-md-6">
        <p class="mb-1"><strong>Status:</strong> <?= $status_badge; ?></p>
      </div>
    </div>
    <hr>
    <div class="row text-center">
      <div class="col-md-4">
        <h6 class="text-secondary mb-1">Total Purchased</h6>
        <h5 class="fw-bold text-primary"><?= number_format($total_amount, 2); ?> PKR</h5>
      </div>
      <div class="col-md-4">
        <h6 class="text-secondary mb-1">Total Paid</h6>
        <h5 class="fw-bold text-success"><?= number_format($paid_amount, 2); ?> PKR</h5>
      </div>
      <div class="col-md-4">
        <h6 class="text-secondary mb-1">Remaining</h6>
        <h5 class="fw-bold text-danger"><?= number_format($remaining, 2); ?> PKR</h5>
      </div>
    </div>
  </div>
</div>

<!-- === EDIT CUSTOMER MODAL === -->
<div class="modal fade" id="editCustomerModal" tabindex="-1" aria-labelledby="editCustomerLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 overflow-hidden">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title" id="editCustomerLabel"><i class="bi bi-pencil-square me-2"></i>Edit Customer</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body bg-light">
        <form id="editCustomerForm">
          <input type="hidden" name="id" value="<?= $customer_id; ?>">

          <div class="mb-3">
            <label class="form-label">Customer Name</label>
            <input type="text" class="form-control" name="name" value="<?= htmlspecialchars($customer['name']); ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Contact</label>
            <input type="text" class="form-control" name="contact" value="<?= htmlspecialchars($customer['contact']); ?>" required>
          </div>

          <div class="d-grid">
            <button type="submit" class="btn btn-warning fw-bold text-dark">
              <i class="bi bi-save me-1"></i>Save Changes
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- === AJAX UPDATE SCRIPT === -->
<script>
document.getElementById('editCustomerForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const formData = new FormData(this);

  fetch('update_customer.php', { method: 'POST', body: formData })
    .then(response => response.text())
    .then(data => {
      alert(data);
      location.reload();
    })
    .catch(error => alert('Error updating customer: ' + error));
});
</script>

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
