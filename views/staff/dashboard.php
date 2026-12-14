<?php
require_once __DIR__ . '/../layout/header.php';

use Agriva\Core\Auth;

$user = Auth::user();
$staff = $user['staff_profile'] ?? [];
$dept = $staff['department'] ?? 'operations';
?>

<div class="container" style="padding: 3rem 1.5rem;">
  <!-- Staff Banner -->
  <div class="card" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #ffffff; padding: 2.5rem; margin-bottom: 2.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.5rem;">
    <div>
      <span class="badge" style="background: rgba(255, 255, 255, 0.2); color: #38bdf8; margin-bottom: 0.75rem;">
        STAFF OPERATIONS • <?= strtoupper($dept) ?>
      </span>
      <h1 style="font-size: 2.2rem; font-weight: 800; margin-bottom: 0.5rem;">
        <?= htmlspecialchars($user['full_name']) ?> (<?= htmlspecialchars($staff['job_title'] ?? 'Staff Officer') ?>)
      </h1>
      <p style="color: rgba(255, 255, 255, 0.8); font-size: 0.95rem;">
        Staff Code: <?= htmlspecialchars($staff['staff_code'] ?? 'STF') ?> • Active Permissions: <?= implode(', ', $permissions) ?>
      </p>
    </div>

    <!-- Quick Role Demonstration Switcher for Staff Departments -->
    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
      <button class="demo-pill <?= $dept === 'operations' ? 'active' : '' ?>" onclick="AgrivaApp.quickLogin('staff.ops@agriva.com')">Ops</button>
      <button class="demo-pill <?= $dept === 'farmer_verification' ? 'active' : '' ?>" onclick="AgrivaApp.quickLogin('staff.verify@agriva.com')">Verification</button>
      <button class="demo-pill <?= $dept === 'finance' ? 'active' : '' ?>" onclick="AgrivaApp.quickLogin('staff.finance@agriva.com')">Finance</button>
      <button class="demo-pill <?= $dept === 'delivery_ops' ? 'active' : '' ?>" onclick="AgrivaApp.quickLogin('staff.delivery@agriva.com')">Fleet Ops</button>
    </div>
  </div>

  <!-- Tab Modules based on Granular Permissions -->

  <!-- Module 1: Farmer Verification Section (Visible if verify.farmers or Super Admin) -->
  <?php if (Auth::hasPermission('verify.farmers') || $dept === 'farmer_verification' || Auth::role() === 'super_admin'): ?>
    <div class="card" style="margin-bottom: 2.5rem;">
      <h3 style="font-size: 1.3rem; font-weight: 800; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.6rem;">
        <i class="fa-solid fa-user-check" style="color: var(--color-primary);"></i>
        Farmer Verification & Certification Registry
      </h3>

      <div class="data-table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Farmer Code</th>
              <th>Farmer Name</th>
              <th>Farm Name & District</th>
              <th>Organic Cert #</th>
              <th>Size (Acres)</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($farmers as $frm): ?>
              <tr>
                <td><strong><?= htmlspecialchars($frm['farmer_code'] ?? 'AG-FRM') ?></strong></td>
                <td>
                  <?= htmlspecialchars($frm['farmer_name']) ?><br>
                  <span style="font-size: 0.75rem; color: var(--color-text-muted);"><?= htmlspecialchars($frm['phone']) ?></span>
                </td>
                <td>
                  <strong><?= htmlspecialchars($frm['farm_name']) ?></strong><br>
                  <span style="font-size: 0.75rem; color: var(--color-text-muted);"><?= htmlspecialchars($frm['district']) ?></span>
                </td>
                <td>
                  <?php if ($frm['is_organic_certified']): ?>
                    <span class="badge badge-organic"><?= htmlspecialchars($frm['organic_cert_number'] ?: 'Verified') ?></span>
                  <?php else: ?>
                    <span class="badge badge-warning">Conventional</span>
                  <?php endif; ?>
                </td>
                <td><?= $frm['farm_size_acres'] ?? 5 ?> Acres</td>
                <td>
                  <span class="badge <?= $frm['verification_status'] === 'verified' ? 'badge-success' : ($frm['verification_status'] === 'pending' ? 'badge-warning' : 'badge-danger') ?>">
                    <?= ucfirst($frm['verification_status']) ?>
                  </span>
                </td>
                <td>
                  <?php if ($frm['verification_status'] !== 'verified'): ?>
                    <button class="btn btn-primary btn-sm" onclick="verifyFarmer(<?= $frm['id'] ?>, 'verified')">
                      <i class="fa-solid fa-check"></i> Approve
                    </button>
                  <?php else: ?>
                    <button class="btn btn-outline btn-sm" style="color: var(--color-danger);" onclick="verifyFarmer(<?= $frm['id'] ?>, 'rejected')">
                      Revoke
                    </button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>

  <!-- Module 2: Finance & Payout Settlements (Visible if finance.manage_settlements or Super Admin) -->
  <?php if (Auth::hasPermission('finance.manage_settlements') || $dept === 'finance' || Auth::role() === 'super_admin'): ?>
    <div class="card" style="margin-bottom: 2.5rem;">
      <h3 style="font-size: 1.3rem; font-weight: 800; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.6rem;">
        <i class="fa-solid fa-receipt" style="color: #d97706;"></i>
        Farmer Settlement Payout Queue
      </h3>

      <div class="data-table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Sub-Order</th>
              <th>Farmer</th>
              <th>Gross Sale</th>
              <th>AGRIVA 5%</th>
              <th>Net Payout</th>
              <th>Payout UPI / Bank</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($settlements as $st): ?>
              <tr>
                <td><strong><?= htmlspecialchars($st['sub_order_number']) ?></strong></td>
                <td>
                  <?= htmlspecialchars($st['farmer_name']) ?><br>
                  <span style="font-size: 0.75rem; color: var(--color-text-muted);"><?= htmlspecialchars($st['farm_name']) ?></span>
                </td>
                <td>₹<?= number_format($st['gross_amount'], 2) ?></td>
                <td style="color: var(--color-danger);">-₹<?= number_format($st['platform_commission'], 2) ?></td>
                <td style="font-weight: 800; color: var(--color-primary);">₹<?= number_format($st['net_payout'], 2) ?></td>
                <td style="font-size: 0.82rem;">
                  <?= htmlspecialchars($st['upi_id'] ?: $st['bank_account_number']) ?>
                </td>
                <td>
                  <span class="badge <?= $st['status'] === 'settled' ? 'badge-success' : 'badge-warning' ?>">
                    <?= ucfirst(str_replace('_', ' ', $st['status'])) ?>
                  </span>
                </td>
                <td>
                  <?php if ($st['status'] !== 'settled'): ?>
                    <button class="btn btn-primary btn-sm" onclick="processPayout(<?= $st['id'] ?>)">
                      <i class="fa-solid fa-paper-plane"></i> Release Payout
                    </button>
                  <?php else: ?>
                    <span style="color: var(--color-success); font-weight: 700; font-size: 0.8rem;"><i class="fa-solid fa-circle-check"></i> Paid</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Module 2B: Customer Online Payments & Escrow Verification Queue -->
    <div class="card" style="margin-bottom: 2.5rem; border-top: 4px solid var(--color-primary);">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
        <div>
          <h3 style="font-size: 1.3rem; font-weight: 800; margin: 0; display: flex; align-items: center; gap: 0.6rem;">
            <i class="fa-solid fa-shield-halved" style="color: var(--color-primary);"></i>
            Customer Online Payments & UPI Verification Queue
          </h3>
          <p style="font-size: 0.85rem; color: var(--color-text-muted); margin-top: 0.25rem;">
            Inspect customer UTR references, verify banking transactions, prevent duplicate submissions and confirm orders.
          </p>
        </div>

        <div style="display: flex; gap: 0.5rem; align-items: center;">
          <input type="text" id="pay-search-input" class="form-control" placeholder="Search Order / UTR / Customer..." style="width: 240px; font-size: 0.85rem;" onkeyup="filterPaymentsTable()">
        </div>
      </div>

      <div class="data-table-wrap">
        <table class="data-table" id="staff-payments-table">
          <thead>
            <tr>
              <th>Order #</th>
              <th>Customer</th>
              <th>Exact Amount</th>
              <th>Channel / Method</th>
              <th>UTR / Reference ID</th>
              <th>Status</th>
              <th>Verification</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($payments)): ?>
              <tr>
                <td colspan="8" style="text-align: center; color: var(--color-text-muted); padding: 2rem;">No online payment records found.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($payments as $p): ?>
                <tr class="payment-row" data-status="<?= htmlspecialchars($p['status']) ?>" data-vstatus="<?= htmlspecialchars($p['verification_status']) ?>">
                  <td>
                    <strong>#<?= htmlspecialchars($p['order_number']) ?></strong><br>
                    <span style="font-size: 0.72rem; color: var(--color-text-muted);"><?= date('d M, h:i A', strtotime($p['created_at'])) ?></span>
                  </td>
                  <td>
                    <strong><?= htmlspecialchars($p['customer_name'] ?? 'Customer') ?></strong><br>
                    <span style="font-size: 0.75rem; color: var(--color-text-muted);"><?= htmlspecialchars($p['customer_phone'] ?? '') ?></span>
                  </td>
                  <td>
                    <span style="font-size: 1.05rem; font-weight: 800; color: var(--color-primary);">₹<?= number_format((float)$p['amount'], 2) ?></span>
                  </td>
                  <td>
                    <span class="badge badge-primary" style="font-size: 0.75rem;"><?= strtoupper(str_replace('_', ' ', $p['payment_channel'])) ?></span>
                  </td>
                  <td>
                    <?php if (!empty($p['utr_number'])): ?>
                      <div style="font-family: monospace; font-weight: 800; color: #0e5b42; background: #ecfdf5; padding: 0.2rem 0.5rem; border-radius: 4px; display: inline-block;">
                        <?= htmlspecialchars($p['utr_number']) ?>
                      </div>
                    <?php else: ?>
                      <span style="font-family: monospace; font-size: 0.78rem; color: var(--color-text-muted);"><?= htmlspecialchars($p['transaction_reference']) ?></span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php 
                      $stClass = 'badge-warning';
                      if ($p['status'] === 'paid') $stClass = 'badge-success';
                      elseif ($p['status'] === 'failed') $stClass = 'badge-danger';
                      elseif ($p['status'] === 'verification_pending') $stClass = 'badge-info';
                    ?>
                    <span class="badge <?= $stClass ?>"><?= strtoupper($p['status']) ?></span>
                  </td>
                  <td>
                    <span class="badge" style="background: var(--color-surface-subtle); color: var(--color-text-main); font-size: 0.75rem;">
                      <?= ucfirst(str_replace('_', ' ', $p['verification_status'])) ?>
                    </span>
                    <?php if (!empty($p['verified_by_name'])): ?>
                      <div style="font-size: 0.7rem; color: var(--color-text-muted); margin-top: 0.2rem;">By: <?= htmlspecialchars($p['verified_by_name']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($p['status'] !== 'paid'): ?>
                      <div style="display: flex; gap: 0.4rem;">
                        <button type="button" class="btn btn-primary btn-sm" onclick="adminVerifyPayment(<?= $p['id'] ?>, 'approve')">
                          <i class="fa-solid fa-check"></i> Approve
                        </button>
                        <button type="button" class="btn btn-outline btn-sm" style="color: var(--color-danger); border-color: var(--color-danger);" onclick="adminVerifyPayment(<?= $p['id'] ?>, 'reject')">
                          <i class="fa-solid fa-xmark"></i> Reject
                        </button>
                      </div>
                    <?php else: ?>
                      <span style="color: var(--color-success); font-weight: 700; font-size: 0.82rem;">
                        <i class="fa-solid fa-circle-check"></i> Verified
                      </span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>

  <!-- Module 3: Delivery Fleet Monitoring & Dispatch (Visible if delivery.fleet_monitor or Super Admin) -->
  <?php if (Auth::hasPermission('delivery.fleet_monitor') || $dept === 'delivery_ops' || Auth::role() === 'super_admin'): ?>
    <div class="card" style="margin-bottom: 2.5rem;">
      <h3 style="font-size: 1.3rem; font-weight: 800; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.6rem;">
        <i class="fa-solid fa-motorcycle" style="color: var(--color-info);"></i>
        Live Delivery Fleet Monitor
      </h3>

      <div class="data-table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Partner Code</th>
              <th>Name & Contact</th>
              <th>Vehicle</th>
              <th>Online Status</th>
              <th>Active Missions</th>
              <th>Total Trips</th>
              <th>Rating</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($deliveryPartners as $dp): ?>
              <tr>
                <td><strong><?= htmlspecialchars($dp['partner_code']) ?></strong></td>
                <td>
                  <?= htmlspecialchars($dp['full_name']) ?><br>
                  <span style="font-size: 0.75rem; color: var(--color-text-muted);"><?= htmlspecialchars($dp['phone']) ?></span>
                </td>
                <td><?= strtoupper(str_replace('_', ' ', $dp['vehicle_type'])) ?></td>
                <td>
                  <span class="badge <?= $dp['is_online'] ? 'badge-success' : 'badge-danger' ?>">
                    <i class="fa-solid fa-circle"></i> <?= $dp['is_online'] ? 'Online' : 'Offline' ?>
                  </span>
                </td>
                <td><strong><?= $dp['active_deliveries_count'] ?></strong> / <?= $dp['max_concurrent_orders'] ?></td>
                <td><?= $dp['total_trips_completed'] ?> trips</td>
                <td style="color: #d97706; font-weight: 700;">★ <?= number_format($dp['rating'], 1) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>

<script>
async function verifyFarmer(farmerId, status) {
  try {
    const res = await fetch('/api/staff/verify-farmer', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `farmer_id=${farmerId}&status=${status}`
    });
    const data = await res.json();
    if (data.success) {
      AgrivaApp.showToast('success', 'Verified', data.message);
      setTimeout(() => location.reload(), 600);
    } else {
      AgrivaApp.showToast('error', 'Error', data.message);
    }
  } catch (err) {
    AgrivaApp.showToast('error', 'Error', err.message);
  }
}

