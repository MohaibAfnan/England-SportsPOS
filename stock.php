<?php
// stock.php
include('config.php');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Stock Management</title>
  <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      font-family: 'Segoe UI', sans-serif;
      background: #f8f9fa;
    }
    .navbar {
      background: #000;
    }
    .navbar-brand {
      color: #ff7f00 !important;
      font-weight: bold;
    }
    .btn-orange {
      background: #ff7f00;
      color: #fff;
      border: none;
      transition: 0.3s;
    }
    .btn-orange:hover {
      background: #e56e00;
    }
    .card {
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }
    .card-header {
      background: #000;
      color: #fff;
      font-weight: 600;
      font-size: 1.1rem;
      border-top-left-radius: 12px;
      border-top-right-radius: 12px;
    }
    .table thead {
      background: #ff7f00;
      color: #fff;
    }
    .form-control:focus {
      box-shadow: 0 0 0 0.2rem rgba(255,127,0,0.25);
      border-color: #ff7f00;
    }
    .action-text {
      cursor: pointer;
      margin-right: 10px;
      font-weight: 500;
    }
    .action-text.edit { color: #ff7f00; }
    .action-text.delete { color: #dc3545; }
  </style>
</head>
<body>
<?php include('topbar.php'); ?>

<div class="container my-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold">
      <img src="bootstrap/font/box.png" alt="Stock" width="20" class="me-2"> Stock Management
    </h3>
    <button class="btn btn-orange" data-bs-toggle="modal" data-bs-target="#addStockModal">
      <img src="bootstrap/font/circle.png" alt="Add" width="18" class="me-1"> Add Stock
    </button>
  </div>

  <div class="row mb-3">
    <div class="col-md-4 mb-2">
      <input type="text" id="searchName" class="form-control" placeholder="Search by Product Name">
    </div>
    <div class="col-md-4 mb-2">
      <select id="stockFilter" class="form-select">
        <option value="">All Stock</option>
        <option value="low_stock">Low Stock</option>
        <option value="high_stock">High Stock</option>
      </select>
    </div>
    <div class="col-md-4 mb-2">
      <input type="number" id="lowStockThreshold" class="form-control" placeholder="Low Stock Threshold" value="10">
    </div>
  </div>

  <!-- Stock Table -->
  <div class="card">
    <div class="card-header">Available Stock</div>
    <div class="card-body table-responsive">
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
          <?php
          $query = mysqli_query($conn, "SELECT * FROM stock ORDER BY id DESC");
          if (mysqli_num_rows($query) > 0):
            $sn = 1;
            while ($row = mysqli_fetch_assoc($query)): ?>
            <tr>
              <td><?= $sn++; ?></td>
              <td><?= htmlspecialchars($row['product_name']); ?></td>
              <td><?= htmlspecialchars($row['quantity']); ?></td>
              <td><?= htmlspecialchars($row['price']); ?></td>
              <td>
                <span class="action-text edit"
                      data-bs-toggle="modal"
                      data-bs-target="#editStockModal"
                      data-id="<?= $row['id']; ?>"
                      data-name="<?= htmlspecialchars($row['product_name']); ?>"
                      data-quantity="<?= htmlspecialchars($row['quantity']); ?>"
                      data-price="<?= htmlspecialchars($row['price']); ?>">
                  Edit
                </span>
                <a href="stock/delete_stock.php?id=<?= $row['id']; ?>" 
                   class="action-text delete" 
                   onclick="return confirm('Delete this item?');">
                  Delete
                </a>
              </td>
            </tr>
          <?php endwhile;
          else: ?>
            <tr><td colspan="5" class="text-center text-muted">No stock items found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
const searchInput = document.getElementById('searchName');
const filterSelect = document.getElementById('stockFilter');
const lowStockInput = document.getElementById('lowStockThreshold');
const cardBody = document.querySelector('.card-body');

function fetchStock() {
  const search = encodeURIComponent(searchInput.value);
  const filter = encodeURIComponent(filterSelect.value);
  const lowStock = encodeURIComponent(lowStockInput.value);

  fetch(`stock/filter_stock.php?search=${search}&filter=${filter}&low_stock=${lowStock}`)
    .then(res => res.text())
    .then(html => cardBody.innerHTML = html);
}

searchInput.addEventListener('input', fetchStock);
filterSelect.addEventListener('change', fetchStock);
lowStockInput.addEventListener('input', fetchStock);
fetchStock();
</script>

<!-- Add Stock Modal -->
<div class="modal fade" id="addStockModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <form method="post" action="stock/add_stock_action.php">
        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title">Add Multiple Stock Items</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="table-responsive">
            <table class="table table-bordered align-middle" id="stockTable">
              <thead class="table-dark">
                <tr>
                  <th>Product Name</th>
                  <th>Quantity</th>
                  <th>Unit Price</th>
                  <th>Total</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody id="stockRows">
                <tr>
                  <td><input type="text" name="item_name[]" class="form-control" required></td>
                  <td><input type="number" step="0.01" name="quantity[]" class="form-control qty" required></td>
                  <td><input type="number" step="0.01" name="unit_price[]" class="form-control price" required></td>
                  <td><input type="text" class="form-control total" readonly></td>
                  <td class="text-center">
                    <button type="button" class="btn btn-sm btn-danger removeRow">Remove</button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <button type="button" class="btn btn-outline-dark mt-2" id="addRow">Add Row</button>
          <div class="mt-3 text-end">
            <strong class="fs-5">Overall Total: </strong>
            <span id="overallTotal" class="fw-bold text-success">0.00</span>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-orange">Save All</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Stock Modal -->
<div class="modal fade" id="editStockModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="editStockForm" method="post" action="stock/update_stock_action.php">
        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title">Edit Stock</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="edit_id">
          <div class="mb-3">
            <label class="form-label">Product Name</label>
            <input type="text" class="form-control" name="product_name" id="edit_name" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Quantity</label>
            <input type="number" class="form-control" name="quantity" id="edit_quantity" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Price</label>
            <input type="number" step="0.01" class="form-control" name="price" id="edit_price" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-orange">Update</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="bootstrap/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", () => {
  const editModal = document.getElementById('editStockModal');

  // Populate modal fields
  editModal.addEventListener('show.bs.modal', event => {
    const button = event.relatedTarget;
    document.getElementById('edit_id').value = button.getAttribute('data-id');
    document.getElementById('edit_name').value = button.getAttribute('data-name');
    document.getElementById('edit_quantity').value = button.getAttribute('data-quantity');
    document.getElementById('edit_price').value = button.getAttribute('data-price');
  });

  // Handle update submission
  const form = document.getElementById('editStockForm');
  form.addEventListener('submit', e => {
    e.preventDefault();
    const fd = new FormData(form);

    fetch('stock/update_stock_action.php', { method: 'POST', body: fd })
      .then(r => {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
      })
      .then(res => {
        if (res.success) {
          alert('Stock updated successfully!');
          bootstrap.Modal.getInstance(editModal).hide();

          // ✅ Option 1: Reload entire page to reflect update
          setTimeout(() => {
            window.location.reload();
          }, 500);

          // ✅ Option 2 (alternative): Refresh only table content dynamically
          // fetchStock();

        } else {
          alert(res.error || 'Update failed.');
        }
      })
      .catch(err => {
        alert('Network error: ' + err.message);
        console.error(err);
      });
  });
});
</script>

