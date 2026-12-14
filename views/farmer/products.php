<?php
require_once __DIR__ . '/../layout/header.php';
?>

<div class="container" style="padding: 3rem 1.5rem;">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
    <div>
      <h1 style="font-size: 2rem; font-weight: 800;">Farm Produce Catalog</h1>
      <p style="color: var(--color-text-muted);">Manage produce items, descriptions, base prices and organic certifications.</p>
    </div>
    <button type="button" class="btn btn-primary" data-modal-target="add-product-modal">
      <i class="fa-solid fa-plus"></i> Add New Produce Item
    </button>
  </div>

  <!-- Navigation Quick Tabs -->
  <div style="display: flex; gap: 0.75rem; border-bottom: 2px solid var(--color-border); margin-bottom: 2rem; overflow-x: auto;">
    <a href="/farmer/dashboard" class="btn btn-sm btn-outline">Overview</a>
    <a href="/farmer/daily-availability" class="btn btn-sm btn-outline">Daily Availability & Price Engine</a>
    <a href="/farmer/products" class="btn btn-sm btn-primary">Manage Products Catalog</a>
    <a href="/farmer/orders" class="btn btn-sm btn-outline">Incoming Orders</a>
    <a href="/farmer/settlements" class="btn btn-sm btn-outline">Settlement Ledger</a>
  </div>

  <div class="grid grid-cols-3">
    <?php foreach ($products as $prod): ?>
      <div class="product-card">
        <div class="product-image-wrap">
          <img src="<?= htmlspecialchars($prod['image_url']) ?>" alt="<?= htmlspecialchars($prod['title_en']) ?>">
          <div class="product-badges">
            <?php if ($prod['is_organic']): ?>
              <span class="badge badge-organic"><i class="fa-solid fa-leaf"></i> Organic</span>
            <?php endif; ?>
          </div>
        </div>
        <div class="product-body">
          <div class="product-category"><?= htmlspecialchars($prod['category_name_en']) ?></div>
          <h3 class="product-title"><?= htmlspecialchars($prod['title_en']) ?></h3>
          <div style="font-size: 0.85rem; color: var(--color-text-muted); margin-bottom: 0.75rem;">
            <?= htmlspecialchars($prod['title_ta']) ?>
          </div>
          <div class="product-pricing-bar">
            <div>
              <span class="product-price">₹<?= number_format($prod['base_price'], 2) ?></span>
              <span class="product-unit">/ <?= htmlspecialchars($prod['unit_value']) ?></span>
            </div>
            <span class="badge badge-success">Active</span>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Add Produce Modal -->
<div class="modal-overlay" id="add-product-modal">
  <div class="modal-card">
    <button type="button" class="modal-close"><i class="fa-solid fa-xmark"></i></button>
    <h3 style="font-size: 1.4rem; font-weight: 800; margin-bottom: 0.5rem;">Add New Produce to Catalog</h3>
    <p style="font-size: 0.85rem; color: var(--color-text-muted); margin-bottom: 1.5rem;">Fill produce details in English and Tamil.</p>

    <form id="add-prod-form" onsubmit="submitAddProduct(event)">
      <div class="form-group">
        <label class="form-label">Produce Name (English)</label>
        <input type="text" name="title_en" class="form-control" placeholder="e.g. Organic Red Carrots" required>
      </div>

      <div class="form-group">
        <label class="form-label">பொருளின் பெயர் (தமிழ்)</label>
        <input type="text" name="title_ta" class="form-control" placeholder="எ.கா. நாட்டு கேரட்" required>
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
        <div class="form-group">
          <label class="form-label">Category</label>
          <select name="category_id" class="form-control" required>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name_en']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Base Price (₹)</label>
          <input type="number" step="0.5" name="base_price" class="form-control" placeholder="45.00" required>
        </div>
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
        <div class="form-group">
          <label class="form-label">Unit</label>
          <select name="unit" class="form-control">
            <option value="kg">Kilogram (kg)</option>
            <option value="gram">Gram (g)</option>
            <option value="bunch">Bunch (கட்டு)</option>
            <option value="piece">Piece (எண்ணிக்கை)</option>
            <option value="box">Box (பெட்டி)</option>
            <option value="liter">Liter (லிட்டர்)</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Unit Display Text</label>
          <input type="text" name="unit_value" class="form-control" value="1 kg">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Initial Harvest Qty for Today</label>
        <input type="number" name="available_qty" class="form-control" value="25">
      </div>

      <div class="form-group">
        <label class="form-label">Image URL</label>
        <input type="text" name="image_url" class="form-control" value="/assets/images/products/tomatoes.jpg">
      </div>

      <div class="form-group" style="margin-bottom: 1.5rem;">
        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem; cursor: pointer;">
          <input type="checkbox" name="is_organic" value="1" checked>
          <span>100% Certified Organic Harvest</span>
        </label>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%;">
        Save Produce to Farm Catalog
      </button>
    </form>
  </div>
</div>

<script>
async function submitAddProduct(e) {
  e.preventDefault();
  const formData = new FormData(document.getElementById('add-prod-form'));

  try {
    const res = await fetch('/api/products/create', {
      method: 'POST',
      body: formData
    });
    const data = await res.json();

    if (data.success) {
      AgrivaApp.showToast('success', 'Produce Added!', data.message);
      setTimeout(() => location.reload(), 700);
    } else {
      AgrivaApp.showToast('error', 'Error', data.message);
    }
  } catch (err) {
    AgrivaApp.showToast('error', 'Error', err.message);
  }
}
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