async function processPayout(settlementId) {
  try {
    const res = await fetch('/api/staff/process-settlement', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `settlement_id=${settlementId}&reference=PAY_IMPS_${Date.now()}`
    });
    const data = await res.json();
    if (data.success) {
      AgrivaApp.showToast('success', 'Payout Released', data.message);
      setTimeout(() => location.reload(), 600);
    } else {
      AgrivaApp.showToast('error', 'Error', data.message);
    }
  } catch (err) {
    AgrivaApp.showToast('error', 'Error', err.message);
  }
}

async function adminVerifyPayment(paymentId, action) {
  let notes = '';
  if (action === 'reject') {
    notes = prompt('Please enter rejection reason (e.g. UTR mismatch / invalid banking reference):');
    if (notes === null) return; // User cancelled prompt
  } else {
    notes = prompt('Audit notes for verified approval (Optional):', 'Verified via Bank Account / UPI Ledger Statement');
    if (notes === null) return;
  }

  try {
    const res = await fetch('/api/payment/admin-verify', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        payment_id: paymentId,
        action: action,
        notes: notes
      })
    });
    const data = await res.json();
    if (data.success) {
      AgrivaApp.showToast('success', action === 'approve' ? 'Payment Approved' : 'Payment Rejected', data.message);
      setTimeout(() => location.reload(), 600);
    } else {
      AgrivaApp.showToast('error', 'Verification Error', data.message);
    }
  } catch (err) {
    AgrivaApp.showToast('error', 'Network Error', err.message);
  }
}

function filterPaymentsTable() {
  const query = (document.getElementById('pay-search-input')?.value || '').toLowerCase();
  const rows = document.querySelectorAll('#staff-payments-table tbody tr.payment-row');
  rows.forEach(r => {
    const text = r.textContent.toLowerCase();
    r.style.display = text.includes(query) ? '' : 'none';
  });
}
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