<script>
document.addEventListener("DOMContentLoaded", () => {
  const tableBody = document.getElementById('stockRows');
  const overallTotal = document.getElementById('overallTotal');
  document.getElementById('addRow').addEventListener('click', () => {
    const row = document.createElement('tr');
    row.innerHTML = `
      <td><input type="text" name="item_name[]" class="form-control" required></td>
      <td><input type="number" step="0.01" name="quantity[]" class="form-control qty" required></td>
      <td><input type="number" step="0.01" name="unit_price[]" class="form-control price" required></td>
      <td><input type="text" class="form-control total" readonly></td>
      <td class="text-center">
        <button type="button" class="btn btn-sm btn-danger removeRow">Remove</button>
      </td>`;
    tableBody.appendChild(row);
  });

  tableBody.addEventListener('input', e => {
    if (e.target.classList.contains('qty') || e.target.classList.contains('price')) {
      const row = e.target.closest('tr');
      const qty = parseFloat(row.querySelector('.qty').value) || 0;
      const price = parseFloat(row.querySelector('.price').value) || 0;
      row.querySelector('.total').value = (qty * price).toFixed(2);
      let sum = 0;
      document.querySelectorAll('.total').forEach(t => sum += parseFloat(t.value) || 0);
      overallTotal.textContent = sum.toFixed(2);
    }
  });

  tableBody.addEventListener('click', e => {
    if (e.target.closest('.removeRow')) {
      e.target.closest('tr').remove();
      let sum = 0;
      document.querySelectorAll('.total').forEach(t => sum += parseFloat(t.value) || 0);
      overallTotal.textContent = sum.toFixed(2);
    }
  });
});
</script>

</body>
</html>
