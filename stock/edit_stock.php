<?php
include('../config.php');
$id = intval($_GET['id']);
$q = mysqli_query($conn, "SELECT * FROM stock WHERE id=$id");
$item = mysqli_fetch_assoc($q);
?>
<div class="modal fade" id="editStockModal" tabindex="-1" class="dynamic-modal">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="editStockForm">
        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Stock Item</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
          <input type="hidden" name="id" value="<?= $item['id'] ?>">
          <div class="mb-3">
            <label class="form-label">Product Name</label>
            <input type="text" name="product_name" class="form-control" value="<?= htmlspecialchars($item['product_name']) ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Quantity</label>
            <input type="number" name="quantity" class="form-control" value="<?= $item['quantity'] ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Price</label>
            <input type="number" step="0.01" name="price" class="form-control" value="<?= $item['price'] ?>" required>
          </div>
        </div>

        <div class="modal-footer">
          <button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button>
          <button class="btn btn-orange" type="submit">Update</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.getElementById('editStockForm').addEventListener('submit', e => {
  e.preventDefault();
  const fd = new FormData(e.target);

  // ✅ correct path since update_stock_action.php is in the same folder
  fetch('update_stock_action.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
      if (res.success) {
        alert('Stock updated successfully!');
        bootstrap.Modal.getInstance(document.getElementById('editStockModal')).hide();

        // ✅ redirect to stock.php (outside this folder)
        setTimeout(() => {
          window.location.href = '../stock.php';
        }, 500);

      } else {
        alert(res.error || 'Failed to update.');
      }
    })
    .catch(err => {
      alert('Network error.');
      console.error('Fetch error:', err);
    });
});
</script>
