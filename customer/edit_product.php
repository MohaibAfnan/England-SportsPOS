<?php
// customer/edit_product.php
include('../config.php');

if(isset($_GET['id'])){
  $id = intval($_GET['id']);
  $q = mysqli_query($conn, "SELECT * FROM customer_products WHERE id=$id");
  if(mysqli_num_rows($q)==0) { echo "<div class='modal dynamic-modal'><div class='modal-dialog'><div class='modal-content'><div class='modal-body p-3'>Not found</div></div></div></div>"; exit; }
  $r = mysqli_fetch_assoc($q);
  // echo modal html
  ?>
  <div class="modal fade dynamic-modal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form id="editProdForm">
          <div class="modal-header bg-dark text-white">
            <h5 class="modal-title">Edit Product #<?= $r['id']; ?></h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="id" value="<?= $r['id']; ?>">
            <div class="mb-3"><label class="form-label">Product Name</label><input name="product_name" class="form-control" value="<?= htmlspecialchars($r['product_name']); ?>"></div>
            <div class="mb-3"><label>Quantity</label><input type="number" name="quantity" class="form-control" value="<?= $r['quantity']; ?>"></div>
            <div class="mb-3"><label>Unit Price</label><input type="number" step="0.01" name="price" class="form-control" value="<?= $r['price']; ?>"></div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button>
            <button class="btn btn-orange" type="submit">Save</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
  document.getElementById('editProdForm').addEventListener('submit', function(e){
    e.preventDefault();
    const fd = new FormData(this);
    fetch('customer/edit_product.php', { method:'POST', body:fd })
      .then(r=>r.json()).then(res=>{
        if(res.success){
          alert('Updated');
          bootstrap.Modal.getInstance(document.querySelector('.dynamic-modal')).hide();
          document.querySelector('.dynamic-modal').remove();
        } else alert(res.error || 'Failed');
      });
  });
  new bootstrap.Modal(document.querySelector('.dynamic-modal')).show();
  </script>
  <?php
  exit;
}

// POST handler (update product or update customer when action param)
if($_SERVER['REQUEST_METHOD']==='POST'){
  // handle customer edit requested earlier with action param
  if(isset($_GET['action']) && $_GET['action']==='edit_customer'){
    $id = intval($_POST['id']);
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $contact = mysqli_real_escape_string($conn, $_POST['contact']);
    if(mysqli_query($conn, "UPDATE customers SET name='$name', contact='$contact' WHERE id=$id")){
      echo json_encode(['success'=>true,'name'=>$name,'contact'=>$contact]);
    } else echo json_encode(['success'=>false,'error'=>mysqli_error($conn)]);
    exit;
  }

  // update customer_products
  $id = intval($_POST['id']);
  $product_name = mysqli_real_escape_string($conn, $_POST['product_name']);
  $quantity = floatval($_POST['quantity']);
  $price = floatval($_POST['price']);
  $total = $quantity * $price;

  // load existing
  $rowq = mysqli_query($conn, "SELECT * FROM customer_products WHERE id=$id");
  if(mysqli_num_rows($rowq)==0) { echo json_encode(['success'=>false,'error'=>'Not found']); exit; }
  $row = mysqli_fetch_assoc($rowq);
  // if quantity changed, adjust stock accordingly (simple approach: if product_id exists then adjust stock)
  // find difference and update stock table if product_id present
  $pid = intval($row['product_id']);
  $oldQty = $row['quantity'];
  $diff = $quantity - $oldQty;

  mysqli_begin_transaction($conn);
  try {
    if($pid>0 && $diff != 0){
      // lock stock row
      $sq = mysqli_query($conn, "SELECT quantity FROM stock WHERE id = $pid FOR UPDATE");
      if(mysqli_num_rows($sq)==0) throw new Exception("Stock item not found");
      $srow = mysqli_fetch_assoc($sq);
      $newQty = $srow['quantity'] - $diff;
      if($newQty < 0) throw new Exception("Insufficient stock to increase quantity");
      mysqli_query($conn, "UPDATE stock SET quantity = $newQty WHERE id=$pid");
    }
    mysqli_query($conn, "UPDATE customer_products SET product_name='$product_name', quantity=$quantity, price=$price, total_price=$total WHERE id=$id");
    mysqli_commit($conn);
    echo json_encode(['success'=>true]);
  } catch(Exception $e){
    mysqli_rollback($conn);
    echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
  }
  exit;
}
