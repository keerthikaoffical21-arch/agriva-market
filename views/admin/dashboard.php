<?php
require_once __DIR__ . '/../layout/header.php';
?>

<style>
  .admin-tabs {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
    margin-bottom: 1.75rem;
    padding-bottom: 0.75rem;
    border-bottom: 2px solid var(--color-border);
  }
  .admin-tab-btn {
    padding: 0.55rem 1rem;
    border-radius: var(--radius-md);
    border: 1px solid var(--color-border);
    background: var(--color-surface);
    color: var(--color-text-main);
    font-weight: 700;
    font-size: 0.85rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    transition: all 0.15s ease;
  }
  .admin-tab-btn.active {
    background: var(--color-primary);
    color: #ffffff;
    border-color: var(--color-primary);
  }
  .admin-tab-panel { display: none; }
  .admin-tab-panel.active { display: block; }
  .inline-input {
    padding: 0.3rem 0.5rem;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-sm);
    font-size: 0.82rem;
    background: var(--color-surface);
    color: var(--color-text-main);
  }
</style>

<div class="container" style="padding: 2.5rem 1.5rem;">
  <!-- Admin Header Banner -->
  <div class="card" style="background: linear-gradient(135deg, #091511 0%, #0e5b42 100%); color: #ffffff; padding: 2rem 2.25rem; margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.5rem;">
    <div>
      <span class="badge" style="background: rgba(255, 255, 255, 0.2); color: #fbbf24; margin-bottom: 0.6rem;">
        SUPER ADMINISTRATOR FULL CONTROL CENTER
      </span>
      <h1 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.4rem;">
        AGRIVA Master Control Panel
      </h1>
      <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.92rem;">
        Full Authority: Users & Roles • Farmers • Catalog & Pricing • Orders • Deliveries • Payments • Settings
      </p>
    </div>
    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
      <a href="/catalog" class="btn btn-outline btn-sm" style="color: #ffffff; border-color: rgba(255, 255, 255, 0.5);">
        <i class="fa-solid fa-store"></i> Storefront
      </a>
      <a href="/staff/dashboard" class="btn btn-outline btn-sm" style="color: #ffffff; border-color: rgba(255, 255, 255, 0.5);">
        <i class="fa-solid fa-shield-halved"></i> Staff Ops
      </a>
      <a href="/api/admin/backup" class="btn btn-accent btn-sm">
        <i class="fa-solid fa-database"></i> Export DB Backup
      </a>
    </div>
  </div>

  <!-- Key Metrics Row -->
  <div class="grid grid-cols-4" style="margin-bottom: 2rem; gap: 1.25rem;">
    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Paid GMV</span>
        <span class="metric-value">₹<?= number_format($metrics['gmv'], 2) ?></span>
      </div>
      <div class="metric-icon-wrap" style="background: #ecfdf5; color: var(--color-sprout-dark);">
        <i class="fa-solid fa-chart-line"></i>
      </div>
    </div>
    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Platform Commission</span>
        <span class="metric-value">₹<?= number_format($metrics['platform_revenue'], 2) ?></span>
      </div>
      <div class="metric-icon-wrap" style="background: #fef3c7; color: #b45309;">
        <i class="fa-solid fa-coins"></i>
      </div>
    </div>
    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Orders / Products</span>
        <span class="metric-value"><?= $metrics['orders_count'] ?> / <?= $metrics['products_count'] ?></span>
      </div>
      <div class="metric-icon-wrap">
        <i class="fa-solid fa-box-open"></i>
      </div>
    </div>
    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Farmers / Partners / Cust</span>
        <span class="metric-value"><?= $metrics['farmers_count'] ?> / <?= $metrics['partners_count'] ?> / <?= $metrics['customers_count'] ?></span>
      </div>
      <div class="metric-icon-wrap" style="background: #e0f2fe; color: #0284c7;">
        <i class="fa-solid fa-users"></i>
      </div>
    </div>
  </div>

  <!-- Control Tabs Navigation -->
  <div class="admin-tabs">
    <button type="button" class="admin-tab-btn active" data-tab="orders"><i class="fa-solid fa-boxes-packing"></i> Orders (<?= count($recentOrders) ?>)</button>
    <button type="button" class="admin-tab-btn" data-tab="products"><i class="fa-solid fa-carrot"></i> Products & Stock (<?= count($products) ?>)</button>
    <button type="button" class="admin-tab-btn" data-tab="categories"><i class="fa-solid fa-tags"></i> Categories (<?= count($categories) ?>)</button>
    <button type="button" class="admin-tab-btn" data-tab="users"><i class="fa-solid fa-users-gear"></i> Users & Roles (<?= count($users) ?>)</button>
    <button type="button" class="admin-tab-btn" data-tab="farmers"><i class="fa-solid fa-tractor"></i> Farmers (<?= count($farmers) ?>)</button>
    <button type="button" class="admin-tab-btn" data-tab="deliveries"><i class="fa-solid fa-motorcycle"></i> Deliveries & Fleet</button>
    <button type="button" class="admin-tab-btn" data-tab="finance"><i class="fa-solid fa-credit-card"></i> Payments & Settlements</button>
    <button type="button" class="admin-tab-btn" data-tab="reviews"><i class="fa-solid fa-star"></i> Reviews (<?= count($reviews) ?>)</button>
    <button type="button" class="admin-tab-btn" data-tab="settings"><i class="fa-solid fa-sliders"></i> Settings & Audit</button>
  </div>

  <!-- TAB 1: ORDERS CONTROL -->
  <div class="admin-tab-panel active" id="tab-orders">
    <div class="card">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
        <h3 style="font-size: 1.25rem; font-weight: 800; margin: 0;">All Platform Orders Control</h3>
        <input type="text" class="form-control" style="width: 260px;" placeholder="Filter orders by # or customer..." onkeyup="filterTableRows('admin-orders-table', this.value)">
      </div>
      <div class="data-table-wrap">
        <table class="data-table" id="admin-orders-table">
          <thead>
            <tr>
              <th>Order #</th>
              <th>Customer</th>
              <th>Type & Total</th>
              <th>Order Status</th>
              <th>Payment Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentOrders as $ord): ?>
              <tr>
                <td>
                  <a href="/orders/<?= $ord['id'] ?>" style="font-weight: 800; color: var(--color-primary);">#<?= htmlspecialchars($ord['order_number']) ?></a><br>
                  <span style="font-size: 0.72rem; color: var(--color-text-muted);"><?= date('d M, h:i A', strtotime($ord['created_at'])) ?></span>
                </td>
                <td>
                  <strong><?= htmlspecialchars($ord['customer_name']) ?></strong><br>
                  <span style="font-size: 0.75rem; color: var(--color-text-muted);"><?= htmlspecialchars($ord['customer_phone']) ?></span>
                </td>
                <td>
                  <span class="badge badge-primary"><?= strtoupper(str_replace('_', ' ', $ord['fulfillment_type'])) ?></span><br>
                  <strong>₹<?= number_format((float)$ord['total_amount'], 2) ?></strong>
                </td>
                <td>
                  <select id="ord-status-<?= $ord['id'] ?>" class="inline-input">
                    <?php foreach (['placed', 'confirmed', 'ready_for_dispatch', 'out_for_delivery', 'ready_for_pickup', 'completed', 'cancelled'] as $st): ?>
                      <option value="<?= $st ?>" <?= $ord['order_status'] === $st ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $st)) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td>
                  <select id="ord-pay-<?= $ord['id'] ?>" class="inline-input">
                    <?php foreach (['pending', 'initiated', 'verification_pending', 'paid', 'failed', 'cancelled', 'refunded'] as $pst): ?>
                      <option value="<?= $pst ?>" <?= $ord['payment_status'] === $pst ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $pst)) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td>
                  <button type="button" class="btn btn-primary btn-sm" onclick="saveOrderControl(<?= $ord['id'] ?>)">Save</button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- TAB 2: PRODUCTS & DAILY STOCK CONTROL -->
  <div class="admin-tab-panel" id="tab-products">
    <div class="card">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
        <h3 style="font-size: 1.25rem; font-weight: 800; margin: 0;">Global Products, Pricing & Stock Control</h3>
        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
          <input type="text" class="form-control" style="width: 240px;" placeholder="Search product or farm..." onkeyup="filterTableRows('admin-products-table', this.value)">
          <button type="button" class="btn btn-primary btn-sm" data-modal-target="admin-add-product-modal">
            <i class="fa-solid fa-plus"></i> Add Product
          </button>
        </div>
      </div>

      <div class="data-table-wrap">
        <table class="data-table" id="admin-products-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Farm & Category</th>
              <th>Daily Price (₹)</th>
              <th>Today Stock</th>
              <th>Status</th>
              <th>Available</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($products as $prod): ?>
              <tr>
                <td>
                  <input type="text" id="prod-title-<?= $prod['id'] ?>" class="inline-input" style="width: 190px; font-weight: 700;" value="<?= htmlspecialchars($prod['title_en']) ?>">
                  <div style="font-size: 0.72rem; color: var(--color-text-muted); margin-top: 0.2rem;">
                    <label style="cursor: pointer;">
                      <input type="checkbox" id="prod-org-<?= $prod['id'] ?>" <?= $prod['is_organic'] ? 'checked' : '' ?>> Organic
                    </label>
                    • Unit: <?= htmlspecialchars($prod['unit_value']) ?>
                  </div>
                </td>
                <td>
                  <strong><?= htmlspecialchars($prod['farm_name'] ?? $prod['farmer_name']) ?></strong><br>
                  <span style="font-size: 0.75rem; color: var(--color-text-muted);"><?= htmlspecialchars($prod['category_name_en']) ?></span>
                </td>
                <td>
                  <input type="number" step="0.5" id="prod-price-<?= $prod['id'] ?>" class="inline-input" style="width: 85px;" value="<?= (float)$prod['today_price'] ?>">
                </td>
                <td>
                  <input type="number" step="0.5" id="prod-qty-<?= $prod['id'] ?>" class="inline-input" style="width: 80px;" value="<?= (float)$prod['today_remaining_qty'] ?>">
                </td>
                <td>
                  <select id="prod-status-<?= $prod['id'] ?>" class="inline-input">
                    <option value="active" <?= $prod['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $prod['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    <option value="archived" <?= $prod['status'] === 'archived' ? 'selected' : '' ?>>Archived</option>
                  </select>
                </td>
                <td>
                  <input type="checkbox" id="prod-avail-<?= $prod['id'] ?>" <?= $prod['is_available_today'] ? 'checked' : '' ?>>
                </td>
                <td>
                  <div style="display: flex; gap: 0.4rem;">
                    <button type="button" class="btn btn-primary btn-sm" onclick="saveAdminProduct(<?= $prod['id'] ?>)">Save</button>
                    <button type="button" class="btn btn-outline btn-sm" style="color: var(--color-danger); border-color: var(--color-danger);" onclick="deleteAdminProduct(<?= $prod['id'] ?>)">
                      <i class="fa-solid fa-trash"></i>
                    </button>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- TAB 3: CATEGORIES CONTROL -->
  <div class="admin-tab-panel" id="tab-categories">
    <div class="grid grid-cols-2" style="gap: 2rem;">
      <div class="card">
        <h3 style="font-size: 1.2rem; font-weight: 800; margin-bottom: 1rem;">Create New Category</h3>
        <form onsubmit="createAdminCategory(event)">
          <div class="form-group">
            <label class="form-label">Category Name (English)</label>
            <input type="text" id="new-cat-en" class="form-control" required placeholder="e.g. Organic Pulses">
          </div>
          <div class="form-group">
            <label class="form-label">Category Name (Tamil)</label>
            <input type="text" id="new-cat-ta" class="form-control" required placeholder="எ.கா. இயற்கை பருப்பு வகைகள்">
          </div>
          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
            <div class="form-group">
              <label class="form-label">Slug</label>
              <input type="text" id="new-cat-slug" class="form-control" placeholder="organic-pulses">
            </div>
            <div class="form-group">
              <label class="form-label">Display Order</label>
              <input type="number" id="new-cat-order" class="form-control" value="7">
            </div>
          </div>
          <button type="submit" class="btn btn-primary">Add Category</button>
        </form>
      </div>

      <div class="card">
        <h3 style="font-size: 1.2rem; font-weight: 800; margin-bottom: 1rem;">Existing Categories</h3>
        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
          <?php foreach ($categories as $cat): ?>
            <div style="display: flex; gap: 0.5rem; align-items: center; justify-content: space-between; padding: 0.65rem; background: var(--color-surface-subtle); border-radius: var(--radius-md); flex-wrap: wrap;">
              <div style="display: flex; gap: 0.5rem; align-items: center; flex: 1;">
                <input type="text" id="cat-en-<?= $cat['id'] ?>" class="inline-input" style="width: 150px; font-weight: 700;" value="<?= htmlspecialchars($cat['name_en']) ?>">
                <input type="text" id="cat-ta-<?= $cat['id'] ?>" class="inline-input" style="width: 140px;" value="<?= htmlspecialchars($cat['name_ta']) ?>">
                <label style="font-size: 0.78rem;"><input type="checkbox" id="cat-act-<?= $cat['id'] ?>" <?= $cat['is_active'] ? 'checked' : '' ?>> Active</label>
              </div>
              <div style="display: flex; gap: 0.4rem;">
                <button type="button" class="btn btn-outline btn-sm" onclick="updateAdminCategory(<?= $cat['id'] ?>, '<?= htmlspecialchars($cat['slug']) ?>', <?= (int)$cat['display_order'] ?>)">Save</button>
                <button type="button" class="btn btn-outline btn-sm" style="color: var(--color-danger);" onclick="deleteAdminCategory(<?= $cat['id'] ?>)"><i class="fa-solid fa-trash"></i></button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- TAB 4: USERS & ROLES -->
  <div class="admin-tab-panel" id="tab-users">
    <div class="card">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
        <h3 style="font-size: 1.25rem; font-weight: 800; margin: 0;">User Accounts, Roles & Access Control</h3>
        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
          <input type="text" class="form-control" style="width: 240px;" placeholder="Search name, email, role..." onkeyup="filterTableRows('admin-users-table', this.value)">
          <button type="button" class="btn btn-primary btn-sm" data-modal-target="admin-create-user-modal">
            <i class="fa-solid fa-user-plus"></i> Create User
          </button>
        </div>
      </div>

      <div class="data-table-wrap">
        <table class="data-table" id="admin-users-table">
          <thead>
            <tr>
              <th>User</th>
              <th>Contact</th>
              <th>Role</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td>
                  <strong><?= htmlspecialchars($u['full_name']) ?></strong><br>
                  <span style="font-size: 0.72rem; color: var(--color-text-muted);">ID #<?= $u['id'] ?></span>
                </td>
                <td>
                  <?= htmlspecialchars($u['email']) ?><br>
                  <span style="font-size: 0.75rem; color: var(--color-text-muted);"><?= htmlspecialchars($u['phone']) ?></span>
                </td>
                <td>
                  <select class="inline-input" onchange="updateUserRole(<?= $u['id'] ?>, this.value)">
                    <?php foreach ($roles as $r): ?>
                      <option value="<?= $r['id'] ?>" <?= (int)$u['role_id'] === (int)$r['id'] ? 'selected' : '' ?>><?= htmlspecialchars($r['display_name_en']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td>
                  <select class="inline-input" onchange="updateUserStatus(<?= $u['id'] ?>, this.value)">
                    <option value="active" <?= $u['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="suspended" <?= $u['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                    <option value="pending_approval" <?= $u['status'] === 'pending_approval' ? 'selected' : '' ?>>Pending</option>
                    <option value="rejected" <?= $u['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                  </select>
                </td>
                <td>
                  <button type="button" class="btn btn-outline btn-sm" style="color: var(--color-danger); border-color: var(--color-danger);" onclick="deleteAdminUser(<?= $u['id'] ?>)">
                    <i class="fa-solid fa-trash"></i>
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- TAB 5: FARMERS & CERTIFICATION -->
  <div class="admin-tab-panel" id="tab-farmers">
    <div class="card">
      <h3 style="font-size: 1.25rem; font-weight: 800; margin-bottom: 1.25rem;">Farmers, Farms & Organic Certification</h3>
      <div class="data-table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Code</th>
              <th>Farmer</th>
              <th>Farm & District</th>
              <th>Organic Cert</th>
              <th>Verification</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($farmers as $frm): ?>
              <tr>
                <td><strong><?= htmlspecialchars($frm['farmer_code']) ?></strong></td>
                <td>
                  <?= htmlspecialchars($frm['farmer_name']) ?><br>
                  <span style="font-size: 0.75rem; color: var(--color-text-muted);"><?= htmlspecialchars($frm['phone']) ?></span>
                </td>
                <td>
                  <strong><?= htmlspecialchars($frm['farm_name']) ?></strong><br>
                  <span style="font-size: 0.75rem; color: var(--color-text-muted);"><?= htmlspecialchars($frm['district']) ?></span>
                </td>
                <td>
                  <label style="font-size: 0.82rem; cursor: pointer;">
                    <input type="checkbox" id="frm-org-<?= $frm['id'] ?>" <?= $frm['is_organic_certified'] ? 'checked' : '' ?>> Organic Certified
                  </label>
                </td>
                <td>
                  <select id="frm-ver-<?= $frm['id'] ?>" class="inline-input">
                    <?php foreach (['verified', 'pending', 'unverified', 'rejected'] as $fst): ?>
                      <option value="<?= $fst ?>" <?= $frm['verification_status'] === $fst ? 'selected' : '' ?>><?= ucfirst($fst) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td>
                  <button type="button" class="btn btn-primary btn-sm" onclick="saveFarmerControl(<?= $frm['id'] ?>)">Update</button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- TAB 6: DELIVERIES & FLEET -->
  <div class="admin-tab-panel" id="tab-deliveries">
    <div class="card" style="margin-bottom: 2rem;">
      <h3 style="font-size: 1.25rem; font-weight: 800; margin-bottom: 1.25rem;">Delivery Dispatch & Assignment Control</h3>
      <div class="data-table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Order #</th>
              <th>Customer & Address</th>
              <th>Assigned Partner</th>
              <th>Delivery Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($deliveries as $del): ?>
              <tr>
                <td><strong>#<?= htmlspecialchars($del['order_number']) ?></strong></td>
                <td>
                  <strong><?= htmlspecialchars($del['customer_name']) ?></strong><br>
                  <span style="font-size: 0.75rem; color: var(--color-text-muted);"><?= htmlspecialchars($del['delivery_address']) ?>, <?= htmlspecialchars($del['delivery_city']) ?></span>
                </td>
                <td>
                  <select id="del-partner-<?= $del['id'] ?>" class="inline-input">
                    <option value="0">-- Unassigned --</option>
                    <?php foreach ($deliveryPartners as $dp): ?>
                      <option value="<?= $dp['id'] ?>" <?= (int)$del['delivery_partner_id'] === (int)$dp['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($dp['full_name']) ?> (<?= $dp['is_online'] ? 'Online' : 'Offline' ?>)
                      </option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td>
                  <select id="del-status-<?= $del['id'] ?>" class="inline-input">
                    <?php foreach (['searching_partner', 'assigned', 'partner_accepted', 'going_to_farm', 'picked_up_from_farm', 'out_for_delivery', 'delivered', 'failed', 'cancelled'] as $dst): ?>
                      <option value="<?= $dst ?>" <?= $del['delivery_status'] === $dst ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $dst)) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td>
                  <button type="button" class="btn btn-primary btn-sm" onclick="saveDeliveryDispatch(<?= $del['id'] ?>)">Dispatch</button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <h3 style="font-size: 1.25rem; font-weight: 800; margin-bottom: 1.25rem;">Delivery Partner Fleet Control</h3>
      <div class="data-table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Partner</th>
              <th>Vehicle</th>
              <th>Trips & Rating</th>
              <th>Online</th>
              <th>Verification</th>
              <th>Save</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($deliveryPartners as $dp): ?>
              <tr>
                <td>
                  <strong><?= htmlspecialchars($dp['full_name']) ?></strong> (<?= htmlspecialchars($dp['partner_code']) ?>)<br>
                  <span style="font-size: 0.75rem; color: var(--color-text-muted);"><?= htmlspecialchars($dp['phone']) ?></span>
                </td>
                <td><?= strtoupper(str_replace('_', ' ', $dp['vehicle_type'])) ?></td>
                <td><?= $dp['total_trips_completed'] ?> trips • ★ <?= number_format((float)$dp['rating'], 1) ?></td>
                <td>
                  <input type="checkbox" id="dp-online-<?= $dp['id'] ?>" <?= $dp['is_online'] ? 'checked' : '' ?>>
                </td>
                <td>
                  <select id="dp-ver-<?= $dp['id'] ?>" class="inline-input">
                    <?php foreach (['verified', 'pending', 'suspended'] as $vst): ?>
                      <option value="<?= $vst ?>" <?= $dp['verification_status'] === $vst ? 'selected' : '' ?>><?= ucfirst($vst) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td>
                  <button type="button" class="btn btn-outline btn-sm" onclick="savePartnerControl(<?= $dp['id'] ?>)">Update</button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- TAB 7: PAYMENTS & SETTLEMENTS -->
  <div class="admin-tab-panel" id="tab-finance">
    <div class="card" style="margin-bottom: 2rem;">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
        <h3 style="font-size: 1.25rem; font-weight: 800; margin: 0;">Online Payments & UTR Verification</h3>
        <input type="text" id="admin-pay-search" class="form-control" placeholder="Search Order / UTR / Customer..." style="width: 240px;" onkeyup="filterTableRows('admin-payments-table', this.value)">
      </div>
      <div class="data-table-wrap">
        <table class="data-table" id="admin-payments-table">
          <thead>
            <tr>
              <th>Order #</th>
              <th>Customer</th>
              <th>Amount</th>
              <th>Method</th>
              <th>UTR / Ref</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($payments)): ?>
              <tr><td colspan="7" style="text-align: center; padding: 1.5rem;">No payment records found.</td></tr>
            <?php else: ?>
              <?php foreach ($payments as $p): ?>
                <tr>
                  <td><strong>#<?= htmlspecialchars($p['order_number']) ?></strong></td>
                  <td><?= htmlspecialchars($p['customer_name'] ?? 'Customer') ?></td>
                  <td><strong>₹<?= number_format((float)$p['amount'], 2) ?></strong></td>
                  <td><span class="badge badge-primary"><?= strtoupper(str_replace('_', ' ', $p['payment_channel'])) ?></span></td>
                  <td><code><?= htmlspecialchars($p['utr_number'] ?: $p['transaction_reference']) ?></code></td>
                  <td><span class="badge <?= $p['status'] === 'paid' ? 'badge-success' : ($p['status'] === 'failed' ? 'badge-danger' : 'badge-warning') ?>"><?= strtoupper($p['status']) ?></span></td>
                  <td>
                    <?php if ($p['status'] !== 'paid'): ?>
                      <div style="display: flex; gap: 0.4rem;">
                        <button type="button" class="btn btn-primary btn-sm" onclick="adminVerifyPayment(<?= $p['id'] ?>, 'approve')">Approve</button>
                        <button type="button" class="btn btn-outline btn-sm" style="color: var(--color-danger);" onclick="adminVerifyPayment(<?= $p['id'] ?>, 'reject')">Reject</button>
                      </div>
                    <?php else: ?>
                      <span style="color: var(--color-success); font-weight: 700;">Verified</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <h3 style="font-size: 1.25rem; font-weight: 800; margin-bottom: 1.25rem;">Farmer Settlement Payouts</h3>
      <div class="data-table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Sub-Order</th>
              <th>Farmer</th>
              <th>Gross</th>
              <th>Commission</th>
              <th>Net Payout</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($settlements as $st): ?>
              <tr>
                <td><strong><?= htmlspecialchars($st['sub_order_number']) ?></strong></td>
                <td><?= htmlspecialchars($st['farmer_name']) ?> (<?= htmlspecialchars($st['farm_name']) ?>)</td>
                <td>₹<?= number_format((float)$st['gross_amount'], 2) ?></td>
                <td style="color: var(--color-danger);">-₹<?= number_format((float)$st['platform_commission'], 2) ?></td>
                <td style="font-weight: 800; color: var(--color-primary);">₹<?= number_format((float)$st['net_payout'], 2) ?></td>
                <td><span class="badge <?= $st['status'] === 'settled' ? 'badge-success' : 'badge-warning' ?>"><?= ucfirst(str_replace('_', ' ', $st['status'])) ?></span></td>
                <td>
                  <?php if ($st['status'] !== 'settled'): ?>
                    <button type="button" class="btn btn-primary btn-sm" onclick="adminReleasePayout(<?= $st['id'] ?>)">Release Payout</button>
                  <?php else: ?>
                    <span style="color: var(--color-success); font-weight: 700;">Settled</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- TAB 8: REVIEWS MODERATION -->
  <div class="admin-tab-panel" id="tab-reviews">
    <div class="card">
      <h3 style="font-size: 1.25rem; font-weight: 800; margin-bottom: 1.25rem;">Customer Reviews Moderation</h3>
      <div class="data-table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Customer</th>
              <th>Farmer</th>
              <th>Rating</th>
              <th>Comment</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($reviews)): ?>
              <tr><td colspan="6" style="text-align: center; padding: 1.5rem;">No reviews found.</td></tr>
            <?php else: ?>
              <?php foreach ($reviews as $rev): ?>
                <tr>
                  <td><strong><?= htmlspecialchars($rev['product_title'] ?? 'Order Review') ?></strong></td>
                  <td><?= htmlspecialchars($rev['customer_name']) ?></td>
                  <td><?= htmlspecialchars($rev['farmer_name']) ?></td>
                  <td style="color: #d97706; font-weight: 700;"><?= str_repeat('★', (int)$rev['rating']) ?></td>
                  <td><?= htmlspecialchars($rev['comment_en'] ?: $rev['comment_ta']) ?></td>
                  <td>
                    <button type="button" class="btn btn-outline btn-sm" style="color: var(--color-danger);" onclick="deleteAdminReview(<?= $rev['id'] ?>)">
                      <i class="fa-solid fa-trash"></i> Delete
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- TAB 9: SETTINGS & AUDIT LOGS -->
  <div class="admin-tab-panel" id="tab-settings">
    <div class="grid grid-cols-2" style="gap: 2rem; margin-bottom: 2rem;">
      <div class="card">
        <h3 style="font-size: 1.25rem; font-weight: 800; margin-bottom: 1.25rem;">Platform Business Parameters</h3>
        <div style="display: flex; flex-direction: column; gap: 0.85rem;">
          <?php foreach ($settings as $set): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--color-border); padding-bottom: 0.65rem; gap: 0.75rem;">
              <div>
                <div style="font-weight: 700; font-size: 0.88rem;"><?= htmlspecialchars($set['setting_key']) ?></div>
                <div style="font-size: 0.76rem; color: var(--color-text-muted);"><?= htmlspecialchars($set['description']) ?></div>
              </div>
              <div style="display: flex; gap: 0.4rem;">
                <input type="<?= $set['setting_key'] === 'smtp_password' ? 'password' : 'text' ?>" id="setting-<?= htmlspecialchars($set['setting_key']) ?>" class="inline-input" style="width: 170px; font-weight: 700;" value="<?= htmlspecialchars($set['setting_value']) ?>">
                <button type="button" class="btn btn-outline btn-sm" onclick="saveSetting('<?= htmlspecialchars($set['setting_key']) ?>')">Save</button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="card">
        <h3 style="font-size: 1.25rem; font-weight: 800; margin-bottom: 1.25rem;">Test Real Email / Login Alerts</h3>
        <p style="font-size: 0.85rem; color: var(--color-text-muted); margin-bottom: 1rem;">
          Save <code>smtp_host</code> (e.g. <code>smtp.gmail.com</code>), <code>smtp_username</code>, and your Gmail App Password in <code>smtp_password</code> on the left, then test delivery here. Once saved, every user login sends an alert to their registered email.
        </p>
        <form onsubmit="sendAdminTestEmail(event)" style="margin-bottom: 1.75rem; padding-bottom: 1.5rem; border-bottom: 1px solid var(--color-border);">
          <div class="form-group">
            <label class="form-label">Recipient Email to Test</label>
            <input type="email" id="test-email-to" class="form-control" placeholder="yourname@gmail.com" required>
          </div>
          <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-paper-plane"></i> Send Test Email
          </button>
        </form>

        <h3 style="font-size: 1.15rem; font-weight: 800; margin-bottom: 1rem;">Add New Setting Key</h3>
        <form onsubmit="addNewSetting(event)">
          <div class="form-group">
            <label class="form-label">Setting Key</label>
            <input type="text" id="new-setting-key" class="form-control" placeholder="e.g. site_announcement" required>
          </div>
          <div class="form-group">
            <label class="form-label">Value</label>
            <input type="text" id="new-setting-val" class="form-control" placeholder="Value..." required>
          </div>
          <div class="form-group">
            <label class="form-label">Description</label>
            <input type="text" id="new-setting-desc" class="form-control" placeholder="What this setting controls">
          </div>
          <button type="submit" class="btn btn-outline">Save Setting</button>
        </form>
      </div>
    </div>

    <div class="card">
      <h3 style="font-size: 1.25rem; font-weight: 800; margin-bottom: 1.25rem;">Security & Administrative Audit Trail</h3>
      <div class="data-table-wrap" style="max-height: 400px; overflow-y: auto;">
        <table class="data-table">
          <thead>
            <tr>
              <th>Timestamp</th>
              <th>Action</th>
              <th>Entity</th>
              <th>User</th>
              <th>IP</th>
              <th>Metadata</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($auditLogs as $log): ?>
              <tr>
                <td style="font-size: 0.78rem;"><?= date('d M Y, H:i:s', strtotime($log['created_at'])) ?></td>
                <td><span class="badge badge-primary"><?= htmlspecialchars($log['action_type']) ?></span></td>
                <td><?= htmlspecialchars($log['entity_name']) ?> #<?= $log['entity_id'] ?></td>
                <td><strong><?= htmlspecialchars($log['user_name'] ?? 'System') ?></strong></td>
                <td style="font-family: monospace; font-size: 0.78rem;"><?= htmlspecialchars($log['ip_address']) ?></td>
                <td style="font-size: 0.76rem; font-family: monospace; max-width: 240px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                  <?= htmlspecialchars($log['details_json']) ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: Create User -->
