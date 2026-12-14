<?php
require_once __DIR__ . '/../layout/header.php';

use Agriva\Core\Auth;
use Agriva\Models\Delivery;

$user = Auth::user();
$deliveryPartner = $user['delivery_profile'] ?? [];
$partnerId = (int)($deliveryPartner['id'] ?? 0);
$history = $partnerId ? Delivery::getTripHistory($partnerId) : [];
$totalEarned = array_reduce($history, fn($sum, $t) => $sum + (float)($t['partner_fee_payout'] ?? 0), 0.0);
?>

<div class="container" style="padding: 3rem 1.5rem;">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
    <div>
      <h1 style="font-size: 2rem; font-weight: 800;">Delivery Partner Earnings</h1>
      <p style="color: var(--color-text-muted);">Trip payouts and completed delivery ledger.</p>
    </div>
    <div style="display: flex; gap: 0.75rem;">
      <a href="/delivery/dashboard" class="btn btn-outline btn-sm">Dashboard</a>
      <a href="/delivery/tasks" class="btn btn-primary btn-sm">Active Tasks</a>
    </div>
  </div>

  <div class="grid grid-cols-3" style="margin-bottom: 2rem;">
    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Completed Trips</span>
        <span class="metric-value"><?= count($history) ?></span>
      </div>
      <div class="metric-icon-wrap" style="background: #ecfdf5; color: var(--color-sprout-dark);">
        <i class="fa-solid fa-circle-check"></i>
      </div>
    </div>
    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Verified Trip Earnings</span>
        <span class="metric-value">₹<?= number_format($totalEarned, 2) ?></span>
      </div>
      <div class="metric-icon-wrap">
        <i class="fa-solid fa-indian-rupee-sign"></i>
      </div>
    </div>
    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Lifetime Recorded Trips</span>
        <span class="metric-value"><?= (int)($deliveryPartner['total_trips_completed'] ?? 0) ?></span>
      </div>
      <div class="metric-icon-wrap" style="background: #e0f2fe; color: #0284c7;">
        <i class="fa-solid fa-motorcycle"></i>
      </div>
    </div>
  </div>

  <div class="card">
    <h3 style="font-size: 1.25rem; font-weight: 800; margin-bottom: 1.25rem;">Completed Trip Payouts</h3>
    <?php if (empty($history)): ?>
      <p style="color: var(--color-text-muted);">No completed deliveries recorded yet.</p>
    <?php else: ?>
      <div class="data-table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Order #</th>
              <th>Customer</th>
              <th>City</th>
              <th>Distance</th>
              <th>Payout</th>
              <th>Delivered At</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($history as $trip): ?>
              <tr>
                <td><strong>#<?= htmlspecialchars($trip['order_number']) ?></strong></td>
                <td><?= htmlspecialchars($trip['customer_name']) ?></td>
                <td><?= htmlspecialchars($trip['delivery_city'] ?? '-') ?></td>
                <td><?= number_format((float)$trip['estimated_distance_km'], 1) ?> km</td>
                <td style="font-weight: 800; color: var(--color-primary);">₹<?= number_format((float)$trip['partner_fee_payout'], 2) ?></td>
                <td><?= $trip['delivered_at'] ? date('d M Y, h:i A', strtotime($trip['delivered_at'])) : '-' ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
