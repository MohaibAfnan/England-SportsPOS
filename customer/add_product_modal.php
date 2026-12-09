<?php
// customer/add_product_modal.php

?>
<div class="modal fade" id="addProductModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <form id="addProductForm">
        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title">Add Products to <?= htmlspecialchars($customer['name']); ?></h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
          <input type="hidden" name="customer_id" value="<?= $customer_id; ?>">

          <div id="productRows">
            <div class="product-row row g-2 align-items-end mb-2">
              <div class="col-md-5 position-relative">
                <label class="form-label">Product</label>
                <input type="text" class="form-control product-search" placeholder="Search stock or type new product" autocomplete="off" required>
                <input type="hidden" class="product-id" name="product_id[]">
              </div>
              <div class="col-md-2">
                <label class="form-label">Quantity</label>
                <input type="number" class="form-control product-qty" name="quantity[]" min="1" value="1" required>
              </div>
              <div class="col-md-2">
                <label class="form-label">Price (unit)</label>
                <input type="number" step="0.01" class="form-control product-price" name="price[]" required>
              </div>
              <div class="col-md-2">
                <label class="form-label">Total</label>
                <input type="text" class="form-control product-total" readonly value="Rs 0.00">
              </div>
              <div class="col-md-1 text-end">
                <button type="button" class="btn btn-danger remove-row" title="Remove">&times;</button>
              </div>
            </div>
          </div>

          <div class="mb-3">
            <button id="addRowBtn" type="button" class="btn btn-outline-secondary">+ Add Another</button>
          </div>

          <div class="row g-2">
            <div class="col-md-4">
              <label class="form-label">Date of Purchase</label>
              <input type="date" name="purchase_date" class="form-control" value="<?= date('Y-m-d'); ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Payment Option</label>
              <select name="payment_option" class="form-select">
                <option value="later">Pay Later</option>
                <option value="now">Pay Now</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Grand Total</label>
              <input type="text" id="grandTotal" class="form-control" readonly value="Rs 0.00">
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button>
          <button class="btn btn-orange" type="submit">Add Products</button>
        </div>
      </form>
    </div>
  </div>
</div>

<style>
.suggestions {
  position: absolute;
  z-index: 1500;
  background: #fff;
  border: 1px solid #ddd;
  max-height: 180px;
  overflow: auto;
  width: 100%;
  border-radius: 4px;
}
.suggestions div {
  padding: 8px;
  cursor: pointer;
}
.suggestions div:hover {
  background: #f3f3f3;
}
</style>

<script>
// ===== Helper Functions =====
function recalcRow(row) {
  const qty = parseFloat(row.querySelector('.product-qty').value) || 0;
  const price = parseFloat(row.querySelector('.product-price').value) || 0;
  const total = qty * price;
  row.querySelector('.product-total').value = 'Rs ' + total.toFixed(2);
  recalcGrand();
}

function recalcGrand() {
  let sum = 0;
  document.querySelectorAll('.product-row').forEach(r => {
    const val = r.querySelector('.product-total').value.replace('Rs ', '') || '0';
    sum += parseFloat(val) || 0;
  });
  document.getElementById('grandTotal').value = 'Rs ' + sum.toFixed(2);
}

// ===== Add / Remove Row =====
document.getElementById('addRowBtn').addEventListener('click', () => {
  const container = document.getElementById('productRows');
  const template = container.querySelector('.product-row').cloneNode(true);
  
  template.querySelectorAll('input').forEach(i => {
    if (i.classList.contains('product-total')) i.value = 'Rs 0.00';
    else if (i.type === 'hidden') i.value = '';
    else i.value = (i.classList.contains('product-qty')) ? '1' : '';
  });
  
  container.appendChild(template);
  attachRowEvents(template);
  template.scrollIntoView({ behavior: 'smooth' });
});

function attachRowEvents(row) {
  row.querySelector('.product-qty').addEventListener('input', () => recalcRow(row));
  row.querySelector('.product-price').addEventListener('input', () => recalcRow(row));
  row.querySelector('.remove-row').addEventListener('click', () => {
    if (document.querySelectorAll('.product-row').length > 1) {
      row.remove();
      recalcGrand();
    } else alert('At least one product row required.');
  });

  // ===== Product Search =====
  const searchInput = row.querySelector('.product-search');
  let suggestionBox;

  searchInput.addEventListener('input', function() {
    const query = this.value.trim();
    if (suggestionBox) suggestionBox.remove();
    if (query.length < 1) return;

    suggestionBox = document.createElement('div');
    suggestionBox.className = 'suggestions';
    this.parentNode.appendChild(suggestionBox);

    fetch('customer/fetch_stock.php?q=' + encodeURIComponent(query))
      .then(r => r.json())
      .then(list => {
        suggestionBox.innerHTML = '';
        if (list.length === 0) {
          suggestionBox.innerHTML = '<div class="text-muted">No matches (will add as new)</div>';
          return;
        }

        list.forEach(item => {
          const el = document.createElement('div');
          el.textContent = `${item.product_name} — Rs ${parseFloat(item.price).toFixed(2)} — Stock: ${item.quantity}`;
          el.addEventListener('click', () => {
            row.querySelector('.product-id').value = item.id;
            row.querySelector('.product-search').value = item.product_name;
            row.querySelector('.product-price').value = parseFloat(item.price).toFixed(2);
            suggestionBox.remove();
            recalcRow(row);
          });
          suggestionBox.appendChild(el);
        });
      })
      .catch(() => {
        suggestionBox.innerHTML = '<div class="text-danger p-2">Error fetching stock data</div>';
      });
  });

  document.addEventListener('click', (e) => {
    if (suggestionBox && !row.contains(e.target)) suggestionBox.remove();
  });
}