<div class="modal-overlay" id="admin-create-user-modal">
  <div class="modal-card">
    <button type="button" class="modal-close"><i class="fa-solid fa-xmark"></i></button>
    <h3 style="font-size: 1.35rem; font-weight: 800; margin-bottom: 1rem;">Create New Platform Account</h3>
    <form id="admin-create-user-form" onsubmit="createAdminUser(event)">
      <div class="form-group">
        <label class="form-label">Full Name</label>
        <input type="text" name="full_name" class="form-control" required>
      </div>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Phone</label>
          <input type="text" name="phone" class="form-control" required>
        </div>
      </div>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
        <div class="form-group">
          <label class="form-label">Role</label>
          <select name="role_id" class="form-control">
            <?php foreach ($roles as $r): ?>
              <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['display_name_en']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required minlength="6">
        </div>
      </div>
      <button type="submit" class="btn btn-primary" style="width: 100%;">Create Account</button>
    </form>
  </div>
</div>

<!-- MODAL: Add Product -->
<div class="modal-overlay" id="admin-add-product-modal">
  <div class="modal-card">
    <button type="button" class="modal-close"><i class="fa-solid fa-xmark"></i></button>
    <h3 style="font-size: 1.35rem; font-weight: 800; margin-bottom: 1rem;">Add Product to Any Farm</h3>
    <form id="admin-add-product-form" onsubmit="createAdminProduct(event)">
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
        <div class="form-group">
          <label class="form-label">Farmer / Farm</label>
          <select name="farmer_id" class="form-control" required>
            <?php foreach ($farmers as $frm): ?>
              <option value="<?= $frm['id'] ?>"><?= htmlspecialchars($frm['farm_name']) ?> (<?= htmlspecialchars($frm['farmer_name']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Category</label>
          <select name="category_id" class="form-control" required>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name_en']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Title (English)</label>
        <input type="text" name="title_en" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label">Title (Tamil)</label>
        <input type="text" name="title_ta" class="form-control" required>
      </div>
      <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0.75rem;">
        <div class="form-group">
          <label class="form-label">Price (₹)</label>
          <input type="number" step="0.5" name="base_price" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Today Qty</label>
          <input type="number" step="0.5" name="available_qty" class="form-control" value="30">
        </div>
        <div class="form-group">
          <label class="form-label">Unit</label>
          <input type="text" name="unit_value" class="form-control" value="1 kg">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Image URL</label>
        <input type="text" name="image_url" class="form-control" value="/assets/images/products/tomatoes.jpg">
      </div>
      <div class="form-group">
        <label style="display: flex; align-items: center; gap: 0.5rem;">
          <input type="checkbox" name="is_organic" value="1" checked> <span>Certified Organic</span>
        </label>
      </div>
      <button type="submit" class="btn btn-primary" style="width: 100%;">Publish Product</button>
    </form>
  </div>
</div>

<script>
document.querySelectorAll('.admin-tab-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.admin-tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.admin-tab-panel').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
  });
});

