<?php 
include('config.php');
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Customers</title>
<link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
<style>
  body { background-color: #fefefe; font-family: 'Segoe UI'; }
  .search-bar { border-radius: 30px; padding: 10px 20px; width: 300px; }
  .card { border: none; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
  .table thead { background-color: #ff7f00; color: white; }
  .page-item.active .page-link { background-color: #ff7f00; border-color: #ff7f00; }
  .btn-orange { background-color: #ff7f00; color: white; border: none; }
  .btn-orange:hover { background-color: #e56e00; }
  .clickable-row { cursor: pointer; transition: background-color 0.2s; }
  .clickable-row:hover { background-color: #fff4e6 !important; }
</style>
</head>
<body>

<?php include('topbar.php'); ?>

<div class="container mt-4">
  <div class="card">
    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
      <h5 class="mb-0">Customer List</h5>
      <div class="d-flex align-items-center gap-2">
        <input type="text" id="searchInput" class="form-control search-bar" placeholder="Search by name or contact...">
      </div>
    </div>

    <div class="card-body">
      <table class="table table-hover text-center align-middle">
        <thead>
          <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Contact</th>
            <th>Entry Date</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="customerTable">
          <?php
          $query = "SELECT * FROM customers ORDER BY id DESC LIMIT 20";
          $result = mysqli_query($conn, $query);
          while ($row = mysqli_fetch_assoc($result)):
          ?>
          <tr class="clickable-row" data-href="view_customer.php?id=<?= $row['id']; ?>">
            <td><?= $row['id']; ?></td>
            <td><?= htmlspecialchars($row['name']); ?></td>
            <td><?= htmlspecialchars($row['contact']); ?></td>
            <td><?= $row['created_at']; ?></td>
            <td>
              <button class="btn btn-sm btn-primary editBtn"
                      data-id="<?= $row['id']; ?>"
                      data-name="<?= htmlspecialchars($row['name']); ?>"
                      data-contact="<?= htmlspecialchars($row['contact']); ?>">
                Edit
              </button>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ================== ADD CUSTOMER MODAL ================== -->
<div class="modal fade" id="addCustomerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title">Add New Customer</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="addCustomerForm">
          <div class="mb-3">
            <label class="form-label">Customer Name</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Contact</label>
            <input type="text" name="contact" class="form-control" required>
          </div>
          <button type="submit" class="btn btn-orange w-100">Add Customer</button>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- ================== UPDATE CUSTOMER MODAL ================== -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title">Update Customer</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="updateCustomerForm">
          <input type="hidden" name="id" id="cust_id">
          <div class="mb-3">
            <label class="form-label">Customer Name</label>
            <input type="text" class="form-control" id="cust_name" name="name" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Contact</label>
            <input type="text" class="form-control" id="cust_contact" name="contact" required>
          </div>
          <button type="submit" class="btn btn-warning w-100">Save Changes</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="bootstrap/js/bootstrap.bundle.min.js"></script>
<script>
// ===== Real-Time Search =====
document.getElementById('searchInput').addEventListener('keyup', function() {
  let search = this.value.trim();
  fetch('customers_search.php?search=' + encodeURIComponent(search))
    .then(res => res.text())
    .then(data => {
      document.getElementById('customerTable').innerHTML = data;
    });
});

// ===== Add Customer (AJAX) =====
document.getElementById('addCustomerForm').addEventListener('submit', function(e) {
  e.preventDefault();
  let formData = new FormData(this);

  fetch('add_customer.php', { method: 'POST', body: formData })
    .then(res => res.text())
    .then(data => {
      alert(data);
      document.querySelector('#addCustomerModal .btn-close').click();
      document.getElementById('searchInput').dispatchEvent(new Event('keyup')); // Refresh
      this.reset();
    });
});

// ===== Global Click Handling =====
document.addEventListener('click', function(e) {
  const editBtn = e.target.closest('.editBtn');
  const row = e.target.closest('.clickable-row');

  // Open Edit Modal
  if (editBtn) {
    e.stopPropagation(); // Prevent row navigation
    document.getElementById('cust_id').value = editBtn.dataset.id;
    document.getElementById('cust_name').value = editBtn.dataset.name;
    document.getElementById('cust_contact').value = editBtn.dataset.contact;
    new bootstrap.Modal(document.getElementById('editModal')).show();
    return;
  }

  // Navigate to view_customer
  if (row && !e.target.classList.contains('editBtn')) {
    window.location.href = row.dataset.href;
  }
});

// ===== Update Customer (AJAX) =====
document.getElementById('updateCustomerForm').addEventListener('submit', function(e) {
  e.preventDefault();
  let formData = new FormData(this);

  fetch('update_customer.php', { method: 'POST', body: formData })
    .then(res => res.text())
    .then(data => {
      alert(data);
      document.querySelector('#editModal .btn-close').click();
      document.getElementById('searchInput').dispatchEvent(new Event('keyup'));
    });
});
</script>

</body>
</html>
