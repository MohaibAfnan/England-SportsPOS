<div class="modal fade" id="addStockModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <form id="addStockForm">
        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add Stock Items</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
          <div id="stockRows">
            <div class="stock-row row g-2 align-items-end mb-2">
              <div class="col-md-4">
                <label class="form-label">Item Name</label>
                <input type="text" name="item_name[]" class="form-control" placeholder="Enter item name" required>
              </div>
              <div class="col-md-2">
                <label class="form-label">Category</label>
                <input type="text" name="category[]" class="form-control" placeholder="Optional">
              </div>
              <div class="col-md-2">
                <label class="form-label">Quantity</label>
                <input type="number" name="quantity[]" class="form-control qty" min="1" value="1" required>
              </div>
              <div class="col-md-2">
                <label class="form-label">Unit Price</label>
                <input type="number" step="0.01" name="unit_price[]" class="form-control price" required>
              </div>
              <div class="col-md-1">
                <label class="form-label">Total</label>
                <input type="text" class="form-control total" readonly value="Rs 0.00">
              </div>
              <div class="col-md-1 text-end">
                <button type="button" class="btn btn-danger removeRow">&times;</button>
              </div>
            </div>
          </div>

          <button type="button" id="addRowBtn" class="btn btn-outline-secondary mb-3">+ Add Another</button>

          <div class="row">
            <div class="col-md-4 ms-auto">
              <label class="form-label fw-bold">Grand Total</label>
              <input type="text" id="grandTotal" class="form-control" readonly value="Rs 0.00">
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button>
          <button class="btn btn-orange" type="submit">Save Stock</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function recalcRow(row) {
  const qty = parseFloat(row.querySelector('.qty').value) || 0;
  const price = parseFloat(row.querySelector('.price').value) || 0;
  const total = qty * price;
  row.querySelector('.total').value = 'Rs ' + total.toFixed(2);
  recalcGrand();
}

function recalcGrand() {
  let sum = 0;
  document.querySelectorAll('.stock-row').forEach(r => {
    const val = parseFloat(r.querySelector('.total').value.replace('Rs ', '')) || 0;
    sum += val;
  });
  document.getElementById('grandTotal').value = 'Rs ' + sum.toFixed(2);
}

function attachRowEvents(row) {
  row.querySelector('.qty').addEventListener('input', () => recalcRow(row));
  row.querySelector('.price').addEventListener('input', () => recalcRow(row));
  row.querySelector('.removeRow').addEventListener('click', () => {
    if (document.querySelectorAll('.stock-row').length > 1) {
      row.remove();
      recalcGrand();
    } else {
      alert('At least one row is required.');
    }
  });
}

document.querySelectorAll('.stock-row').forEach(r => attachRowEvents(r));

document.getElementById('addRowBtn').addEventListener('click', () => {
  const container = document.getElementById('stockRows');
  const template = container.querySelector('.stock-row').cloneNode(true);
  template.querySelectorAll('input').forEach(i => {
    if (i.classList.contains('total')) i.value = 'Rs 0.00';
    else if (i.type === 'number') i.value = i.classList.contains('qty') ? 1 : '';
    else i.value = '';
  });
  container.appendChild(template);
  attachRowEvents(template);
});

document.getElementById('addStockForm').addEventListener('submit', e => {
  e.preventDefault();
  const fd = new FormData(e.target);
  fetch('stock/add_stock_action.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
      if (res.success) {
        alert('Stock added successfully!');
        bootstrap.Modal.getInstance(document.getElementById('addStockModal')).hide();
        refreshStockList();
      } else alert(res.error || 'Failed to add stock');
    })
    .catch(() => alert('Network error.'));
});
</script>