function filterTableRows(tableId, query) {
  const q = (query || '').toLowerCase();
  document.querySelectorAll(`#${tableId} tbody tr`).forEach(row => {
    row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
}

async function adminPost(url, payload, reload = false) {
  try {
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (data.success) {
      AgrivaApp.showToast('success', 'Success', data.message);
      if (reload) setTimeout(() => location.reload(), 550);
    } else {
      AgrivaApp.showToast('error', 'Action Failed', data.message);
    }
    return data;
  } catch (err) {
    AgrivaApp.showToast('error', 'Error', err.message);
  }
}

function saveOrderControl(orderId) {
  return adminPost('/api/admin/order-update', {
    order_id: orderId,
    order_status: document.getElementById(`ord-status-${orderId}`).value,
    payment_status: document.getElementById(`ord-pay-${orderId}`).value
  });
}

function saveAdminProduct(pid) {
  return adminPost('/api/admin/product-save', {
    id: pid,
    title_en: document.getElementById(`prod-title-${pid}`).value,
    daily_price: document.getElementById(`prod-price-${pid}`).value,
    available_qty: document.getElementById(`prod-qty-${pid}`).value,
    status: document.getElementById(`prod-status-${pid}`).value,
    is_organic: document.getElementById(`prod-org-${pid}`).checked ? 1 : 0,
    is_available: document.getElementById(`prod-avail-${pid}`).checked ? 1 : 0
  });
}

function deleteAdminProduct(pid) {
  if (!confirm('Delete or archive this product?')) return;
  return adminPost('/api/admin/product-delete', { product_id: pid }, true);
}

async function createAdminProduct(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  const payload = Object.fromEntries(fd.entries());
  payload.is_organic = fd.get('is_organic') ? 1 : 0;
  await adminPost('/api/admin/product-save', payload, true);
}

function createAdminCategory(e) {
  e.preventDefault();
  return adminPost('/api/admin/category-save', {
    name_en: document.getElementById('new-cat-en').value,
    name_ta: document.getElementById('new-cat-ta').value,
    slug: document.getElementById('new-cat-slug').value,
    display_order: document.getElementById('new-cat-order').value,
    is_active: 1
  }, true);
}

function updateAdminCategory(id, slug, order) {
  return adminPost('/api/admin/category-save', {
    id: id,
    slug: slug,
    display_order: order,
    name_en: document.getElementById(`cat-en-${id}`).value,
    name_ta: document.getElementById(`cat-ta-${id}`).value,
    is_active: document.getElementById(`cat-act-${id}`).checked ? 1 : 0
  });
}

function deleteAdminCategory(id) {
  if (!confirm('Delete or deactivate this category?')) return;
  return adminPost('/api/admin/category-delete', { id: id }, true);
}

function updateUserRole(userId, roleId) {
  return adminPost('/api/admin/user-role', { user_id: userId, role_id: roleId });
}

function updateUserStatus(userId, status) {
  return adminPost('/api/admin/user-status', { user_id: userId, status: status });
}

function deleteAdminUser(userId) {
  if (!confirm('Delete or suspend this user account?')) return;
  return adminPost('/api/admin/user-delete', { user_id: userId }, true);
}

async function createAdminUser(e) {
  e.preventDefault();
  const payload = Object.fromEntries(new FormData(e.target).entries());
  await adminPost('/api/admin/user-create', payload, true);
}

function saveFarmerControl(farmerId) {
  return adminPost('/api/admin/farmer-verify', {
    farmer_id: farmerId,
    status: document.getElementById(`frm-ver-${farmerId}`).value,
    is_organic_certified: document.getElementById(`frm-org-${farmerId}`).checked ? 1 : 0
  });
}

function saveDeliveryDispatch(deliveryId) {
  return adminPost('/api/admin/delivery-assign', {
    delivery_id: deliveryId,
    partner_id: document.getElementById(`del-partner-${deliveryId}`).value,
    delivery_status: document.getElementById(`del-status-${deliveryId}`).value
  });
}

function savePartnerControl(partnerId) {
  return adminPost('/api/admin/partner-toggle', {
    partner_id: partnerId,
    is_online: document.getElementById(`dp-online-${partnerId}`).checked ? 1 : 0,
    verification_status: document.getElementById(`dp-ver-${partnerId}`).value
  });
}

function adminVerifyPayment(paymentId, action) {
  const notes = prompt(action === 'reject' ? 'Rejection reason:' : 'Approval notes:', action === 'reject' ? '' : 'Verified by Super Admin');
  if (notes === null) return;
  return adminPost('/api/payment/admin-verify', { payment_id: paymentId, action: action, notes: notes }, true);
}

async function adminReleasePayout(settlementId) {
  const res = await fetch('/api/staff/process-settlement', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `settlement_id=${settlementId}&reference=PAY_ADMIN_${Date.now()}`
  });
  const data = await res.json();
  if (data.success) {
    AgrivaApp.showToast('success', 'Payout Settled', data.message);
    setTimeout(() => location.reload(), 550);
  } else {
    AgrivaApp.showToast('error', 'Error', data.message);
  }
}

function deleteAdminReview(reviewId) {
  if (!confirm('Remove this customer review?')) return;
  return adminPost('/api/admin/review-delete', { review_id: reviewId }, true);
}

function saveSetting(key) {
  return adminPost('/api/admin/setting', {
    setting_key: key,
    setting_value: document.getElementById(`setting-${key}`).value
  });
}

function addNewSetting(e) {
  e.preventDefault();
  return adminPost('/api/admin/setting', {
    setting_key: document.getElementById('new-setting-key').value,
    setting_value: document.getElementById('new-setting-val').value,
    description: document.getElementById('new-setting-desc').value
  }, true);
}

function sendAdminTestEmail(e) {
  e.preventDefault();
  return adminPost('/api/admin/test-email', {
    to_email: document.getElementById('test-email-to').value
  });
}
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
