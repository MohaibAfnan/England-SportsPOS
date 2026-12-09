<?php
include __DIR__ . '/../config.php';

// customer/products_list.php
$cid = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : $customer_id;
$limit = 8;
$page = isset($_GET['page']) ? max(1,intval($_GET['page'])) : 1;
$start = ($page - 1) * $limit;

// Show all unpaid, partial, or new products
$where = "customer_id = $cid AND (status IS NULL OR status IN ('pending','partial','unpaid','new'))";

// Count total rows
$totalQ = mysqli_query($conn, "SELECT COUNT(*) AS total FROM customer_products WHERE $where");
$total = intval(mysqli_fetch_assoc($totalQ)['total']);
$pages = ceil($total / $limit);

// Fetch data
$res = mysqli_query($conn, "SELECT * FROM customer_products WHERE $where ORDER BY id DESC LIMIT $start, $limit");
?>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <div><strong>Unpaid / Partial</strong> (<?= $total; ?>)</div>
    <div>
      <button id="selectAllBtn" class="btn btn-sm btn-light">Select All</button>
      <button id="paySelectedBtn" class="btn btn-sm btn-orange">Pay Selected</button>
    </div>
  </div>

  <div class="card-body p-0">
    <form id="productsForm">
      <table class="table mb-0 align-middle">
        <thead>
          <tr>
            <th></th>
            <th>Product</th>
            <th>Qty</th>
            <th>Unit Price</th>
            <th>Total</th>
            <th>Paid</th>
            <th>Date</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php if(mysqli_num_rows($res) > 0): ?>
          <?php while($r = mysqli_fetch_assoc($res)): ?>
            <tr data-id="<?= $r['id']; ?>">
              <td><input type="checkbox" class="prod-chk" name="ids[]" value="<?= $r['id']; ?>"></td>
              <td><?= htmlspecialchars($r['product_name']); ?></td>
              <td><?= $r['quantity']; ?></td>
              <td>Rs <?= number_format($r['price'],2); ?></td>
              <td>Rs <?= number_format($r['total_price'],2); ?></td>
              <td>Rs <?= number_format($r['paid_amount'],2); ?></td>
              <td><?= $r['date']; ?></td>
              <td>
                <button type="button" class="btn btn-sm btn-primary paySingle" data-id="<?= $r['id']; ?>">Pay</button>

                
                <button type="button" class="btn btn-sm btn-danger delSingle" data-id="<?= $r['id']; ?>">Delete</button>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="8" class="text-center text-muted p-3">No active products</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </form>

    <!-- Pagination <button type="button" class="btn btn-sm btn-warning editSingle" data-id="<?= $r['id']; ?>">Edit</button> -->
    <div class="p-3">
      <nav>
        <ul class="pagination mb-0">
          <?php for($i=1;$i<=$pages;$i++): ?>
            <li class="page-item <?= ($i==$page)?'active':''; ?>">
              <a class="page-link" href="?page=<?= $i; ?>"><?= $i; ?></a>
            </li>
          <?php endfor; ?>
        </ul>
      </nav>
    </div>
  </div>
</div>

<!-- Pay Modal -->
<div class="modal fade" id="payModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="payForm">
        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title">Pay Products</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="ids" id="pay_ids">
          <div class="mb-3">
            <label class="form-label">Total Amount</label>
            <input id="pay_total" class="form-control" readonly>
          </div>
          <div class="mb-3">
            <label class="form-label">Amount to Pay Now</label>
            <input name="amount" id="pay_amount" type="number" step="0.01" class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button>
          <button class="btn btn-orange" type="submit">Pay</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// ------------------ Checkboxes ------------------
document.getElementById('selectAllBtn').addEventListener('click', ()=>{
  const chks = document.querySelectorAll('.prod-chk');
  const allChecked = Array.from(chks).every(c => c.checked);
  chks.forEach(c => c.checked = !allChecked);
});

