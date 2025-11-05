<?php
// index.php - main page
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Product Inventory App</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <style>
    body { padding: 20px; background:#f8f9fa; }
    .table-wrap { max-height: 450px; overflow:auto; }
    .editable { background:#fffbe6; }
  </style>
</head>
<body>
  <div class="container">
    <h2 class="mb-4">Product Inventory</h2>

    <div class="card mb-4">
      <div class="card-body">
        <form id="productForm" class="row g-3">
          <div class="col-md-4">
            <label for="productName" class="form-label">Product name</label>
            <input type="text" class="form-control" id="productName" name="productName" required>
          </div>
          <div class="col-md-3">
            <label for="quantity" class="form-label">Quantity in stock</label>
            <input type="number" class="form-control" id="quantity" name="quantity" min="0" step="1" required>
          </div>
          <div class="col-md-3">
            <label for="price" class="form-label">Price per item</label>
            <input type="number" class="form-control" id="price" name="price" min="0" step="0.01" required>
          </div>
          <div class="col-md-2 align-self-end">
            <button type="submit" class="btn btn-primary w-100">Add / Save</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-body table-wrap">
        <table class="table table-striped table-bordered" id="productsTable">
          <thead class="table-light">
            <tr>
              <th>Product name</th>
              <th>Quantity in stock</th>
              <th>Price per item</th>
              <th>Datetime submitted</th>
              <th>Total value number</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="productsBody">
            <!-- Rows populated here -->
          </tbody>
          <tfoot>
            <tr class="table-secondary">
              <td colspan="4" class="text-end"><strong>Sum Total</strong></td>
              <td id="sumTotal">0</td>
              <td></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>

    <div class="mt-3 text-muted small">Data stored in <code>data.json</code> (JSON syntax). You can open/edit this file on the server.</div>
  </div>

<script>
$(document).ready(function(){
  function loadData(){
    $.get('load.php', function(res){
      if(!res) return;
      let data = res;
      // Sort by datetime submitted ascending (oldest first)
      data.sort(function(a,b){ return new Date(a.datetime) - new Date(b.datetime); });
      const tbody = $('#productsBody').empty();
      let sum = 0;
      data.forEach(function(item, idx){
        const total = (parseFloat(item.price) * parseFloat(item.quantity)) || 0;
        sum += total;
        const row = $(`
          <tr data-idx="${idx}">
            <td class="pname">${escapeHtml(item.product)}</td>
            <td class="pqty">${escapeHtml(item.quantity)}</td>
            <td class="pprice">${escapeHtml(item.price)}</td>
            <td class="pdate">${escapeHtml(item.datetime)}</td>
            <td class="ptotal">${total.toFixed(2)}</td>
            <td>
              <button class="btn btn-sm btn-outline-primary editBtn">Edit</button>
            </td>
          </tr>
        `);
        tbody.append(row);
      });
      $('#sumTotal').text(sum.toFixed(2));
    }, 'json');
  }

  function escapeHtml(text){
    return String(text).replace(/[&<>"']/g, function(m){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]; });
  }

  // Initial load
  loadData();

  // Handle form submit - add new product
  $('#productForm').on('submit', function(e){
    e.preventDefault();
    const payload = {
      product: $('#productName').val().trim(),
      quantity: $('#quantity').val(),
      price: $('#price').val()
    };
    // Basic client validation
    if(!payload.product){ alert('Product name required'); return; }
    $.post('save.php', payload, function(resp){
      if(resp && resp.success){
        $('#productForm')[0].reset();
        loadData();
      } else {
        alert('Error saving data: ' + (resp && resp.error ? resp.error : 'unknown'));
      }
    }, 'json');
  });

  // Edit functionality (delegated)
  $('#productsBody').on('click', '.editBtn', function(){
    const tr = $(this).closest('tr');
    const idx = tr.data('idx');
    // If already in edit mode, ignore
    if(tr.hasClass('editing')) return;

    // Get current values
    const pname = tr.find('.pname').text();
    const pqty = tr.find('.pqty').text();
    const pprice = tr.find('.pprice').text();

    // Replace cells with inputs
    tr.find('.pname').html(`<input class="form-control form-control-sm edit-name" value="${pname}">`);
    tr.find('.pqty').html(`<input type="number" min="0" step="1" class="form-control form-control-sm edit-qty" value="${pqty}">`);
    tr.find('.pprice').html(`<input type="number" min="0" step="0.01" class="form-control form-control-sm edit-price" value="${pprice}">`);

    $(this).replaceWith(`
      <button class="btn btn-sm btn-success saveBtn">Save</button>
      <button class="btn btn-sm btn-secondary cancelBtn">Cancel</button>
    `);
    tr.addClass('editing');
  });

  // Cancel edit
  $('#productsBody').on('click', '.cancelBtn', function(){
    loadData();
  });

  // Save edit
  $('#productsBody').on('click', '.saveBtn', function(){
    const tr = $(this).closest('tr');
    const idx = tr.data('idx');
    const updated = {
      idx: idx,
      product: tr.find('.edit-name').val().trim(),
      quantity: tr.find('.edit-qty').val(),
      price: tr.find('.edit-price').val()
    };
    if(!updated.product){ alert('Product name required'); return; }
    $.post('edit.php', updated, function(resp){
      if(resp && resp.success){
        loadData();
      } else {
        alert('Error updating: ' + (resp && resp.error ? resp.error : 'unknown'));
      }
    }, 'json');
  });

});
</script>
</body>
</html>