// Attach events to initial row
document.querySelectorAll('.product-row').forEach(r => attachRowEvents(r));

document.getElementById('addProductForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const fd = new FormData(this);

  // Include new products
  document.querySelectorAll('.product-row').forEach(r => {
    const pid = r.querySelector('.product-id').value;
    const pname = r.querySelector('.product-search').value.trim();
    if (!pid && pname) {
      fd.append('new_product_name[]', pname);
    }
  });

  fetch('customer/add_product_action.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
      if (res.success) {
        alert('Products added successfully!');
        bootstrap.Modal.getInstance(document.getElementById('addProductModal')).hide();

        // 🔹 Full page reload
        location.reload(); 
      } else {
        alert(res.error || 'Failed to add products.');
      }
    })
    .catch(() => alert('Network error while adding products.'));
});

// ===== Refresh Products List with Event Reattachment =====
function refreshActiveProducts() {
  fetch('customer/products_list.php?customer_id=<?= $customer_id; ?>')
    .then(r => r.text())
    .then(html => {
      // Replace the #active container content with updated products list
      document.querySelector('#active').innerHTML = html;

      // Reattach event listeners to new elements (pay, edit, delete, etc.)
      attachProductsListEvents();
    })
}


// Attach event listeners for products_list.php buttons
function attachProductsListEvents() {
  // Select All / Pay Selected
  const selectAllBtn = document.getElementById('selectAllBtn');
  const paySelectedBtn = document.getElementById('paySelectedBtn');

  if(selectAllBtn){
    selectAllBtn.addEventListener('click', ()=>{
      const chks = document.querySelectorAll('.prod-chk');
      const allChecked = Array.from(chks).every(c => c.checked);
      chks.forEach(c => c.checked = !allChecked);
    });
  }

  if(paySelectedBtn){
    paySelectedBtn.addEventListener('click', ()=>{
      const ids = Array.from(document.querySelectorAll('.prod-chk:checked')).map(i => i.value);
      if(ids.length == 0){ alert('Select at least one'); return; }
      let total = 0;
      ids.forEach(id => {
        const tr = document.querySelector('tr[data-id="'+id+'"]');
        const t = tr.children[4].textContent.replace('Rs ','').trim();
        total += parseFloat(t);
      });
      document.getElementById('pay_ids').value = ids.join(',');
      document.getElementById('pay_total').value = 'Rs ' + total.toFixed(2);
      new bootstrap.Modal(document.getElementById('payModal')).show();
    });
  }

  // Pay, Edit, Delete single rows
  document.querySelectorAll('.paySingle').forEach(btn=>{
    btn.addEventListener('click', ()=>{
      const id = btn.dataset.id;
      const tr = document.querySelector('tr[data-id="'+id+'"]');
      const total = tr.children[4].textContent.replace('Rs ','').trim();
      document.getElementById('pay_ids').value = id;
      document.getElementById('pay_total').value = 'Rs ' + parseFloat(total).toFixed(2);
      new bootstrap.Modal(document.getElementById('payModal')).show();
    });
  });

  document.querySelectorAll('.editSingle').forEach(b=>{
    b.addEventListener('click', ()=>{
      const id = b.dataset.id;
      fetch('customer/edit_product.php?id=' + id)
        .then(r => r.text())
        .then(html => {
          document.body.insertAdjacentHTML('beforeend', html);
          const m = new bootstrap.Modal(document.querySelector('.dynamic-modal'));
          m.show();
          document.querySelector('.dynamic-modal').addEventListener('hidden.bs.modal', function(){
            this.remove();
            refreshActiveProducts();
          });
        });
    });
  });

  document.querySelectorAll('.delSingle').forEach(b=>{
    b.addEventListener('click', ()=>{
      if(!confirm('Delete this product?')) return;
      const id = b.dataset.id;
      fetch('customer/delete_product.php', { method:'POST', body: new URLSearchParams({id:id}) })
        .then(r => r.json())
        .then(res => {
          if(res.success){
            alert('Deleted');
            refreshActiveProducts();
          } else alert(res.error || 'Failed');
        });
    });
  });
}
</script>