// ------------------ Compute remaining amount ------------------
function updatePayAmount(ids){
  if(ids.length===0){ document.getElementById('pay_amount').value=''; return; }

  fetch('customer/get_remaining_amount.php',{
    method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:'ids='+encodeURIComponent(ids.join(','))
  }).then(r=>r.json())
    .then(data=>{
      if(data.success) document.getElementById('pay_amount').value = data.remaining.toFixed(2);
    });
}

// ------------------ Pay Selected ------------------
document.getElementById('paySelectedBtn').addEventListener('click', ()=>{
  const ids = Array.from(document.querySelectorAll('.prod-chk:checked')).map(i=>i.value);
  if(ids.length===0){ alert('Select at least one'); return; }

  let total = 0;
  ids.forEach(id=>{
    const tr = document.querySelector('tr[data-id="'+id+'"]');
    total += parseFloat(tr.children[4].textContent.replace('Rs ','').trim());
  });

  document.getElementById('pay_ids').value = ids.join(',');
  document.getElementById('pay_total').value = 'Rs '+total.toFixed(2);

  updatePayAmount(ids);
  new bootstrap.Modal(document.getElementById('payModal')).show();
});

// ------------------ Pay Single ------------------
document.querySelectorAll('.paySingle').forEach(btn=>{
  btn.addEventListener('click', ()=>{
    const id = btn.dataset.id;
    const tr = document.querySelector('tr[data-id="'+id+'"]');
    const total = parseFloat(tr.children[4].textContent.replace('Rs ','').trim());

    document.getElementById('pay_ids').value = id;
    document.getElementById('pay_total').value = 'Rs '+total.toFixed(2);

    updatePayAmount([id]);
    new bootstrap.Modal(document.getElementById('payModal')).show();
  });
});
// ------------------ Handle Pay Form ------------------
document.getElementById('payForm').addEventListener('submit', function(e){
  e.preventDefault();
  const fd = new FormData(this);

  // ✅ Add the current customer ID to the form data
  fd.append('customer_id', <?= (int)$customer_id ?>);

  fetch('customer/pay_products.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
      if(res.success){
        alert('Payment processed');
        // ✅ Redirect back to same page with success message
        window.location.href = `view_customer.php?id=<?= (int)$customer_id ?>&paid=success`;
      } else {
        alert(res.error || 'Payment failed');
      }
    });
});

// ------------------ Edit Single ------------------
document.querySelectorAll('.editSingle').forEach(b=>{
  b.addEventListener('click', ()=>{
    const id = b.dataset.id;
    fetch('customer/edit_product.php?id='+id)
      .then(r=>r.text())
      .then(html=>{
        document.body.insertAdjacentHTML('beforeend', html);
        const m = new bootstrap.Modal(document.querySelector('.dynamic-modal'));
        m.show();
        document.querySelector('.dynamic-modal').addEventListener('hidden.bs.modal', function(){
          this.remove();
          fetch('customer/products_list.php?customer_id=<?= $cid; ?>')
            .then(r=>r.text())
            .then(h => document.querySelector('#active').innerHTML = h);
        });
      });
  });
});

// ------------------ Delete Single ------------------
document.querySelectorAll('.delSingle').forEach(b => {
  b.addEventListener('click', () => {
    if (!confirm('Delete this product?')) return;

    const id = b.dataset.id;
    const customerId = <?= $cid; ?>;

    fetch('customer/delete_product.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ id: id, customer_id: customerId })
    })
    .then(r => r.json())
    .then(res => {
      if (res.success) {
        alert('Product deleted successfully.');
        if (res.redirect) {
          // Redirect to refresh view_customer.php
          window.location.href = res.redirect;
        } else {
          // Fallback: just reload product list
          fetch('customer/products_list.php?customer_id=' + customerId)
            .then(r => r.text())
            .then(h => document.querySelector('#active').innerHTML = h);
        }
      } else {
        alert(res.error || 'Failed to delete product.');
      }
    })
    .catch(err => alert('Error: ' + err));
  });
});


</script>
